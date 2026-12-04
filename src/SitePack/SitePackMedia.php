<?php

declare(strict_types=1);

namespace Voodflow\Voodbuilder\SitePack;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Voodflow\Vmedia\Models\MediaGallery;
use Voodflow\Vmedia\Models\MediaItem;
use Voodflow\Vmedia\Models\MediaVault;
use Voodflow\Voodbuilder\Models\BuilderComponent;
use Voodflow\Voodbuilder\Models\ChromeLayout;
use Voodflow\Voodbuilder\Models\PageTemplate;
use Voodflow\Voodbuilder\Models\SitePage;
use Voodflow\Voodbuilder\Models\VoodbuilderSettings;

/**
 * Packs and restores the media a site pack actually references.
 *
 * Soft-depends on `voodflow/vmedia`: without it the pack keeps
 * `media.included = false` and import becomes a no-op with a warning. The
 * catalog shape matches Vmedia's portable bridge so a pack stays readable by
 * both transports.
 */
final class SitePackMedia
{
    public function __construct(private readonly MediaReferenceScanner $scanner = new MediaReferenceScanner) {}

    public function available(): bool
    {
        return class_exists(MediaItem::class)
            && class_exists(MediaVault::class)
            && class_exists(MediaGallery::class);
    }

    /**
     * @return array{included: bool, reference_count: int, bridge: ?string, branding_count: int}
     */
    public function export(string $packRoot, ExportScope $scope): array
    {
        $uuids = $this->scanner->collectUuids($scope);
        $branding = $this->brandingInScope($scope)
            ? $this->scanner->collectBrandingPaths()
            : [];

        if (! $this->available()) {
            if ($uuids !== [] || $branding !== []) {
                // Caller surfaces the warning via the report when importing; on
                // export we still write an empty catalog so the manifest stays honest.
            }

            $this->writeCatalog($packRoot, [], count($uuids));
            $this->writeBranding($packRoot, []);

            return [
                'included' => false,
                'reference_count' => count($uuids),
                'bridge' => null,
                'branding_count' => count($branding),
            ];
        }

        /** @var class-string<MediaItem> $mediaItem */
        $mediaItem = MediaItem::class;

        $items = [];

        if ($uuids !== []) {
            $records = $mediaItem::query()->whereIn('uuid', $uuids)->get();

            foreach ($records as $media) {
                $path = $this->absolutePath($media);

                if ($path === null) {
                    continue;
                }

                $relative = 'media/files/' . $media->uuid . '/' . basename($path);
                $this->putFile($packRoot, $relative, $path);

                $items[] = [
                    'uuid' => (string) $media->uuid,
                    'name' => method_exists($media, 'displayTitle') ? $media->displayTitle() : (string) $media->name,
                    'file_name' => (string) $media->file_name,
                    'mime_type' => (string) $media->mime_type,
                    'collection_name' => (string) $media->collection_name,
                    'caption' => method_exists($media, 'caption') ? $media->caption() : null,
                    'alt' => method_exists($media, 'alt') ? $media->alt() : null,
                    'credits' => method_exists($media, 'credits') ? $media->credits() : null,
                    'custom_properties' => $media->custom_properties ?? [],
                    'pack_path' => $relative,
                ];
            }
        }

        $this->writeCatalog($packRoot, $items, count($uuids));

        $brandingItems = [];

        foreach ($branding as $key => $relativePath) {
            $absolute = Storage::disk('public')->path($relativePath);

            if (! is_file($absolute)) {
                continue;
            }

            $packPath = 'files/branding/' . $key . '/' . basename($relativePath);
            $this->putFile($packRoot, $packPath, $absolute);
            $brandingItems[] = [
                'key' => $key,
                'source' => $relativePath,
                'pack_path' => $packPath,
            ];
        }

        $this->writeBranding($packRoot, $brandingItems);

        return [
            'included' => $items !== [] || $brandingItems !== [],
            'reference_count' => count($uuids),
            'bridge' => $items !== [] ? 'vmedia' : null,
            'branding_count' => count($brandingItems),
        ];
    }

