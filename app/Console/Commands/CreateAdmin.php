<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

/**
 * The password is typed into a hidden prompt and saved only as a bcrypt hash,
 * so it never appears in code, shell history or the database.
 */
#[Signature('app:create-admin
    {--email= : Email of an existing user to promote, or of the new admin}
    {--username= : Sign-in username for the new admin, e.g. "admin"}')]
#[Description('Create a new admin user, or promote an existing user to admin')]
class CreateAdmin extends Command
{
    public function handle(): int
    {
        $email = strtolower((string) ($this->option('email') ?: text(
            label: 'Admin email',
            required: true,
            validate: ['email' => 'email:rfc|max:255'],
            hint: 'Used for password reset emails.',
        )));

        $existing = User::query()->where('email', $email)->first();

        if ($existing !== null) {
            $existing->forceFill(['role' => UserRole::Admin])->save();
            $this->components->info("{$existing->email} is now an admin.");

            return self::SUCCESS;
        }

        $username = (string) ($this->option('username') ?: text(
            label: 'Username',
            required: true,
            hint: 'Letters, numbers, dots, dashes and underscores.',
        ));
        $name = text(label: 'Full name', required: true, validate: ['name' => 'max:255']);
        $plainPassword = password(label: 'Password', required: true);

        if (password(label: 'Confirm password', required: true) !== $plainPassword) {
            $this->components->error('The passwords do not match.');

            return self::FAILURE;
        }

        $validator = Validator::make(
            ['email' => $email, 'username' => strtolower($username), 'password' => $plainPassword],
            [
                'email' => ['email:rfc', 'max:255'],
                'username' => ['required', 'max:50', 'regex:'.User::USERNAME_PATTERN, Rule::unique('users', 'username')],
                'password' => [Password::min(8)->letters()->numbers()],
            ],
            ['username.regex' => 'The username may only contain letters, numbers, dots, dashes and underscores.'],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->components->error($error);
            }

            return self::FAILURE;
        }

        if (Validator::make(['password' => $plainPassword], ['password' => [Password::defaults()]])->fails()
            && ! confirm('This password is weaker than the recommended policy. Use it anyway?', default: false)) {
            return self::FAILURE;
        }

        $user = new User([
            'name' => $name,
            'username' => $username,
            'email' => $email,
            'password' => $plainPassword,
        ]);
        $user->forceFill([
            'role' => UserRole::Admin,
            'email_verified_at' => now(),
        ])->save();

        $this->components->info("Admin \"{$user->username}\" created. Sign in at ".route('login'));

        return self::SUCCESS;
    }
}
