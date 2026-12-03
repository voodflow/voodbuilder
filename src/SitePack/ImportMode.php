<?php

declare(strict_types=1);

namespace Voodflow\Voodbuilder\SitePack;

enum ImportMode: string
{
    /**
     * Never touch a row that already exists on the destination.
     */
    case Skip = 'skip';

    /**
     * Overwrite the matched row with the pack version.
     */
    case Update = 'update';

    /**
     * Always create a new row next to the existing one.
     */
    case Duplicate = 'duplicate';
}
