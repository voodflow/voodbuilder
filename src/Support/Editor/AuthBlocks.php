<?php

declare(strict_types=1);

namespace Voodflow\Voodbuilder\Support\Editor;

use Voodflow\Voodbuilder\Contracts\EditorServerBlock;

/**
 * Authentication blocks, registered together under one editor category.
 *
 * The list is what the service provider iterates over, so adding a variant never
 * means touching two files.
 */
final class AuthBlocks
{
    public static function isAuthBlockId(string $blockId): bool
    {
        return str_starts_with($blockId, 'auth_');
    }

    /**
     * @return list<class-string<EditorServerBlock>>
     */
    public static function blockClasses(): array
    {
        return [
            LoginBlock::class,
            RegisterBlock::class,
            AccountStatusBlock::class,
        ];
    }
}
