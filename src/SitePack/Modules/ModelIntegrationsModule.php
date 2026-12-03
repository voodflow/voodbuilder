<?php

declare(strict_types=1);

namespace Voodflow\Voodbuilder\SitePack\Modules;

use Voodflow\Voodbuilder\Models\ModelIntegration;
use Voodflow\Voodbuilder\SitePack\Contracts\PackageReader;
use Voodflow\Voodbuilder\SitePack\ExportScope;
use Voodflow\Voodbuilder\SitePack\ImportMode;
use Voodflow\Voodbuilder\SitePack\ImportOptions;
use Voodflow\Voodbuilder\SitePack\ImportReport;
use Voodflow\Voodbuilder\SitePack\SitePackModule;
use Voodflow\Voodbuilder\SitePack\SitePackUnit;

/**
 * Model Integrations: which Eloquent models the editor can bind fields from.
 *
 * Stable unit key: `model_class`. The PHP class itself is code and must already
 * exist on the destination (Composer/git deploy); a missing class is reported.
 */
final class ModelIntegrationsModule extends SitePackModule
{
    public function key(): string
    {
        return 'model_integrations';
    }

    public function label(): string
    {
        return 'Integrazioni modello';
    }

    public function file(): string
    {
        return 'model-integrations.json';
    }

    /**
     * @return list<SitePackUnit>
     */
    public function listUnits(?string $search = null, int $limit = 50): array
    {
        return ModelIntegration::query()
            ->orderBy('name')
            ->limit(max(1, min(200, $limit)))
            ->get()
            ->map(fn (ModelIntegration $integration): SitePackUnit => new SitePackUnit(
                key: $this->prefixed($integration->model_class),
                label: $integration->name . ' — ' . $integration->model_class,
                module: $this->key(),
            ))
            ->all();
    }

    protected function rows(ExportScope $scope): array
    {
        $allowed = $scope->unitKeysFor($this->key());
        $rows = [];

        foreach (ModelIntegration::query()->orderBy('name')->get() as $integration) {
            if (! $this->allows($allowed, $integration->model_class)) {
                continue;
            }

            $rows[] = [
                'unit_key' => $integration->model_class,
                'name' => $integration->name,
                'model_class' => $integration->model_class,
                'model_alias' => $integration->model_alias,
                'fields' => $this->jsonArray($integration->fields),
            ];
        }

        return $rows;
    }

    protected function importRows(array $rows, PackageReader $reader, ImportOptions $options, ImportReport $report, ?array $allowedUnits): void
    {
        foreach ($rows as $row) {
            $modelClass = trim((string) ($row['model_class'] ?? ''));

            if ($modelClass === '') {
                $report->error('Integrazione modello senza model_class nel pacchetto: ignorata.');

                continue;
            }

            if (! $this->allows($allowedUnits, $modelClass)) {
                $report->skipped++;

                continue;
            }

            if (! class_exists($modelClass)) {
                $report->warning("Integrazione [{$modelClass}]: la classe non esiste su questa installazione, importazione saltata.");

                continue;
            }

            $attributes = [
                'name' => (string) ($row['name'] ?? class_basename($modelClass)),
                'model_class' => $modelClass,
                'model_alias' => $row['model_alias'] ?? null,
                'fields' => is_array($row['fields'] ?? null) ? $row['fields'] : [],
            ];

            /** @var ModelIntegration|null $existing */
            $existing = ModelIntegration::query()->where('model_class', $modelClass)->first();

            if ($existing !== null && $options->mode === ImportMode::Skip) {
                $report->skipped++;
                $report->info("Integrazione [{$modelClass}] già presente: non modificata.");

                continue;
            }

            if ($existing !== null && $options->mode === ImportMode::Duplicate) {
                $report->skipped++;
                $report->warning("Integrazione [{$modelClass}]: la duplicazione non è supportata, ignorata.");

                continue;
            }

            if ($existing !== null) {
                if (! $options->dryRun) {
                    $existing->fill($attributes)->save();
                }

                $report->updated++;

                continue;
            }

            if (! $options->dryRun) {
                ModelIntegration::query()->create($attributes);
            }

            $report->created++;
        }
    }
}
