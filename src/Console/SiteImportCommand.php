<?php

declare(strict_types=1);

namespace Voodflow\Voodbuilder\Console;

use Illuminate\Console\Command;
use Voodflow\Voodbuilder\SitePack\ImportMode;
use Voodflow\Voodbuilder\SitePack\ImportOptions;
use Voodflow\Voodbuilder\SitePack\SitePack;

/**
 * Import a VoodBuilder site pack without touching rows it does not carry.
 */
class SiteImportCommand extends Command
{
    protected $signature = 'voodbuilder:site-import
                            {path : Path to the pack .zip}
                            {--mode=skip : skip (never overwrite), update (overwrite matches) or duplicate (copy)}
                            {--units= : Comma-separated stable unit keys}
                            {--dry-run : Preview the report without writing}
                            {--no-files : Do not restore webfont binaries}';

    protected $description = 'Import VoodBuilder site content from a portable pack';

    public function handle(SitePack $sitePack): int
    {
        $mode = ImportMode::tryFrom((string) $this->option('mode'));

        if ($mode === null) {
            $this->error('Modalità non valida: usa skip, update o duplicate.');

            return self::FAILURE;
        }

        $option = $this->option('units');
        $units = is_string($option) && trim($option) !== ''
            ? array_values(array_filter(array_map('trim', explode(',', $option))))
            : null;

        $options = new ImportOptions(
            mode: $mode,
            dryRun: (bool) $this->option('dry-run'),
            unitKeys: $units,
            importFiles: ! (bool) $this->option('no-files'),
            actor: 'cli:' . (string) get_current_user(),
        );

        try {
            $report = $sitePack->importZip((string) $this->argument('path'), $options);
        } catch (\Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $data = $report->toArray();

        $this->table(
            ['Creati', 'Aggiornati', 'Saltati', 'Duplicati', 'Errori'],
            [[$data['created'], $data['updated'], $data['skipped'], $data['duplicated'], $data['failed']]],
        );

        foreach ($data['messages'] as $message) {
            $line = '[' . $message['level'] . '] ' . $message['message'];

            match ($message['level']) {
                'error' => $this->error($line),
                'warning' => $this->warn($line),
                default => $this->line($line),
            };
        }

        if ($options->dryRun) {
            $this->components->warn('Dry-run: nessun dato scritto.');
        }

        return $report->ok() ? self::SUCCESS : self::FAILURE;
    }
}