    public function import(string $packRoot, ImportOptions $options, ImportReport $report): void
    {
        $catalogPath = $packRoot . '/media/catalog.json';
        $hasCatalog = is_file($catalogPath);
        $hasBranding = is_file($packRoot . '/files/branding.json') || is_file($packRoot . '/media/branding.json');

        if (! $hasCatalog && ! $hasBranding) {
            return;
        }

        if (! $this->available()) {
            $report->warning('Il pacchetto contiene media, ma voodflow/vmedia non è installato: immagini non importate.');

            return;
        }

        if ($hasCatalog) {
            $this->importVault($packRoot, $catalogPath, $options, $report);
        }
    }

    /**
     * Apply branding files after settings rows exist, then remap content `src`.
     */
    public function finalize(string $packRoot, ImportOptions $options, ImportReport $report): void
    {
        if ($options->dryRun) {
            return;
        }

        $this->importBranding($packRoot, $options, $report);
        $this->rewriteContentUrls();
    }

    /**
     * Remap `src` on imported builder HTML to the local vault URLs.
     */
    public function rewriteImportedContent(): void
    {
        $this->rewriteContentUrls();
    }

    /**
     * @param  list<array<string, mixed>>  $items
     */
    private function writeCatalog(string $packRoot, array $items, int $requested): void
    {
        File::ensureDirectoryExists($packRoot . '/media');
        File::put(
            $packRoot . '/media/catalog.json',
            json_encode([
                'bridge' => 'vmedia',
                'items' => $items,
                'requested' => $requested,
                'exported' => count($items),
            ], JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n",
        );
    }

    /**
     * @param  list<array<string, mixed>>  $items
     */
    private function writeBranding(string $packRoot, array $items): void
    {
        File::ensureDirectoryExists($packRoot . '/files');
        File::put(
            $packRoot . '/files/branding.json',
            json_encode([
                'items' => $items,
            ], JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n",
        );
    }

    private function putFile(string $packRoot, string $relative, string $absoluteSource): void
    {
        $target = $packRoot . '/' . ltrim($relative, '/');
        File::ensureDirectoryExists(dirname($target));
        File::copy($absoluteSource, $target);
    }

    private function importVault(string $packRoot, string $catalogPath, ImportOptions $options, ImportReport $report): void
    {
        /** @var array{items?: list<array<string, mixed>>} $catalog */
        $catalog = json_decode((string) File::get($catalogPath), true, 512, JSON_THROW_ON_ERROR);

        /** @var class-string<MediaItem> $mediaItem */
        $mediaItem = MediaItem::class;
        /** @var class-string<MediaVault> $vaultClass */
        $vaultClass = MediaVault::class;
        /** @var class-string<MediaGallery> $gallery */
        $gallery = MediaGallery::class;

        foreach ($catalog['items'] ?? [] as $row) {
            $uuid = strtolower((string) ($row['uuid'] ?? ''));

            if ($uuid === '') {
                $report->error('Riga media senza uuid nel catalogo.');

                continue;
            }

            $existing = $mediaItem::query()->where('uuid', $uuid)->first();

            if ($existing !== null) {
                if ($options->mode === ImportMode::Skip) {
                    $report->skipped++;

                    continue;
                }

                if ($options->mode === ImportMode::Update) {
                    if (! $options->dryRun) {
                        if (method_exists($existing, 'setCaption')) {
                            $existing->setCaption(isset($row['caption']) ? (string) $row['caption'] : null);
                        }
                        if (method_exists($existing, 'setAlt')) {
                            $existing->setAlt(isset($row['alt']) ? (string) $row['alt'] : null);
                        }
                        if (method_exists($existing, 'setCredits')) {
                            $existing->setCredits(isset($row['credits']) ? (string) $row['credits'] : null);
                        }
                        $existing->save();
                        $report->updated++;
                    } else {
                        $report->updated++;
                    }

                    continue;
                }

                // Duplicate cannot keep the same uuid — skip with a note.
                $report->warning("Media [{$uuid}] già presente: modalità duplica non supportata per i media.");
                $report->skipped++;

                continue;
            }

            $packPath = (string) ($row['pack_path'] ?? '');
            $absolute = $packPath !== ''
                ? $packRoot . '/' . ltrim(str_replace(['\\', '..'], ['/', ''], $packPath), '/')
                : '';

            if ($absolute === '' || ! is_file($absolute)) {
                $report->error("File media assente per uuid [{$uuid}].");

                continue;
            }

            if ($options->dryRun) {
                $report->created++;

                continue;
            }

            $custom = is_array($row['custom_properties'] ?? null) ? $row['custom_properties'] : [];
            unset($custom['content_hash'], $custom['original_content_hash'], $custom['original_backup_path']);

            if (isset($row['caption']) && $row['caption'] !== null && $row['caption'] !== '' && ! array_key_exists('caption', $custom)) {
                $custom['caption'] = (string) $row['caption'];
            }

            $media = $this->storeVaultFile(
                vaultClass: $vaultClass,
                absolute: $absolute,
                uuid: $uuid,
                row: $row,
                custom: $custom,
            );

            if (method_exists($gallery, 'default') && method_exists($gallery::default(), 'attachMedia')) {
                try {
                    $gallery::default()->attachMedia([$media]);
                } catch (\Throwable) {
                    // Gallery pivot is optional for a readable pack restore.
                }
            }

            $report->created++;
        }
    }

    /**
     * @param  class-string  $vaultClass
     * @param  array<string, mixed>  $row
     * @param  array<string, mixed>  $custom
     */
    private function storeVaultFile(string $vaultClass, string $absolute, string $uuid, array $row, array $custom): object
    {
        $vault = $vaultClass::current();
        $collection = (string) ($row['collection_name'] ?? 'images');
        $fileName = (string) ($row['file_name'] ?? basename($absolute));
        $displayName = isset($row['name']) ? (string) $row['name'] : pathinfo($fileName, PATHINFO_FILENAME);
        $mime = (string) ($row['mime_type'] ?? (mime_content_type($absolute) ?: 'application/octet-stream'));
        $diskName = (string) config('vmedia.disk', 'public');

        // Prefer Spatie when the medialibrary config is complete; otherwise write
        // the vault row directly so Site Pack import works in slim testbenches.
        if (is_string(config('media-library.file_namer')) && config('media-library.file_namer') !== '') {
            try {
                $adder = $vault->addMedia($absolute)
                    ->preservingOriginal()
                    ->usingName($displayName)
                    ->usingFileName($fileName);

                if ($custom !== []) {
                    $adder->withCustomProperties($custom);
                }

                $media = $adder->toMediaCollection($collection);

                if ((string) $media->uuid !== $uuid) {
                    $media->uuid = $uuid;
                    $media->save();
                }

                return $media;
            } catch (\Throwable) {
                // Fall through to the direct writer.
            }
        }

        /** @var class-string<MediaItem> $mediaItem */
        $mediaItem = MediaItem::class;

        $media = new $mediaItem;
        $media->forceFill([
            'model_type' => $vault->getMorphClass(),
            'model_id' => $vault->getKey(),
            'uuid' => $uuid,
            'collection_name' => $collection,
            'name' => $displayName,
            'file_name' => $fileName,
            'mime_type' => $mime,
            'disk' => $diskName,
            'conversions_disk' => $diskName,
            'size' => filesize($absolute) ?: 0,
            'manipulations' => [],
            'custom_properties' => $custom,
            'generated_conversions' => [],
            'responsive_images' => [],
            'order_column' => 1,
        ]);
        $media->save();

        Storage::disk($diskName)->put(
            $media->getKey() . '/' . $fileName,
            File::get($absolute),
        );

        return $media;
    }

    private function importBranding(string $packRoot, ImportOptions $options, ImportReport $report): void
    {
        $path = is_file($packRoot . '/files/branding.json')
            ? $packRoot . '/files/branding.json'
            : $packRoot . '/media/branding.json';

        if (! is_file($path)) {
            return;
        }

        /** @var array{items?: list<array<string, mixed>>} $payload */
        $payload = json_decode((string) File::get($path), true, 512, JSON_THROW_ON_ERROR);
        $items = $payload['items'] ?? [];

        if ($items === []) {
            return;
        }

        /** @var VoodbuilderSettings|null $record */
        $record = VoodbuilderSettings::query()->first();
        $data = is_array($record?->data) ? $record->data : VoodbuilderSettings::defaults();
        $changed = false;

        foreach ($items as $row) {
            $key = (string) ($row['key'] ?? '');
            $packPath = (string) ($row['pack_path'] ?? '');
            $source = (string) ($row['source'] ?? '');

            if ($key === '' || $packPath === '') {
                continue;
            }

            $absolute = $packRoot . '/' . ltrim(str_replace(['\\', '..'], ['/', ''], $packPath), '/');

            if (! is_file($absolute)) {
                $report->warning("Asset branding [{$key}] assente nel pacchetto.");

                continue;
            }

            $destination = $source !== '' ? ltrim($source, '/') : ('voodbuilder/branding/' . $key . '/' . basename($packPath));

            if ($options->mode === ImportMode::Skip && filled($data[$key] ?? null) && Storage::disk('public')->exists((string) $data[$key])) {
                $report->skipped++;

                continue;
            }

            Storage::disk('public')->put($destination, File::get($absolute));
            $data[$key] = $destination;
            $changed = true;
            $report->updated++;
        }

        if ($changed) {
            if ($record === null) {
                VoodbuilderSettings::query()->create(['data' => $data]);
            } else {
                $record->fill(['data' => $data])->save();
            }

            VoodbuilderSettings::clearCache();
        }
    }

    private function rewriteContentUrls(): void
    {
        if (! $this->available()) {
            return;
        }

        /** @var class-string<MediaItem> $mediaItem */
        $mediaItem = MediaItem::class;

        $urlByUuid = [];

        foreach ($mediaItem::query()->whereNotNull('uuid')->get() as $media) {
            $uuid = strtolower((string) $media->uuid);

            if ($uuid === '') {
                continue;
            }

            $url = $this->publicUrl($media);

            if ($url === null) {
                continue;
            }

            $urlByUuid[$uuid] = $url;
        }

        if ($urlByUuid === []) {
            return;
        }

        foreach (SitePage::query()->orderBy('id')->cursor() as $page) {
            $payload = $page->builder_payload;
            $content = $page->content;
            $newPayload = $this->rewriteValue($payload, $urlByUuid);
            $newContent = $this->rewriteValue($content, $urlByUuid);

            if ($newPayload !== $payload || $newContent !== $content) {
                $page->forceFill([
                    'builder_payload' => $newPayload,
                    'content' => $newContent,
                ])->save();
            }
        }

        foreach (ChromeLayout::query()->orderBy('id')->cursor() as $layout) {
            $html = $layout->html;
            $newHtml = $this->rewriteValue($html, $urlByUuid);

            if ($newHtml !== $html) {
                $layout->forceFill(['html' => $newHtml])->save();
            }
        }

        if (class_exists(PageTemplate::class)) {
            foreach (PageTemplate::query()->orderBy('id')->cursor() as $template) {
                $html = $template->html;
                $newHtml = $this->rewriteValue($html, $urlByUuid);

                if ($newHtml !== $html) {
                    $template->forceFill(['html' => $newHtml])->save();
                }
            }
        }

        if (class_exists(BuilderComponent::class)) {
            foreach (BuilderComponent::query()->orderBy('id')->cursor() as $component) {
                $html = $component->html ?? null;
                $newHtml = $this->rewriteValue($html, $urlByUuid);

                if ($newHtml !== $html) {
                    $component->forceFill(['html' => $newHtml])->save();
                }
            }
        }
    }

    /**
     * @param  array<string, string>  $urlByUuid
     */
    private function rewriteValue(mixed $value, array $urlByUuid): mixed
    {
        if (is_string($value)) {
            return $this->rewriteString($value, $urlByUuid);
        }

        if (! is_array($value)) {
            return $value;
        }

        $out = [];

        foreach ($value as $key => $item) {
            $out[$key] = $this->rewriteValue($item, $urlByUuid);
        }

        return $out;
    }

    /**
     * @param  array<string, string>  $urlByUuid
     */
    private function rewriteString(string $html, array $urlByUuid): string
    {
        if ($html === '' || ! str_contains($html, 'data-vb-media-uuid')) {
            return $html;
        }

        return (string) preg_replace_callback(
            '/(<[^>]*data-vb-media-uuid=(["\'])([0-9a-fA-F-]{36})\2[^>]*>)/i',
            function (array $matches) use ($urlByUuid): string {
                $tag = $matches[1];
                $uuid = strtolower($matches[3]);
                $url = $urlByUuid[$uuid] ?? null;

                if ($url === null) {
                    return $tag;
                }

                if (preg_match('/\ssrc=(["\'])(.*?)\1/i', $tag)) {
                    return (string) preg_replace('/\ssrc=(["\'])(.*?)\1/i', ' src="' . $url . '"', $tag, 1);
                }

                return rtrim(substr($tag, 0, -1)) . ' src="' . $url . '">';
            },
            $html,
        );
    }

    private function brandingInScope(ExportScope $scope): bool
    {
        $allowed = $scope->unitKeysFor('settings');

        return $allowed === null || $allowed !== [];
    }

    /**
     * Resolve the on-disk file for a vault row without requiring a fully
     * configured Spatie URL generator (testbench often leaves it null).
     */
    private function absolutePath(object $media): ?string
    {
        try {
            $path = $media->getPath();

            if (is_string($path) && $path !== '' && is_file($path)) {
                return $path;
            }
        } catch (\Throwable) {
            // Fall through to disk heuristics.
        }

        $diskName = (string) ($media->disk ?? 'public');
        $fileName = (string) ($media->file_name ?? '');

        if ($fileName === '') {
            return null;
        }

        $disk = Storage::disk($diskName);
        $candidates = array_values(array_filter([
            (string) ($media->id ?? '') . '/' . $fileName,
            (string) ($media->model_id ?? '') . '/' . $fileName,
            $fileName,
        ]));

        foreach ($candidates as $relative) {
            if ($relative !== '/' . $fileName && $disk->exists($relative)) {
                return $disk->path($relative);
            }
        }

        return null;
    }

    private function publicUrl(object $media): ?string
    {
        try {
            $url = $media->getUrl();

            if (is_string($url) && $url !== '') {
                return $url;
            }
        } catch (\Throwable) {
            // Fall through.
        }

        $diskName = (string) ($media->disk ?? 'public');
        $fileName = (string) ($media->file_name ?? '');

        if ($fileName === '') {
            return null;
        }

        $disk = Storage::disk($diskName);
        $candidates = array_values(array_filter([
            (string) ($media->id ?? '') . '/' . $fileName,
            (string) ($media->model_id ?? '') . '/' . $fileName,
            $fileName,
        ]));

        foreach ($candidates as $relative) {
            if ($relative !== '/' . $fileName && $disk->exists($relative)) {
                return $disk->url($relative);
            }
        }

        return null;
    }
}
