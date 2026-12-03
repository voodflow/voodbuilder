<?php

declare(strict_types=1);

namespace Voodflow\Voodbuilder\SitePack;

use BackedEnum;
use Stringable;
use Voodflow\Voodbuilder\SitePack\Contracts\PackageReader;
use Voodflow\Voodbuilder\SitePack\Contracts\PackageWriter;

/**
 * One group of VoodBuilder entities inside a site pack (`pages`, `menus`, …).
 *
 * A module writes a single JSON file: `{module, version, rows}`. Each row
 * carries a `unit_key` that is stable across installations (never an
 * autoincrement id), so selective export/import and upsert keep working after
 * a database is rebuilt.
 */
abstract class SitePackModule
{
    abstract public function key(): string;

    abstract public function label(): string;

    /**
     * JSON file name inside the VoodBuilder package.
     */
    abstract public function file(): string;

    /**
     * @return list<string>
     */
    public function dependencies(): array
    {
        return [];
    }

    /**
     * @param  list<string>|null  $allowedUnits  unit keys without the module prefix
     * @return list<array<string, mixed>>
     */
    abstract protected function rows(ExportScope $scope): array;

    /**
     * @param  list<array<string, mixed>>  $rows
     * @param  list<string>|null  $allowedUnits
     */
    abstract protected function importRows(array $rows, PackageReader $reader, ImportOptions $options, ImportReport $report, ?array $allowedUnits): void;

    /**
     * Copy binary assets declared by the exported rows (webfonts).
     *
     * @param  list<array<string, mixed>>  $rows
     */
    protected function exportFiles(PackageWriter $writer, array $rows, ExportScope $scope): void
    {
        //
    }

    /**
     * @return list<SitePackUnit>
     */
    public function listUnits(?string $search = null, int $limit = 50): array
    {
        return [];
    }

    /**
     * Readable name of a row inside the pack.
     *
     * The import picker has to label the rows found in the archive, where no
     * model is available: every exported row carries its own descriptive field
     * (`title`, `name`, `family`, `label`), which is enough for the checkbox
     * list. The unit key is always appended by the caller, so two rows with
     * the same name stay distinguishable.
     *
     * @param  array<string, mixed>  $row
     */
    public function rowLabel(array $row): string
    {
        foreach (['title', 'name', 'family', 'label'] as $key) {
            $value = $row[$key] ?? null;

            if (is_string($value) && trim($value) !== '') {
                return trim($value);
            }
        }

        return (string) ($row['unit_key'] ?? '');
    }

    public function export(PackageWriter $writer, ExportScope $scope): int
    {
        $rows = array_values($this->rows($scope));

        $writer->putJson($this->file(), [
            'module' => $this->key(),
            'version' => 1,
            'rows' => $rows,
        ]);

        $this->exportFiles($writer, $rows, $scope);

        return count($rows);
    }

    public function import(PackageReader $reader, ImportOptions $options, ImportReport $report): void
    {
        if (! $reader->has($this->file())) {
            $report->warning("Modulo {$this->key()}: file {$this->file()} assente nel pacchetto.");

            return;
        }

        $payload = $reader->getJson($this->file());
        $rows = $payload['rows'] ?? [];

        if (! is_array($rows)) {
            $report->error("Modulo {$this->key()}: payload non valido.");

            return;
        }

        /** @var list<array<string, mixed>> $rows */
        $this->importRows($rows, $reader, $options, $report, $options->unitKeysFor($this->key()));
    }

    protected function prefixed(string $unitKey): string
    {
        return $this->key() . ':' . $unitKey;
    }

    protected function allows(?array $allowedUnits, string $unitKey): bool
    {
        return $allowedUnits === null || in_array($unitKey, $allowedUnits, true);
    }

    /**
     * Cast an enum-backed attribute to its scalar value.
     */
    protected function scalar(mixed $value): mixed
    {
        if ($value instanceof BackedEnum) {
            return $value->value;
        }

        if ($value instanceof Stringable) {
            return (string) $value;
        }

        return $value;
    }

    /**
     * @return array<string, mixed>
     */
    protected function jsonArray(mixed $value): array
    {
        return is_array($value) ? $value : [];
    }
}
