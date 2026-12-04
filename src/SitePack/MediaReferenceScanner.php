<?php

declare(strict_types=1);

namespace Voodflow\Voodbuilder\SitePack;

use Voodflow\Voodbuilder\Models\BuilderComponent;
use Voodflow\Voodbuilder\Models\ChromeLayout;
use Voodflow\Voodbuilder\Models\PageTemplate;
use Voodflow\Voodbuilder\Models\SitePage;
use Voodflow\Voodbuilder\Models\VoodbuilderSettings;
use Voodflow\Vpopups\Models\BuilderPopup;

/**
 * Collects vault UUIDs and branding paths that a site pack must carry.
 *
 * Images in the builder live as HTML attributes (`data-vb-media-uuid`) plus a
 * `src` that points at the source install's storage. Branding (logo, favicon,
 * SEO image) is a relative path on the public disk. Neither travels with the
 * entity JSON alone, so export has to harvest them explicitly.
 */
final class MediaReferenceScanner
{
    /** @var list<string> */
    public const BRANDING_KEYS = [
        'logo',
        'logo_mobile',
        'favicon',
        'favicon_dark',
        'seo_default_image',
        'geo_organization_logo',
    ];

    /**
     * Stable UUIDs referenced by the content in scope.
     *
     * @return list<string>
     */
    public function collectUuids(ExportScope $scope): array
    {
        $uuids = [];

        $this->scanPages($scope, $uuids);
        $this->scanLayouts($scope, $uuids);
        $this->scanTemplates($scope, $uuids);
        $this->scanComponents($scope, $uuids);
        $this->scanPopups($scope, $uuids);

        if ($this->moduleInScope($scope->unitKeysFor('settings'))) {
            $this->scanSettings($uuids);
        }

        $uuids = array_values(array_unique(array_filter($uuids)));
        sort($uuids);

        return $uuids;
    }

    /**
     * Branding paths currently stored in site settings (relative to the public disk).
     *
     * @return array<string, string> settings key => relative path
     */
    public function collectBrandingPaths(): array
    {
        $data = $this->settingsData();
        $paths = [];

        foreach (self::BRANDING_KEYS as $key) {
            $value = VoodbuilderSettings::normalizeUploadValue($data[$key] ?? null);

            if ($value === null || $value === '') {
                continue;
            }

            if (str_starts_with($value, 'http://') || str_starts_with($value, 'https://')) {
                continue;
            }

            $paths[$key] = ltrim($value, '/');
        }

        return $paths;
    }

    /**
     * Extract UUIDs from an arbitrary string or nested structure.
     *
     * @return list<string>
     */
    public function extractUuids(mixed $payload): array
    {
        $found = [];
        $this->walk($payload, $found);

        return array_values(array_unique($found));
    }

    /**
     * @param  list<string>  $uuids
     */
    private function scanPages(ExportScope $scope, array &$uuids): void
    {
        $allowed = $scope->unitKeysFor('pages');

        if (! $this->moduleInScope($allowed)) {
            return;
        }

        foreach (SitePage::query()->orderBy('id')->get() as $page) {
            $unitKey = $page->slug . '@' . $page->locale;

            if (! $this->allows($allowed, $unitKey)) {
                continue;
            }

            $this->walk($page->content, $uuids);
            $this->walk($page->builder_payload, $uuids);
            $this->walk($page->excerpt, $uuids);
        }
    }

    /**
     * @param  list<string>  $uuids
     */
    private function scanLayouts(ExportScope $scope, array &$uuids): void
    {
        $allowed = $scope->unitKeysFor('chrome_layouts');

        if (! $this->moduleInScope($allowed)) {
            return;
        }

        foreach (ChromeLayout::query()->orderBy('id')->get() as $layout) {
            if (! $this->allows($allowed, (string) $layout->slug)) {
                continue;
            }

            $this->walk($layout->html, $uuids);
            $this->walk($layout->css, $uuids);
            $this->walk($layout->js, $uuids);
        }
    }

