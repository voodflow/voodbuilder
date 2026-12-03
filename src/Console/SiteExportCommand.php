<?php

declare(strict_types=1);

namespace Voodflow\Voodbuilder\Console;

use Illuminate\Console\Command;
use Voodflow\Voodbuilder\SitePack\ExportScope;
use Voodflow\Voodbuilder\SitePack\SitePack;

/**
 * Export the VoodBuilder site (pages, layouts, menus, fonts, API sources…).
 */
class SiteExportCommand extends Command
{
    protected $signature = 'voodbuilder:site-export
                            {--output= : Destination .zip (default: storage/app/voodbuilder/site-packs)}
                            {--units= : Comma-separated stable unit keys (pages:home@it,menus:main@it)}
                            {--label= : Optional pack label}';

    protected $description = 'Export the VoodBuilder site content as a portable pack';

    public function handle(SitePack $sitePack): int
    {
        $units = $this->unitKeys();

        $scope = $units === null
            ? ExportScope::all()
            : ExportScope::forUnits($units);

        $output = (string) ($this->option('output') ?: $sitePack->defaultZipPath($this->option('label')));

        try {
            $result = $sitePack->exportZip($output, $scope, $this->option('label'));
        } catch (\Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->components->info('Pacchetto creato: ' . $result['path']);

        $rows = [];

        foreach ($result['counts'] as $module => $count) {
            $rows[] = [$module, $count];
        }

        $this->table(['Modulo', 'Righe'], $rows);
        $this->line('Scope: ' . ($units === null ? 'tutto il sito' : count($units) . ' unità selezionate'));

        return self::SUCCESS;
    }

    /**
     * @return list<string>|null
     */
    private function unitKeys(): ?array
    {
        $option = $this->option('units');

        if (! is_string($option) || trim($option) === '') {
            return null;
        }

        return array_values(array_filter(array_map('trim', explode(',', $option))));
    }
}
