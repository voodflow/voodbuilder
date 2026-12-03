<?php

declare(strict_types=1);

namespace Voodflow\Voodbuilder\Filament\Pages;

use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Storage;
use Voodflow\Voodbuilder\SitePack\ImportMode;
use Voodflow\Voodbuilder\SitePack\SitePackImporter;
use Voodflow\Voodbuilder\Support\AdminAuthorization;

/**
 * Import a VoodBuilder site pack on a production install.
 *
 * The preview action runs the exact same importer with `dryRun`, so an operator
 * sees what would change before writing anything. Rows the pack does not carry
 * are never touched.
 *
 * @property-read Schema $form
 */
class SitePackPage extends Page
{
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-archive-box-arrow-down';

    protected static ?int $navigationSort = 6;

    protected static ?string $slug = 'voodbuilder/site-pack';

    /** @var array<string, mixed> */
    public ?array $data = [];

    /** @var array<string, mixed>|null */
    public ?array $report = null;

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
            'mode' => ImportMode::Skip->value,
            'units' => [],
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
                        ->required(),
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
                    TagsInput::make('units')
                        ->label(__('voodbuilder::admin.site_pack.units'))
                        ->placeholder(__('voodbuilder::admin.site_pack.units_placeholder'))
                        ->helperText(__('voodbuilder::admin.site_pack.units_help')),
                    Toggle::make('dryRun')
                        ->label(__('voodbuilder::admin.site_pack.dry_run'))
                        ->default(true)
                        ->helperText(__('voodbuilder::admin.site_pack.dry_run_help')),
                ]),
        ]);
    }

    public function preview(): void
    {
        $this->run(dryRun: true);
    }

    public function import(): void
    {
        $this->run(dryRun: false);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('site-pack-form')
                ->footer([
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
                ]),
            View::make('voodbuilder::filament.pages.site-pack-report')
                ->viewData(fn (): array => ['report' => $this->report]),
        ]);
    }

    public function getTitle(): string | Htmlable
    {
        return __('voodbuilder::admin.site_pack.title');
    }

    private function run(bool $dryRun): void
    {
        abort_unless(static::canAccess(), 403);

        $state = $this->form->getState();
        $path = Storage::disk('local')->path((string) ($state['pack'] ?? ''));

        if (! is_file($path)) {
            Notification::make()
                ->title(__('voodbuilder::admin.site_pack.missing_file'))
                ->danger()
                ->send();

            return;
        }

        $unitKeys = array_values(array_filter((array) ($state['units'] ?? []), static fn ($unit): bool => is_string($unit) && $unit !== ''));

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

        // A successfully applied pack is no longer needed: keep the admin storage tidy.
        if (! $dryRun && $report->ok()) {
            Storage::disk('local')->delete((string) ($state['pack'] ?? ''));
        }
    }
}
