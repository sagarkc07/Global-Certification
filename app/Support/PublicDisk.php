<?php

namespace App\Support;

/**
 * URLs for files on the `public` disk. Built from the current request host rather than
 * APP_URL, so images keep working on `php artisan serve` and behind a changed domain.
 */
class PublicDisk
{
    public static function url(?string $path): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }

        return asset('storage/'.ltrim($path, '/'));
    }
}
