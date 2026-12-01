<?php

declare(strict_types=1);

namespace Voodflow\Voodbuilder\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Voodflow\Voodbuilder\Support\SafeLocalRedirect;
use Voodflow\Voodbuilder\Tests\TestCase;

/**
 * The post-login destination is user input, so it can never become another origin.
 */
final class SafeLocalRedirectTest extends TestCase
{
    #[Test]
    #[DataProvider('acceptedPaths')]
    public function it_accepts_same_site_paths(string $value, string $expected): void
    {
        $this->assertSame($expected, SafeLocalRedirect::path($value));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function acceptedPaths(): array
    {
        return [
            'root relative' => ['/accedi', '/accedi'],
            'nested' => ['/labspaces/inbox', '/labspaces/inbox'],
            'query string' => ['/prenota?lab=3', '/prenota?lab=3'],
            'fragment' => ['/pagina#sezione', '/pagina#sezione'],
            'root' => ['/', '/'],
        ];
    }

    #[Test]
    #[DataProvider('refusedValues')]
    public function it_refuses_anything_that_is_not_a_local_path(mixed $value): void
    {
        $this->assertNull(SafeLocalRedirect::path($value));
    }

    /**
     * @return array<string, array{mixed}>
     */
    public static function refusedValues(): array
    {
        return [
            'null' => [null],
            'array' => [['/accedi']],
            'empty' => [''],
            'blank' => ['   '],
            'absolute host' => ['https://evil.test/accedi'],
            'scheme only' => ['javascript:alert(1)'],
            'protocol relative' => ['//evil.test/accedi'],
            'no leading slash' => ['accedi'],
            'backslash' => ['/\\evil.test'],
            'control character' => ["/acc\x00edi"],
            'newline' => ["/accedi\nLocation: https://evil.test"],
            'back to login' => ['/login'],
            'trailing slash login' => ['/login/'],
            'login with query' => ['/login?redirect=/x'],
            'registration' => ['/register'],
            'logout' => ['/logout'],
        ];
    }
}
