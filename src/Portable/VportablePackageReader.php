<?php

declare(strict_types=1);

namespace Voodflow\Voodbuilder\Portable;

use Voodflow\Voodbuilder\SitePack\Contracts\PackageReader;
use Voodflow\Vportable\Support\PackReader;

final class VportablePackageReader implements PackageReader
{
    public function __construct(private readonly PackReader $reader) {}

    public function has(string $path): bool
    {
        return $this->reader->has($path);
    }

    public function getJson(string $path): array
    {
        return $this->reader->getJson($path);
    }

    public function absolutePath(string $path): ?string
    {
        $absolute = $this->reader->absolutePath($path);

        return is_file($absolute) ? $absolute : null;
    }

    public function contents(string $path): ?string
    {
        $absolute = $this->absolutePath($path);

        return $absolute === null ? null : (string) file_get_contents($absolute);
    }
}
