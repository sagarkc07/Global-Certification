<?php

namespace Database\Factories;

use App\Models\PushSubscription;
use App\Models\User;
use Base64Url\Base64Url;
use Illuminate\Database\Eloquent\Factories\Factory;
use RuntimeException;

/**
 * @extends Factory<PushSubscription>
 */
class PushSubscriptionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->admin(),
            ...self::browserSubscription('https://web.push.apple.com/'.$this->faker->unique()->sha256()),
            'device' => 'iPhone',
        ];
    }

    /**
     * Real keys, as a browser makes them, so payloads can be encrypted in tests.
     *
     * @return array{endpoint: string, public_key: string, auth_token: string, content_encoding: string}
     */
    public static function browserSubscription(string $endpoint): array
    {
        $key = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
        $details = $key === false ? false : openssl_pkey_get_details($key);

        if ($details === false) {
            throw new RuntimeException('Could not create a test key.');
        }

        $point = "\x04".str_pad($details['ec']['x'], 32, "\0", STR_PAD_LEFT).str_pad($details['ec']['y'], 32, "\0", STR_PAD_LEFT);

        return [
            'endpoint' => $endpoint,
            'public_key' => Base64Url::encode($point),
            'auth_token' => Base64Url::encode(random_bytes(16)),
            'content_encoding' => 'aes128gcm',
        ];
    }
}
