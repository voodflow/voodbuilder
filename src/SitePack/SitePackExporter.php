<?php

declare(strict_types=1);

namespace Voodflow\Voodbuilder\SitePack;

/**
 * Thin entry point shared by the Filament page and any host-app integration.
 *
 * It turns the operator's selection into an {@see ExportScope} and writes the
 * archive in the configured directory, so the admin UI and the console command
 * cannot drift apart.
 */
final class SitePackExporter
{
    public function __construct(private readonly SitePack $sitePack) {}

    /**
     * @param  list<string>|null  $unitKeys  flat "module:key" filter, null = the whole site
     * @return array{path: string, manifest: array<string, mixed>, counts: array<string, int>}
     */
    public function export(
        ?array $unitKeys = null,
        ?string $label = null,
        ?string $zipPath = null,
    ): array {
        $scope = $unitKeys === null || $unitKeys === []
            ? ExportScope::all()
            : ExportScope::forUnits($unitKeys);

        return $this->sitePack->exportZip(
            $zipPath ?? $this->sitePack->defaultZipPath($label ?? (string) config('app.name')),
            $scope,
            $label,
        );
    }
}
