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
use Voodflow\Voodbuilder\Support\SubThemeResolver;
use Voodflow\Voodbuilder\Support\ThemePresetManager;

/**
 * Global site settings (title, brand, toggles, typography…).
 *
 * Single row, stable unit key `site`. Import **merges** instead of replacing:
 * a local key unknown to the pack is preserved, and in Skip mode only missing
 * keys are added — except theme assignment keys, which treat null / empty /
 * default `site` as unset so a pack can actually activate its preset.
 */
final class SettingsModule extends SitePackModule
{
    /**
     * Keys that carry the active theme. Skip mode must not treat a seeded
     * null/`site`/[] as "already configured".
     *
     * @var list<string>
     */
    private const THEME_ASSIGNMENT_KEYS = [
        'sub_theme',
        'content_channel_sub_themes',
        'sub_theme_colors',
        'theme_presets',
        'active_theme_preset_id',
    ];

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

                VoodbuilderSettings::clearCache();
                $this->applyActivePreset($merged, $report);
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
            if ($this->isThemeAssignmentKey((string) $key) && $this->themeValueIsUnset($current[$key] ?? null, (string) $key)) {
                $current[$key] = $value;

                continue;
            }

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

    private function isThemeAssignmentKey(string $key): bool
    {
        return in_array($key, self::THEME_ASSIGNMENT_KEYS, true);
    }

    private function themeValueIsUnset(mixed $value, string $key): bool
    {
        if ($value === null || $value === '') {
            return true;
        }

        if (is_array($value) && $value === []) {
            return true;
        }

        if ($key === 'sub_theme' && is_string($value) && $value === SubThemeResolver::SITE) {
            return true;
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $merged
     */
    private function applyActivePreset(array $merged, ImportReport $report): void
    {
        $presetId = $merged['active_theme_preset_id'] ?? null;

        if (! is_string($presetId) || $presetId === '') {
            return;
        }

        $preset = ThemePresetManager::find($presetId);

        if ($preset === null) {
            $report->warning("Preset tema [{$presetId}] non trovato dopo l'import settings: assegnazione saltata.");

            return;
        }

        ThemePresetManager::apply($preset);
        $report->info("Preset tema [{$preset->label}] applicato.");
    }
}
