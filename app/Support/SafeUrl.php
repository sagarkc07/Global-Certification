<?php

namespace App\Support;

final class SafeUrl
{
    public const PATTERN = '/^(\/(?![\/\\\\])|https?:\/\/)/i';

    public static function sanitize(?string $url): ?string
    {
        $url = trim((string) $url);

        return $url !== '' && preg_match(self::PATTERN, $url) === 1 ? $url : null;
    }
}
