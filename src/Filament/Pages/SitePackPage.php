<?php

declare(strict_types=1);

namespace Voodflow\Voodbuilder\Filament\Pages;

use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;
use Voodflow\Voodbuilder\SitePack\ImportMode;
use Voodflow\Voodbuilder\SitePack\SitePack;
use Voodflow\Voodbuilder\SitePack\SitePackExporter;
use Voodflow\Voodbuilder\SitePack\SitePackImporter;
use Voodflow\Voodbuilder\SitePack\SitePackUnit;
use Voodflow\Voodbuilder\Support\AdminAuthorization;

/**
 * Move a VoodBuilder site between installations, in both directions.
 *
 * The page is plain Livewire with a Blade view of its own rather than a Filament
 * schema: a pack is two workflows (build, apply) on top of a potentially long
 * list of selectable rows, which reads better as one laid-out screen than as a
 * stack of generated panels.
 *
 * Export writes a ZIP with everything the builder owns and downloads it from
 * the browser; import applies such a ZIP on the target install, previewing the
 * result first. **No selection means everything**, so promoting a whole site
 * stays a single click while a single page or menu can still be moved alone.
 */
class SitePackPage extends Page
{
    use WithFileUploads;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-archive-box';

    protected static ?int $navigationSort = 6;

    protected static ?string $slug = 'voodbuilder/site-pack';

    protected string $view = 'voodbuilder::filament.pages.site-pack';

    /**
     * Active tab: `export` or `import`.
     *
     * It lives on the component, not in Alpine: a Livewire re-render after a
     * preview would otherwise flip the operator back to the export tab, and
     * the query string keeps the tab when the page is reloaded.
     */
    #[Url(as: 'tab')]
    public string $tab = 'export';

    /**
     * Selected export units, shaped `module => list<unit key>`.
     *
     * @var array<string, list<string>>
     */
    public array $exportUnits = [];

    public string $exportLabel = '';

    /** The uploaded archive, a `TemporaryUploadedFile` until the import runs. */
    public ?TemporaryUploadedFile $pack = null;

    public string $mode = 'skip';

    /**
     * Selected import units, shaped `module => list<unit key>`.
     *
     * @var array<string, list<string>>
     */
    public array $importUnits = [];

    /** @var array<string, mixed>|null */
    public ?array $report = null;

    /**
     * Whether the report on screen came from a preview.
     *
     * The page has to say it out loud: a dry run that looks like a real import
     * is worse than no report at all.
     */
    public ?bool $reportIsPreview = null;

    public ?string $reportPack = null;

    public static function getNavigationGroup(): ?string
    {
        return __('voodbuilder::admin.navigation.group');
    }

    public static function getNavigationLabel(): string
    {
        return __('voodbuilder::admin.site_pack.navigation');
    }

    public static function canAccess(): bool
    {
        return AdminAuthorization::allows(auth()->user(), 'View:VoodbuilderSettingsPage');
    }

