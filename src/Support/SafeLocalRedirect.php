<?php

declare(strict_types=1);

namespace Voodflow\Voodbuilder\Support;

/**
 * A same-site path taken from user input, or nothing at all.
 *
 * The login and registration blocks let an author choose where the visitor lands
 * after authenticating, and the chosen value travels as a form field, so it is
 * user input like any other. Only a local path is ever accepted: never a host,
 * never a scheme, never a value a browser would resolve to another origin.
 *
 * `SafeLocalRedirect::path()` returns the value unchanged when it is safe, so a
 * caller can pass it straight to `redirect()->to()`; `null` means "no preference"
 * and the caller falls back to its own default.
 */
final class SafeLocalRedirect
{
    /**
     * Destinations that would bounce the visitor back into the auth flow, or
     * that only accept POST: logging in and ending up on the login page is
     * never what the author meant.
     */
    private const REJECTED_PATHS = ['/login', '/register', '/logout'];

    public static function path(mixed $candidate): ?string
    {
        if (! is_string($candidate)) {
            return null;
        }

        $candidate = trim($candidate);

        // `//host/path` is protocol-relative: a browser reads it as another origin.
        if ($candidate === '' || str_starts_with($candidate, '//')) {
            return null;
        }

        // Backslashes and control characters are stripped or rewritten inconsistently
        // by browsers before the path is resolved, so a value containing them cannot
        // be validated on the server and is refused outright.
        if (preg_match('/[\x00-\x1F\x7F\\\\]/', $candidate) === 1) {
            return null;
        }

        if (! str_starts_with($candidate, '/')) {
            return null;
        }

        $parts = parse_url($candidate);

        if ($parts === false || isset($parts['scheme']) || isset($parts['host'])) {
            return null;
        }

        if (in_array(rtrim((string) ($parts['path'] ?? '/'), '/'), self::REJECTED_PATHS, true)) {
            return null;
        }

        return $candidate;
    }
}
