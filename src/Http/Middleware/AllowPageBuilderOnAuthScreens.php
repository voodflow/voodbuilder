<?php

declare(strict_types=1);

namespace Voodflow\Voodbuilder\Http\Middleware;

use Closure;
use Illuminate\Auth\Middleware\RedirectIfAuthenticated;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Voodflow\Voodbuilder\Support\PageBuilderAccess;

/**
 * Keeps the GET auth screens reachable for the people who author them.
 *
 * `/login` and `/register` used to sit behind `guest` alone, which is right for a
 * visitor but locks out the only person who needs to see the screen signed in: the
 * page builder opening it with `?edit`. The redirect looked like a broken page —
 * "I am logged in, so /login sends me home" — and the editor could never load.
 *
 * A signed-in visitor without builder access gets the `guest` behaviour untouched,
 * by delegating to it: same guard handling, same destination, no second policy.
 */
class AllowPageBuilderOnAuthScreens
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() === null) {
            return $next($request);
        }

        if (PageBuilderAccess::userCanUsePageBuilder()) {
            return $next($request);
        }

        return app(RedirectIfAuthenticated::class)->handle($request, $next);
    }
}
