<?php

declare(strict_types=1);

namespace Voodflow\Voodbuilder\SitePack\Contracts;

/**
 * Writes the VoodBuilder entity files of a site pack.
 *
 * Implementations are already scoped to the VoodBuilder module, so paths are
 * relative to it (`pages.json`, `files/<font>/<face>.woff2`, …). Two adapters
 * exist: a plain directory (standalone CLI) and one wrapping Vportable's
 * `PackWriter` (when the portable plugin is installed).
 */
interface PackageWriter
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function putJson(string $path, array $data): void;

    /**
     * Write raw bytes (binary assets such as webfont files).
     */
    public function putContents(string $path, string $contents): void;

    /**
     * Copy an existing local file into the pack.
     */
    public function putFile(string $path, string $absoluteSource): void;

    public function hasFile(string $path): bool;
}