    public static function shouldRegisterNavigation(): bool
    {
        return (bool) config('voodbuilder.site_packs.enabled', true)
            && static::canAccess()
            && parent::shouldRegisterNavigation();
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);
    }

    public function getTitle(): string | Htmlable
    {
        return __('voodbuilder::admin.site_pack.title');
    }

    public function getSubheading(): string | Htmlable | null
    {
        return __('voodbuilder::admin.site_pack.subtitle');
    }

    /**
     * A new archive invalidates both the unit list and the report: they belong
     * to the file that produced them.
     */
    public function updatedPack(): void
    {
        $this->importUnits = [];
        $this->report = null;
        $this->reportIsPreview = null;
    }

    /**
     * Build the archive and hand it to the browser.
     *
     * The response is returned from the method, which is what Livewire turns
     * into a file download: it must not be sent from here.
     */
    public function export(): ?BinaryFileResponse
    {
        abort_unless(static::canAccess(), 403);

        $unitKeys = $this->flattenUnits($this->exportUnits);
        $label = trim($this->exportLabel);

        try {
            $result = app(SitePackExporter::class)->export(
                unitKeys: $unitKeys === [] ? null : $unitKeys,
                label: $label === '' ? null : $label,
            );
        } catch (Throwable $exception) {
            Notification::make()
                ->danger()
                ->title(__('voodbuilder::admin.site_pack.export_failed'))
                ->body($exception->getMessage())
                ->persistent()
                ->send();

            return null;
        }

        Notification::make()
            ->success()
            ->title(__('voodbuilder::admin.site_pack.export_done'))
            ->body(__('voodbuilder::admin.site_pack.export_summary', [
                'rows' => array_sum($result['counts']),
                'modules' => count($result['counts']),
                'units' => $unitKeys === []
                    ? __('voodbuilder::admin.site_pack.export_all_units')
                    : __('voodbuilder::admin.site_pack.export_selected_units', ['count' => count($unitKeys)]),
            ]))
            ->send();

        return response()->download($result['path'], basename($result['path']));
    }

    public function preview(): void
    {
        $this->run(isPreview: true);
    }

    public function import(): void
    {
        $this->run(isPreview: false);
    }

    /**
     * Forget the uploaded file, so the operator can pick another one.
     */
    public function clearPack(): void
    {
        $this->pack = null;
        $this->updatedPack();
    }

    public function render(): View
    {
        $zipPath = $this->packPath();
        $importGroups = $zipPath === null ? [] : $this->unitsOf($zipPath);

        $importUnitCount = 0;

        foreach ($importGroups as $group) {
            $importUnitCount += count($group['units']);
        }

        return view('voodbuilder::filament.pages.site-pack', [
            'exportGroups' => app(SitePack::class)->unitGroups(),
            'importGroups' => $importGroups,
            'exportSelectedCount' => count($this->flattenUnits($this->exportUnits)),
            'importSelectedCount' => count($this->flattenUnits($this->importUnits)),
            'importUnitCount' => $importUnitCount,
            'packName' => $this->pack?->getClientOriginalName(),
        ])->layout($this->getLayout(), [
            'livewire' => $this,
            'maxContentWidth' => $this->getMaxContentWidth(),
            ...$this->getLayoutData(),
        ]);
    }

    private function run(bool $isPreview): void
    {
        abort_unless(static::canAccess(), 403);

        $this->validate([
            'pack' => ['required', 'file', 'mimes:zip', 'max:' . (int) config('voodbuilder.site_packs.max_size', 51200)],
        ], attributes: [
            'pack' => __('voodbuilder::admin.site_pack.file'),
        ]);

        $path = $this->packPath();

        if ($path === null) {
            Notification::make()
                ->danger()
                ->title(__('voodbuilder::admin.site_pack.missing_file'))
                ->send();

            return;
        }

        $unitKeys = $this->flattenUnits($this->importUnits);

        $report = app(SitePackImporter::class)->import(
            $path,
            mode: ImportMode::tryFrom($this->mode) ?? ImportMode::Skip,
            dryRun: $isPreview,
            actor: 'filament:' . (auth()->id() ?? 'guest'),
            unitKeys: $unitKeys === [] ? null : $unitKeys,
        );

        $this->report = $report->toArray();
        $this->reportIsPreview = $isPreview;
        $this->reportPack = $this->pack?->getClientOriginalName();

        Notification::make()
            ->title($isPreview
                ? __('voodbuilder::admin.site_pack.preview_done')
                : __('voodbuilder::admin.site_pack.import_done'))
            ->body(__('voodbuilder::admin.site_pack.summary', [
                'created' => $report->created,
                'updated' => $report->updated,
                'skipped' => $report->skipped,
                'failed' => $report->failed,
            ]))
            ->{$report->ok() ? 'success' : 'danger'}()
            ->send();

        // A pack that has been applied is spent: keeping its temporary upload
        // around would only offer the operator a stale second import.
        if (! $isPreview && $report->ok()) {
            $this->pack = null;
            $this->importUnits = [];
        }
    }

    /**
     * Absolute path of the uploaded archive, when there is a readable one.
     */
    private function packPath(): ?string
    {
        $path = $this->pack?->getRealPath();

        return is_string($path) && is_file($path) ? $path : null;
    }

    /**
     * Units carried by an archive, tolerating a file that is not a pack at all.
     *
     * @return array<string, array{label: string, units: list<SitePackUnit>}>
     */
    private function unitsOf(string $path): array
    {
        try {
            return app(SitePack::class)->unitsInZip($path);
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * Flatten `module => [unitKey, …]` into the flat key list the pack expects.
     *
     * @param  array<string, mixed>  $groups
     * @return list<string>
     */
    private function flattenUnits(array $groups): array
    {
        $keys = [];

        foreach ($groups as $units) {
            if (! is_array($units)) {
                continue;
            }

            foreach ($units as $unit) {
                if (is_string($unit) && $unit !== '') {
                    $keys[$unit] = true;
                }
            }
        }

        return array_keys($keys);
    }
}
