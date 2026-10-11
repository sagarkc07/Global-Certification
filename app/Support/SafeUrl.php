<?php

namespace App\Support;

/**
 * Links typed into the admin panel are rendered on public pages, so only site-relative
 * paths ("/products") and http(s) URLs are allowed. Anything else (javascript:, data:,
 * protocol-relative "//evil.com") is dropped.
 */
final class SafeUrl
{
    public const PATTERN = '/^(\/(?![\/\\\\])|https?:\/\/)/i';

    public static function sanitize(?string $url): ?string
    {
        $url = trim((string) $url);

        return $url !== '' && preg_match(self::PATTERN, $url) === 1 ? $url : null;
    }
}
