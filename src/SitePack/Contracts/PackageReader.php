<?php

declare(strict_types=1);

namespace Voodflow\Voodbuilder\SitePack\Contracts;

interface PackageReader
{
    public function has(string $path): bool;

    /**
     * @return array<string, mixed>
     */
    public function getJson(string $path): array;

    /**
     * Absolute path of a file inside the pack, or null when absent.
     */
    public function absolutePath(string $path): ?string;

    /**
     * Raw bytes of a file inside the pack, or null when absent.
     */
    public function contents(string $path): ?string;
}
