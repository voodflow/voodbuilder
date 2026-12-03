<?php

declare(strict_types=1);

namespace Voodflow\Voodbuilder\SitePack;

/**
 * Limits a site pack to some stable unit keys.
 *
 * Unit keys are flat strings whose prefix is the entity module
 * (`pages:home@it`, `menus:main@it`, …), so the same list can be handed to the
 * standalone CLI, the Filament page and Vportable without translation.
 */
final class ExportScope
{
    /**
     * @param  list<string>|null  $unitKeys  null = every entity of every module
     */
    public function __construct(public readonly ?array $unitKeys = null) {}

    public static function all(): self
    {
        return new self;
    }

    /**
     * @param  list<string>  $unitKeys
     */
    public static function forUnits(array $unitKeys): self
    {
        return new self(array_values(array_unique($unitKeys)));
    }

    public function isSelective(): bool
    {
        return $this->unitKeys !== null;
    }

    /**
     * Unit keys belonging to one entity module, prefix stripped.
     *
     * null means "all rows of the module", [] means "none".
     *
     * @return list<string>|null
     */
    public function unitKeysFor(string $module): ?array
    {
        if ($this->unitKeys === null) {
            return null;
        }

        return self::stripPrefix($this->unitKeys, $module);
    }

    /**
     * @param  list<string>  $unitKeys
     * @return list<string>
     */
    public static function stripPrefix(array $unitKeys, string $module): array
    {
        $prefix = $module . ':';
        $out = [];

        foreach ($unitKeys as $unit) {
            if (str_starts_with($unit, $prefix)) {
                $out[] = substr($unit, strlen($prefix));
            }
        }

        return $out;
    }
}
