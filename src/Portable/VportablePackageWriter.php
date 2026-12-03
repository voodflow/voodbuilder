<?php

declare(strict_types=1);

namespace Voodflow\Voodbuilder\Portable;

use Voodflow\Voodbuilder\SitePack\Contracts\PackageWriter;
use Voodflow\Vportable\Support\PackWriter;

/**
 * Bridges the site pack format onto a Vportable pack writer.
 *
 * The writer handed by Vportable is already scoped to `packages/voodbuilder/`,
 * so relative paths are passed through unchanged.
 */
final class VportablePackageWriter implements PackageWriter
{
    public function __construct(private readonly PackWriter $writer) {}

    public function putJson(string $path, array $data): void
    {
        $this->writer->putJson($path, $data);
    }

    public function putContents(string $path, string $contents): void
    {
        $this->writer->put($path, $contents);
    }

    public function putFile(string $path, string $absoluteSource): void
    {
        $this->writer->putFile($path, $absoluteSource);
    }

    public function hasFile(string $path): bool
    {
        $base = $this->writer->moduleKey() !== null
            ? $this->writer->root() . '/packages/' . $this->writer->moduleKey()
            : $this->writer->root();

        return is_file($base . '/' . $path);
    }
}
