<?php

namespace App\Http\Controllers;

use App\Support\SiteSettings;
use Illuminate\Http\JsonResponse;

/**
 * Lets admins add the admin panel to a phone's home screen as an app ("GC Admin"),
 * which is required on iPhone before it can show notifications.
 */
class AdminAppController extends Controller
{
    public const SHORT_NAME = 'GC Admin';

    public function manifest(SiteSettings $settings): JsonResponse
    {
        $icon = fn (string $file, int $size, string $purpose = 'any'): array => [
            'src' => asset("images/app/{$file}"),
            'sizes' => "{$size}x{$size}",
            'type' => 'image/png',
            'purpose' => $purpose,
        ];

        return response()->json([
            'id' => '/admin',
            'name' => $settings->string('company_name').' Admin',
            'short_name' => self::SHORT_NAME,
            'description' => 'New requests, products and website content.',
            'start_url' => url('admin'),
            // The whole site, so signing in again (on /login) stays inside the app.
            'scope' => url('/').'/',
            'display' => 'standalone',
            'background_color' => '#ffffff',
            'theme_color' => '#ffffff',
            'icons' => [
                $icon('icon-192.png', 192),
                $icon('icon-512.png', 512),
                $icon('icon-maskable-512.png', 512, 'maskable'),
            ],
        ], options: JSON_UNESCAPED_SLASHES)->header('Content-Type', 'application/manifest+json');
    }
}
