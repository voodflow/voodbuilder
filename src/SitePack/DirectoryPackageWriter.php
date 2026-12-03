<?php

declare(strict_types=1);

namespace Voodflow\Voodbuilder\SitePack;

use Illuminate\Support\Facades\File;
use Voodflow\Voodbuilder\SitePack\Contracts\PackageWriter;

final class DirectoryPackageWriter implements PackageWriter
{
    public function __construct(private readonly string $root)
    {
        File::ensureDirectoryExists($this->root);
    }

    public function putJson(string $path, array $data): void
    {
        $this->put($path, json_encode(
            $data,
            JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE,
        ) . "\n");
    }

    public function putContents(string $path, string $contents): void
    {
        $this->put($path, $contents);
    }

    public function putFile(string $path, string $absoluteSource): void
    {
        if (! is_file($absoluteSource)) {
            throw new \RuntimeException("Source file missing: {$absoluteSource}");
        }

        $target = $this->resolve($path);
        File::ensureDirectoryExists(dirname($target));
        File::copy($absoluteSource, $target);
    }

    public function hasFile(string $path): bool
    {
        return is_file($this->resolve($path));
    }

    private function put(string $path, string $contents): void
    {
        $target = $this->resolve($path);
        File::ensureDirectoryExists(dirname($target));
        File::put($target, $contents);
    }

    private function resolve(string $path): string
    {
        $path = ltrim(str_replace(['\\', '..'], ['/', ''], $path), '/');

        return $this->root . DIRECTORY_SEPARATOR . $path;
    }
}
