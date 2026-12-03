<?php

declare(strict_types=1);

namespace Voodflow\Voodbuilder\SitePack;

/**
 * One selectable row in the export picker.
 */
final class SitePackUnit
{
    /**
     * @param  array<string, mixed>  $meta
     */
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly string $module,
        public readonly array $meta = [],
    ) {}
}
