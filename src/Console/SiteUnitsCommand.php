<?php

declare(strict_types=1);

namespace Voodflow\Voodbuilder\Console;

use Illuminate\Console\Command;
use Voodflow\Voodbuilder\SitePack\SitePack;

/**
 * List the stable unit keys a selective export can target.
 */
class SiteUnitsCommand extends Command
{
    protected $signature = 'voodbuilder:site-units
                            {--search= : Filter by title, slug or model}
                            {--limit=200 : Maximum units per module}';

    protected $description = 'List VoodBuilder site pack units for selective export/import';

    public function handle(SitePack $sitePack): int
    {
        $units = $sitePack->units(
            $this->option('search'),
            (int) $this->option('limit'),
        );

        if ($units === []) {
            $this->components->warn('Nessuna unità esportabile.');

            return self::SUCCESS;
        }

        $this->table(
            ['Chiave', 'Modulo', 'Etichetta'],
            array_map(fn ($unit): array => [$unit->key, $unit->module, $unit->label], $units),
        );

        return self::SUCCESS;
    }
}