    /**
     * @param  list<string>  $uuids
     */
    private function scanTemplates(ExportScope $scope, array &$uuids): void
    {
        $allowed = $scope->unitKeysFor('page_templates');

        if (! class_exists(PageTemplate::class) || ! $this->moduleInScope($allowed)) {
            return;
        }

        foreach (PageTemplate::query()->orderBy('id')->get() as $template) {
            $unitKey = $template->name . '|' . (string) ($template->category ?? '');

            if (! $this->allows($allowed, $unitKey)) {
                continue;
            }

            $this->walk($template->html ?? null, $uuids);
            $this->walk($template->css ?? null, $uuids);
            $this->walk($template->js ?? null, $uuids);
        }
    }

    /**
     * @param  list<string>  $uuids
     */
    private function scanComponents(ExportScope $scope, array &$uuids): void
    {
        $allowed = $scope->unitKeysFor('components');

        if (! class_exists(BuilderComponent::class) || ! $this->moduleInScope($allowed)) {
            return;
        }

        foreach (BuilderComponent::query()->orderBy('id')->get() as $component) {
            $unitKey = $component->name . '|' . (string) ($component->category ?? '');

            if (! $this->allows($allowed, $unitKey)) {
                continue;
            }

            $this->walk($component->html ?? null, $uuids);
            $this->walk($component->css ?? null, $uuids);
            $this->walk($component->properties ?? null, $uuids);
        }
    }

    /**
     * @param  list<string>  $uuids
     */
    private function scanPopups(ExportScope $scope, array &$uuids): void
    {
        $allowed = $scope->unitKeysFor('popups');

        if (! class_exists(BuilderPopup::class) || ! $this->moduleInScope($allowed)) {
            return;
        }

        foreach (BuilderPopup::query()->orderBy('id')->get() as $popup) {
            $this->walk($popup->html ?? null, $uuids);
            $this->walk($popup->css ?? null, $uuids);
            $this->walk($popup->builder_payload ?? null, $uuids);
        }
    }

    /**
     * @param  list<string>|null  $allowed
     */
    private function moduleInScope(?array $allowed): bool
    {
        // null = entire module; [] = selective export that omitted this module.
        return $allowed === null || $allowed !== [];
    }

    /**
     * @param  list<string>|null  $allowed
     */
    private function allows(?array $allowed, string $unitKey): bool
    {
        return $allowed === null || in_array($unitKey, $allowed, true);
    }

    /**
     * @param  list<string>  $uuids
     */
    private function scanSettings(array &$uuids): void
    {
        $this->walk($this->settingsData(), $uuids);
    }

    /**
     * @return array<string, mixed>
     */
    private function settingsData(): array
    {
        /** @var VoodbuilderSettings|null $record */
        $record = VoodbuilderSettings::query()->first();
        $data = $record?->data;

        return is_array($data) ? $data : [];
    }

    /**
     * @param  list<string>  $found
     */
    private function walk(mixed $value, array &$found): void
    {
        if (is_string($value)) {
            $this->extractFromString($value, $found);

            return;
        }

        if (! is_array($value)) {
            return;
        }

        foreach ($value as $item) {
            $this->walk($item, $found);
        }
    }

    /**
     * @param  list<string>  $found
     */
    private function extractFromString(string $value, array &$found): void
    {
        if ($value === '') {
            return;
        }

        if (preg_match_all('/data-vb-media-uuid=(["\'])([0-9a-fA-F-]{36})\1/', $value, $matches)) {
            foreach ($matches[2] as $uuid) {
                $found[] = strtolower($uuid);
            }
        }

        if (preg_match_all('/\b([0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12})\b/', $value, $loose)) {
            // Only keep UUIDs that already appear next to a media attribute marker
            // or as a dedicated JSON value — avoid harvesting random ids from CSS.
            // The data-vb-media-uuid pass above is the primary source; this second
            // pass only catches `"uuid":"…"` style payloads without the HTML attr.
            if (str_contains($value, 'vb-media') || str_contains($value, '"uuid"') || str_contains($value, "'uuid'")) {
                foreach ($loose[1] as $uuid) {
                    $found[] = strtolower($uuid);
                }
            }
        }
    }
}
