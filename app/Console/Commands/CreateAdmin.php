<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

#[Signature('app:create-admin {--email= : Email of an existing user to promote, or of the new admin}')]
#[Description('Create a new admin user, or promote an existing user to admin')]
class CreateAdmin extends Command
{
    public function handle(): int
    {
        $email = $this->option('email') ?: text(
            label: 'Admin email',
            required: true,
            validate: ['email' => 'email:rfc|max:255'],
        );

        $existing = User::query()->where('email', strtolower($email))->first();

        if ($existing !== null) {
            $existing->forceFill(['role' => UserRole::Admin])->save();
            $this->components->info("{$existing->email} is now an admin.");

            return self::SUCCESS;
        }

        $name = text(label: 'Full name', required: true, validate: ['name' => 'max:255']);
        $plainPassword = password(label: 'Password', required: true);

        $validator = Validator::make(
            ['email' => $email, 'password' => $plainPassword],
            ['email' => ['email:rfc', 'max:255'], 'password' => [Password::defaults()]],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->components->error($error);
            }

            return self::FAILURE;
        }

        $user = new User([
            'name' => $name,
            'email' => strtolower($email),
            'password' => $plainPassword,
        ]);
        $user->forceFill([
            'role' => UserRole::Admin,
            'email_verified_at' => now(),
        ])->save();

        $this->components->info("Admin {$user->email} created.");

        return self::SUCCESS;
    }
}
