<?php

namespace App\Support;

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
