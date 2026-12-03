<?php

declare(strict_types=1);

namespace Voodflow\Voodbuilder\SitePack\Modules;

use Voodflow\Voodbuilder\Models\VoodbuilderSettings;
use Voodflow\Voodbuilder\SitePack\Contracts\PackageReader;
use Voodflow\Voodbuilder\SitePack\ExportScope;
use Voodflow\Voodbuilder\SitePack\ImportMode;
use Voodflow\Voodbuilder\SitePack\ImportOptions;
use Voodflow\Voodbuilder\SitePack\ImportReport;
use Voodflow\Voodbuilder\SitePack\SitePackModule;
use Voodflow\Voodbuilder\SitePack\SitePackUnit;

/**
 * Global site settings (title, brand, toggles, typography…).
 *
 * Single row, stable unit key `site`. Import **merges** instead of replacing:
 * a local key unknown to the pack is preserved, and in Skip mode only missing
 * keys are added.
 */
final class SettingsModule extends SitePackModule
{
    public function key(): string
    {
        return 'settings';
    }

    public function label(): string
    {
        return 'Impostazioni sito';
    }

    public function file(): string
    {
        return 'settings.json';
    }

    /**
     * @return list<SitePackUnit>
     */
    public function listUnits(?string $search = null, int $limit = 50): array
    {
        return [new SitePackUnit($this->prefixed('site'), 'Impostazioni globali del sito', $this->key())];
    }

    protected function rows(ExportScope $scope): array
    {
        if (! $this->allows($scope->unitKeysFor($this->key()), 'site')) {
            return [];
        }

        return [[
            'unit_key' => 'site',
            'data' => $this->data(),
        ]];
    }

    protected function importRows(array $rows, PackageReader $reader, ImportOptions $options, ImportReport $report, ?array $allowedUnits): void
    {
        foreach ($rows as $row) {
            if (! $this->allows($allowedUnits, 'site')) {
                $report->skipped++;

                continue;
            }

            $incoming = $row['data'] ?? null;

            if (! is_array($incoming) || $incoming === []) {
                continue;
            }

            $current = $this->data();

            $merged = $options->mode === ImportMode::Skip
                ? $this->addMissing($current, $incoming)
                : $this->overlay($current, $incoming);

            $changed = $merged !== $current;
            $attributes = ['data' => $merged];

            /** @var VoodbuilderSettings|null $record */
            $record = VoodbuilderSettings::query()->first();

            if (! $options->dryRun) {
                if ($record === null) {
                    VoodbuilderSettings::query()->create($attributes);
                } else {
                    $record->fill($attributes)->save();
                }
            }

            $changed ? $report->updated++ : $report->skipped++;
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function data(): array
    {
        /** @var VoodbuilderSettings|null $record */
        $record = VoodbuilderSettings::query()->first();
        $data = $record?->data;

        return is_array($data) ? $data : [];
    }

    /**
     * @param  array<string, mixed>  $current
     * @param  array<string, mixed>  $incoming
     * @return array<string, mixed>
     */
    private function addMissing(array $current, array $incoming): array
    {
        foreach ($incoming as $key => $value) {
            if (! array_key_exists($key, $current)) {
                $current[$key] = $value;

                continue;
            }

            if (is_array($value) && is_array($current[$key])) {
                $current[$key] = $this->addMissing($current[$key], $value);
            }
        }

        return $current;
    }

    /**
     * @param  array<string, mixed>  $current
     * @param  array<string, mixed>  $incoming
     * @return array<string, mixed>
     */
    private function overlay(array $current, array $incoming): array
    {
        foreach ($incoming as $key => $value) {
            if (is_array($value) && is_array($current[$key] ?? null)) {
                $current[$key] = $this->overlay($current[$key], $value);

                continue;
            }

            $current[$key] = $value;
        }

        return $current;
    }
}
