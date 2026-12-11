<?php

namespace App\Support;

final class InvitationSlug
{
    public const ROUTE_PATTERN = '(?!(?:admin|api|booking|invoice|demo\.php|studio-asset\.php|login|logout|register|dashboard|settings|storage|build|assets|templates|preview|robots\.txt|sitemap\.xml|favicon\.ico|\.well-known)(?:/|$))[a-z0-9](?:[a-z0-9_-]{0,58}[a-z0-9])';

    public static function isValid(string $slug): bool
    {
        return preg_match('~^'.self::ROUTE_PATTERN.'$~D', $slug) === 1;
    }
}
