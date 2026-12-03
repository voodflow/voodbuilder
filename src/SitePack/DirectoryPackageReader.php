<?php

declare(strict_types=1);

namespace Voodflow\Voodbuilder\SitePack;

use Voodflow\Voodbuilder\SitePack\Contracts\PackageReader;

final class DirectoryPackageReader implements PackageReader
{
    public function __construct(private readonly string $root) {}

    public function has(string $path): bool
    {
        return is_file($this->resolve($path));
    }

    public function getJson(string $path): array
    {
        $absolute = $this->resolve($path);

        if (! is_file($absolute)) {
            throw new \RuntimeException("Missing pack file [{$path}].");
        }

        /** @var array<string, mixed> $data */
        $data = json_decode((string) file_get_contents($absolute), true, 512, JSON_THROW_ON_ERROR);

        return $data;
    }

    public function absolutePath(string $path): ?string
    {
        $absolute = $this->resolve($path);

        return is_file($absolute) ? $absolute : null;
    }

    public function contents(string $path): ?string
    {
        $absolute = $this->absolutePath($path);

        return $absolute === null ? null : (string) file_get_contents($absolute);
    }

    private function resolve(string $path): string
    {
        $path = ltrim(str_replace(['\\', '..'], ['/', ''], $path), '/');

        return $this->root . DIRECTORY_SEPARATOR . $path;
    }
}
