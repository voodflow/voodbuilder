<?php

declare(strict_types=1);

namespace Voodflow\Voodbuilder\SitePack;

/**
 * Thin entry point shared by the Filament page and any host-app integration.
 *
 * Keeping the translation from "operator intent" to `ImportOptions` in one
 * place means the admin UI and the console command cannot drift apart.
 */
final class SitePackImporter
{
    public function __construct(private readonly SitePack $sitePack) {}

    /**
     * @param  list<string>|null  $unitKeys  flat "module:key" filter, null = every unit in the pack
     */
    public function import(
        string $absoluteZipPath,
        ImportMode $mode = ImportMode::Skip,
        bool $dryRun = false,
        ?string $actor = null,
        ?array $unitKeys = null,
        bool $importFiles = true,
    ): ImportReport {
        return $this->sitePack->importZip($absoluteZipPath, new ImportOptions(
            mode: $mode,
            dryRun: $dryRun,
            unitKeys: $unitKeys,
            importFiles: $importFiles,
            actor: $actor,
        ));
    }
}
