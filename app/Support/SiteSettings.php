<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Editable site content (hero text, contact details, statistics…).
 * Values saved in the `settings` table override the defaults in config/site.php.
 */
class SiteSettings
{
    private const CACHE_KEY = 'site-settings';

    /** @var array<string, mixed>|null */
    private ?array $overrides = null;

    public function get(string $key, mixed $default = null): mixed
    {
        $overrides = $this->overrides();

        // A saved empty string is deliberate (e.g. staff removed the mobile number), so it wins over the default.
        if (array_key_exists($key, $overrides) && $overrides[$key] !== null) {
            return $overrides[$key];
        }

        return config("site.defaults.{$key}", $default);
    }

    public function string(string $key): string
    {
        $value = $this->get($key, '');

        return is_scalar($value) ? (string) $value : '';
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function list(string $key): array
    {
        $value = $this->get($key, []);

        return is_array($value) ? array_values(array_filter($value, 'is_array')) : [];
    }

    /**
     * WhatsApp chat link for the number set under Contact details, or null when none is set.
     * Local Nepali mobiles (98XXXXXXXX) get the 977 country code WhatsApp needs.
     */
    public function whatsappUrl(?string $message = null): ?string
    {
        $digits = (string) preg_replace('/\D/', '', $this->string('whatsapp_number'));
        $digits = str_starts_with($digits, '00') ? substr($digits, 2) : $digits;

        if (preg_match('/^9[678]\d{8}$/', $digits) === 1) {
            $digits = '977'.$digits;
        }

        if (strlen($digits) < 8 || strlen($digits) > 15) {
            return null;
        }

        $text = $message ?? $this->string('whatsapp_message');

        return 'https://wa.me/'.$digits.($text !== '' ? '?text='.rawurlencode($text) : '');
    }

    public function notificationEmail(): string
    {
        $email = $this->string('notification_email');

        return $email !== '' ? $email : (string) config('site.notification_email');
    }

    public function flush(): void
    {
        $this->overrides = null;
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * @return array<string, mixed>
     */
    private function overrides(): array
    {
        if ($this->overrides !== null) {
            return $this->overrides;
        }

        try {
            $values = Cache::get(self::CACHE_KEY);

            if (! is_array($values)) {
                $values = [];

                // Only cache once the table exists, so a pre-migration request can't pin an empty result.
                if (Schema::hasTable('settings')) {
                    $values = Setting::query()->pluck('value', 'key')->all();
                    Cache::forever(self::CACHE_KEY, $values);
                }
            }
        } catch (Throwable $e) {
            report($e);
            $values = [];
        }

        return $this->overrides = $values;
    }
}
