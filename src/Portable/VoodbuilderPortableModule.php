<?php

declare(strict_types=1);

namespace Voodflow\Voodbuilder\Portable;

use Voodflow\Voodbuilder\SitePack\ExportScope as SiteExportScope;
use Voodflow\Voodbuilder\SitePack\ImportMode as SiteImportMode;
use Voodflow\Voodbuilder\SitePack\ImportOptions as SiteImportOptions;
use Voodflow\Voodbuilder\SitePack\ImportReport as SiteImportReport;
use Voodflow\Voodbuilder\SitePack\MediaReferenceScanner;
use Voodflow\Voodbuilder\SitePack\SitePackRegistry;
use Voodflow\Vportable\Contracts\PortableModule;
use Voodflow\Vportable\Support\ExportScope;
use Voodflow\Vportable\Support\ImportOptions;
use Voodflow\Vportable\Support\ImportReport;
use Voodflow\Vportable\Support\PackReader;
use Voodflow\Vportable\Support\PackWriter;
use Voodflow\Vportable\Support\PortableUnit;

/**
 * Exposes the whole VoodBuilder site as one Vportable module.
 *
 * Registered by the service provider only when `voodflow/vportable` is
 * installed. Units use the same flat `entity:key` keys as the standalone CLI
 * (`pages:home@it`, `menus:main@it`, …), so both transports share one format.
 */
final class VoodbuilderPortableModule implements PortableModule
{
    public function __construct(private readonly SitePackRegistry $registry) {}

    public function key(): string
    {
        return 'voodbuilder';
    }

    public function label(): string
    {
        return 'Voodbuilder';
    }

    public function version(): string
    {
        return '1.0.0';
    }

    public function dependencies(): array
    {
        return [];
    }

    public function export(PackWriter $writer, ?ExportScope $scope = null): void
    {
        $units = $scope?->unitKeysFor($this->key());
        $siteScope = $units === null
            ? SiteExportScope::all()
            : SiteExportScope::forUnits($units);

        $adapter = new VportablePackageWriter($writer);

        foreach ($this->registry->ordered() as $module) {
            if ($siteScope->isSelective() && $siteScope->unitKeysFor($module->key()) === []) {
                continue;
            }

            $module->export($adapter, $siteScope);
        }
    }

    public function import(PackReader $reader, ImportOptions $options): ImportReport
    {
        $units = $options->onlyUnits[$this->key()] ?? null;

        $siteOptions = new SiteImportOptions(
            mode: SiteImportMode::from($options->mode->value),
            dryRun: $options->dryRun,
            unitKeys: is_array($units) ? array_values($units) : null,
            importFiles: true,
            actor: $options->actor,
        );

        $adapter = new VportablePackageReader($reader);
        $siteReport = new SiteImportReport;

        foreach ($this->registry->ordered() as $module) {
            if (! $adapter->has($module->file())) {
                continue;
            }

            if ($siteOptions->unitKeys !== null && $siteOptions->unitKeysFor($module->key()) === []) {
                continue;
            }

            $module->import($adapter, $siteOptions, $siteReport);
        }

        return $this->toPortableReport($siteReport);
    }

    public function collectMediaReferences(?ExportScope $scope = null): array
    {
        $units = $scope?->unitKeysFor($this->key());
        $siteScope = $units === null
            ? SiteExportScope::all()
            : SiteExportScope::forUnits($units);

        return (new MediaReferenceScanner)->collectUuids($siteScope);
    }

    public function listUnits(?string $search = null, int $limit = 50): array
    {
        $units = [];

        foreach ($this->registry->units($search, $limit) as $unit) {
            $units[] = new PortableUnit(
                key: $unit->key,
                label: '[' . $unit->module . '] ' . $unit->label,
                meta: $unit->meta,
            );
        }

        return $units;
    }

    private function toPortableReport(SiteImportReport $site): ImportReport
    {
        $report = new ImportReport(
            created: $site->created,
            updated: $site->updated,
            skipped: $site->skipped,
            duplicated: $site->duplicated,
        );

        foreach ($site->toArray()['messages'] as $message) {
            $report = match ($message['level']) {
                'error' => $report->error($message['message']),
                'warning' => $report->warning($message['message']),
                default => $report->info($message['message']),
            };
        }

        return $report;
    }
}
