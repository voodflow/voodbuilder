<?php

declare(strict_types=1);

namespace Voodflow\Voodbuilder\SitePack;

use Illuminate\Support\Facades\File;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * Deterministic sha256 map of a pack directory.
 *
 * Same file name and shape as Vportable's `checksums.json`, so a standalone
 * pack is byte-compatible with the portable plugin.
 */
final class PackChecksums
{
    /**
     * @return array<string, string>
     */
    public static function tree(string $root): array
    {
        $map = [];
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($root, RecursiveDirectoryIterator::SKIP_DOTS),
        );

        /** @var SplFileInfo $file */
        foreach ($iterator as $file) {
            if (! $file->isFile()) {
                continue;
            }

            $absolute = $file->getPathname();
            $relative = ltrim(str_replace('\\', '/', substr($absolute, strlen(rtrim($root, DIRECTORY_SEPARATOR)))), '/');

            if ($relative === 'checksums.json') {
                continue;
            }

            $map[$relative] = hash_file('sha256', $absolute) ?: '';
        }

        ksort($map);

        return $map;
    }

    public static function write(string $root): void
    {
        $map = self::tree($root);
        File::put(
            $root . DIRECTORY_SEPARATOR . 'checksums.json',
            json_encode($map, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n",
        );
    }

    /**
     * @param  array<string, string>  $expected
     * @return list<string> relative paths that differ or are missing
     */
    public static function verify(string $root, array $expected): array
    {
        $actual = self::tree($root);
        $failed = [];

        foreach ($expected as $path => $hash) {
            if (($actual[$path] ?? null) !== $hash) {
                $failed[] = $path;
            }
        }

        return array_values(array_unique($failed));
    }
}
