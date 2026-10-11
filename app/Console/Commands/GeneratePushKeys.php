<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Minishlink\WebPush\VAPID;

/**
 * Creates the VAPID key pair that signs phone notifications. New keys switch off every phone
 * that was set up with the old ones (each has to tap "Turn on" again), so existing keys are kept
 * unless --force is given.
 */
#[Signature('push:keys
    {--write : Save the keys in the .env file instead of showing them}
    {--force : Replace keys that are already set}')]
#[Description('Create the keys used to send phone notifications to admins')]
class GeneratePushKeys extends Command
{
    private const KEYS = ['VAPID_PUBLIC_KEY', 'VAPID_PRIVATE_KEY'];

    public function handle(): int
    {
        if (filled(config('webpush.vapid.public_key')) && ! $this->option('force')) {
            $this->components->warn('Phone notification keys are already set. New keys switch off every phone that is set up, so use --force only if you mean it.');

            return self::FAILURE;
        }

        $keys = VAPID::createVapidKeys();
        $values = ['VAPID_PUBLIC_KEY' => $keys['publicKey'], 'VAPID_PRIVATE_KEY' => $keys['privateKey']];

        if (! $this->option('write')) {
            $this->components->info('Add these lines to the .env file (keep the private key secret):');

            foreach ($values as $name => $value) {
                $this->line("{$name}={$value}");
            }

            return self::SUCCESS;
        }

        $path = $this->laravel->environmentFilePath();
        $env = is_file($path) ? file_get_contents($path) : '';

        if ($env === false) {
            $this->components->error("Could not read {$path}.");

            return self::FAILURE;
        }

        foreach (self::KEYS as $name) {
            $line = "{$name}={$values[$name]}";
            $pattern = '/^'.$name.'=.*$/m';

            $env = preg_match($pattern, $env) === 1
                ? preg_replace_callback($pattern, fn (): string => $line, $env) ?? $env
                : rtrim($env, "\n").($env === '' ? '' : "\n").$line."\n";
        }

        file_put_contents($path, $env);

        if ($this->laravel->configurationIsCached()) {
            $this->call('config:cache');
        }

        $this->components->info('Phone notification keys saved in .env.');

        return self::SUCCESS;
    }
}
