<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Minishlink\WebPush\VAPID;
use Tests\TestCase;

class PushKeysCommandTest extends TestCase
{
    private string $envDirectory;

    protected function setUp(): void
    {
        parent::setUp();

        config(['webpush.vapid.public_key' => null, 'webpush.vapid.private_key' => null]);

        $this->envDirectory = sys_get_temp_dir().'/gc-push-keys-'.bin2hex(random_bytes(4));
        File::ensureDirectoryExists($this->envDirectory);
        $this->app->useEnvironmentPath($this->envDirectory);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->envDirectory);

        parent::tearDown();
    }

    public function test_it_shows_a_new_key_pair(): void
    {
        $this->artisan('push:keys')
            ->expectsOutputToContain('VAPID_PUBLIC_KEY=')
            ->expectsOutputToContain('VAPID_PRIVATE_KEY=')
            ->assertSuccessful();

        $this->assertFileDoesNotExist($this->envDirectory.'/.env');
    }

    public function test_it_saves_the_keys_in_the_env_file(): void
    {
        file_put_contents($this->envDirectory.'/.env', "APP_NAME=\"Global Certification\"\nVAPID_PUBLIC_KEY=\nVAPID_PRIVATE_KEY=\nMAIL_MAILER=log\n");

        $this->artisan('push:keys', ['--write' => true])->assertSuccessful();

        $env = (string) file_get_contents($this->envDirectory.'/.env');
        $this->assertStringContainsString('APP_NAME="Global Certification"', $env);
        $this->assertStringContainsString('MAIL_MAILER=log', $env);
        $this->assertSame(1, substr_count($env, 'VAPID_PUBLIC_KEY='));
        $this->assertMatchesRegularExpression('/^VAPID_PUBLIC_KEY=[A-Za-z0-9_-]{80,}$/m', $env);
        $this->assertMatchesRegularExpression('/^VAPID_PRIVATE_KEY=[A-Za-z0-9_-]{40,}$/m', $env);

        preg_match('/^VAPID_PUBLIC_KEY=(.+)$/m', $env, $public);
        preg_match('/^VAPID_PRIVATE_KEY=(.+)$/m', $env, $private);
        $keys = VAPID::validate(['subject' => 'mailto:office@gcnpl.com', 'publicKey' => $public[1], 'privateKey' => $private[1]]);
        $this->assertSame(65, strlen($keys['publicKey']), 'A valid P-256 public key.');
    }

    public function test_it_adds_the_keys_when_the_env_file_has_none(): void
    {
        file_put_contents($this->envDirectory.'/.env', 'APP_ENV=production');

        $this->artisan('push:keys', ['--write' => true])->assertSuccessful();

        $env = (string) file_get_contents($this->envDirectory.'/.env');
        $this->assertStringStartsWith("APP_ENV=production\nVAPID_PUBLIC_KEY=", $env);
        $this->assertStringContainsString("\nVAPID_PRIVATE_KEY=", $env);
    }

    public function test_existing_keys_are_kept_unless_forced(): void
    {
        config(['webpush.vapid.public_key' => 'existing-key']);
        file_put_contents($this->envDirectory.'/.env', "VAPID_PUBLIC_KEY=existing-key\n");

        $this->artisan('push:keys', ['--write' => true])->assertFailed();
        $this->assertSame("VAPID_PUBLIC_KEY=existing-key\n", file_get_contents($this->envDirectory.'/.env'));

        $this->artisan('push:keys', ['--write' => true, '--force' => true])->assertSuccessful();
        $this->assertStringNotContainsString('existing-key', (string) file_get_contents($this->envDirectory.'/.env'));
    }
}
