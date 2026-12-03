<?php

declare(strict_types=1);

namespace Voodflow\Voodbuilder\Filament\Pages;

use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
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
 * Export writes a ZIP with everything the builder owns (layouts, settings,
 * menus, pages, fonts, API sources, model integrations, components, popups)
 * and downloads it from the browser; import applies such a ZIP on the target
 * install, previewing the result first.
 *
 * Both directions share the same selection model: the units are checkboxes in
 * one collapsible section per entity module, and **no selection means
 * everything**. That keeps the common case (a full pack) a single click while
 * still allowing a point export/import of a single page or menu.
 *
 * @property-read Schema $form
 */
class SitePackPage extends Page
{
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-archive-box';

    protected static ?int $navigationSort = 6;

    protected static ?string $slug = 'voodbuilder/site-pack';

    /** @var array<string, mixed> */
    public ?array $data = [];

    /** @var array<string, mixed>|null */
    public ?array $report = null;

    /**
     * Units read from the uploaded archive, memoised per path.
     *
     * The import tab is re-rendered when the file changes: unzipping the same
     * pack on every render would be wasteful.
     *
     * @var array<string, array<string, array{label: string, units: list<SitePackUnit>}>>
     */
    private array $zipUnitCache = [];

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

        $this->form->fill([
            'export_units' => [],
            'export_label' => '',
            'pack' => null,
            'mode' => ImportMode::Skip->value,
            'import_units' => [],
            'dryRun' => true,
        ]);
    }

    public function defaultForm(Schema $schema): Schema
    {
        return $schema->statePath('data');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Tabs::make('site_pack')
                ->persistTabInQueryString()
                ->tabs([
                    $this->exportTab(),
                    $this->importTab(),
                ]),
        ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('site-pack-form'),
            View::make('voodbuilder::filament.pages.site-pack-report')
                ->viewData(fn (): array => ['report' => $this->report]),
        ]);
    }

    public function getTitle(): string | Htmlable
    {
        return __('voodbuilder::admin.site_pack.title');
    }

    /**
     * Build the archive and hand it to the browser.
     *
     * The response is returned from the action closure, which is what Livewire
     * turns into a file download: it must not be sent from here.
     */
    public function export(): ?BinaryFileResponse
    {
        abort_unless(static::canAccess(), 403);

        // Raw state, not `getState()`: that validates the whole form, and the
        // import tab's required upload would block every export. Export has
        // nothing to validate beyond the label, which the field already caps.
        $state = (array) $this->form->getRawState();

        /** @var array<string, mixed> $groups */
        $groups = (array) ($state['export_units'] ?? []);
        $unitKeys = $this->flattenUnits($groups);
        $label = trim((string) ($state['export_label'] ?? ''));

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
        $this->run(dryRun: true);
    }

    public function import(): void
    {
        $this->run(dryRun: false);
    }

    private function exportTab(): Tab
    {
        return Tab::make(__('voodbuilder::admin.site_pack.export_tab'))
            ->icon('heroicon-o-arrow-down-tray')
            ->schema([
                Section::make(__('voodbuilder::admin.site_pack.export_section'))
                    ->description(__('voodbuilder::admin.site_pack.export_help'))
                    ->schema([
                        ...$this->unitSections(
                            app(SitePack::class)->unitGroups(),
                            'export_units',
                            __('voodbuilder::admin.site_pack.export_empty'),
                        ),
                        TextInput::make('export_label')
                            ->label(__('voodbuilder::admin.site_pack.export_label'))
                            ->placeholder((string) config('app.name'))
                            ->maxLength(60)
                            ->helperText(__('voodbuilder::admin.site_pack.export_label_help')),
                        Actions::make([
                            Action::make('export')
                                ->label(__('voodbuilder::admin.site_pack.export'))
                                ->icon('heroicon-o-arrow-down-tray')
                                ->action(fn (): ?BinaryFileResponse => $this->export()),
                        ]),
                    ]),
            ]);
    }

    private function importTab(): Tab
    {
        $groups = $this->importGroups();

        return Tab::make(__('voodbuilder::admin.site_pack.import_tab'))
            ->icon('heroicon-o-arrow-up-tray')
            ->schema([
                Section::make(__('voodbuilder::admin.site_pack.section'))
                    ->description(__('voodbuilder::admin.site_pack.section_help'))
                    ->schema([
                        FileUpload::make('pack')
                            ->label(__('voodbuilder::admin.site_pack.file'))
                            ->disk('local')
                            ->directory('voodbuilder/imports')
                            ->acceptedFileTypes([
                                'application/zip',
                                'application/x-zip',
                                'application/x-zip-compressed',
                                'application/octet-stream',
                            ])
                            ->maxSize((int) config('voodbuilder.site_packs.max_size', 51200))
                            ->required()
                            ->live()
                            ->afterStateUpdated(function (Set $set): void {
                                // The unit list belongs to the archive: a new
                                // file must not keep the old selection.
                                $set('import_units', []);
                            }),
                        Select::make('mode')
                            ->label(__('voodbuilder::admin.site_pack.mode'))
                            ->options([
                                ImportMode::Skip->value => __('voodbuilder::admin.site_pack.mode_skip'),
                                ImportMode::Update->value => __('voodbuilder::admin.site_pack.mode_update'),
                                ImportMode::Duplicate->value => __('voodbuilder::admin.site_pack.mode_duplicate'),
                            ])
                            ->default(ImportMode::Skip->value)
                            ->required()
                            ->helperText(__('voodbuilder::admin.site_pack.mode_help')),
                        Toggle::make('dryRun')
                            ->label(__('voodbuilder::admin.site_pack.dry_run'))
                            ->default(true)
                            ->helperText(__('voodbuilder::admin.site_pack.dry_run_help')),
                    ]),
                Section::make(__('voodbuilder::admin.site_pack.units'))
                    ->description(__('voodbuilder::admin.site_pack.units_help'))
                    ->schema($this->unitSections(
                        $groups,
                        'import_units',
                        __('voodbuilder::admin.site_pack.units_pending'),
                    )),
                Actions::make([
                    Action::make('preview')
                        ->label(__('voodbuilder::admin.site_pack.preview'))
                        ->color('gray')
                        ->action('preview'),
                    Action::make('import')
                        ->label(__('voodbuilder::admin.site_pack.import'))
                        ->requiresConfirmation()
                        ->action('import'),
                ]),
            ]);
    }

    /**
     * One collapsible section per module, each holding its units as checkboxes.
     *
     * @param  array<string, array{label: string, units: list<SitePackUnit>}>  $groups
     * @return list<Section>
     */
    private function unitSections(array $groups, string $statePath, string $emptyMessage): array
    {
        if ($groups === []) {
            return [
                Section::make()->description($emptyMessage),
            ];
        }

        $sections = [];

        foreach ($groups as $module => $group) {
            $options = [];

            foreach ($group['units'] as $unit) {
                $options[$unit->key] = $unit->label;
            }

            $sections[] = Section::make($group['label'] . ' (' . count($options) . ')')
                ->collapsible()
                ->collapsed()
                ->schema([
                    CheckboxList::make($statePath . '.' . $module)
                        ->hiddenLabel()
                        ->options($options)
                        ->columns(2)
                        ->bulkToggleable(),
                ]);
        }

        return $sections;
    }

    /**
     * Units of the archive currently uploaded, if any.
     *
     * @return array<string, array{label: string, units: list<SitePackUnit>}>
     */
    private function importGroups(): array
    {
        $path = $this->resolvePackPath($this->data['pack'] ?? null);

        if ($path === null) {
            return [];
        }

        return $this->zipUnitCache[$path] ??= app(SitePack::class)->unitsInZip($path);
    }

    private function run(bool $dryRun): void
    {
        abort_unless(static::canAccess(), 403);

        $state = $this->form->getState();
        $path = $this->resolvePackPath($state['pack'] ?? null);

        if ($path === null) {
            Notification::make()
                ->title(__('voodbuilder::admin.site_pack.missing_file'))
                ->danger()
                ->send();

            return;
        }

        /** @var array<string, mixed> $groups */
        $groups = (array) ($state['import_units'] ?? []);
        $unitKeys = $this->flattenUnits($groups);

        $report = app(SitePackImporter::class)->import(
            $path,
            mode: ImportMode::from((string) ($state['mode'] ?? ImportMode::Skip->value)),
            dryRun: $dryRun,
            actor: 'filament:' . (auth()->id() ?? 'guest'),
            unitKeys: $unitKeys === [] ? null : $unitKeys,
        );
        $this->report = $report->toArray();

        $notification = Notification::make()
            ->title($dryRun
                ? __('voodbuilder::admin.site_pack.preview_done')
                : __('voodbuilder::admin.site_pack.import_done'))
            ->body(__('voodbuilder::admin.site_pack.summary', [
                'created' => $report->created,
                'updated' => $report->updated,
                'skipped' => $report->skipped,
                'failed' => $report->failed,
            ]));

        if ($report->ok()) {
            $notification->success();
        } else {
            $notification->danger();
        }

        $notification->send();

        // A successfully applied pack is no longer needed: keep the admin
        // storage tidy. A temporary upload is deleted by Livewire itself.
        if (! $dryRun && $report->ok()) {
            $stored = (string) ($state['pack'] ?? '');

            if ($stored !== '' && Storage::disk('local')->exists($stored)) {
                Storage::disk('local')->delete($stored);
            }
        }
    }

    /**
     * Absolute path of the uploaded archive, whatever state shape it has.
     *
     * A `FileUpload` hands over a `TemporaryUploadedFile` until the form state
     * is dehydrated, then the path on the `local` disk.
     */
    private function resolvePackPath(mixed $value): ?string
    {
        if (is_array($value)) {
            $value = reset($value) ?: null;
        }

        if ($value instanceof TemporaryUploadedFile) {
            $real = $value->getRealPath();

            return is_string($real) && is_file($real) ? $real : null;
        }

        if (! is_string($value) || $value === '') {
            return null;
        }

        $absolute = Storage::disk('local')->path($value);

        if (is_file($absolute)) {
            return $absolute;
        }

        return is_file($value) ? $value : null;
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
