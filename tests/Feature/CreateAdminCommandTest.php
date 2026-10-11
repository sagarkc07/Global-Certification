<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CreateAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_promotes_an_existing_user(): void
    {
        $user = User::factory()->create(['email' => 'owner@example.com']);

        $this->artisan('app:create-admin', ['--email' => 'owner@example.com'])
            ->assertSuccessful();

        $this->assertSame(UserRole::Admin, $user->refresh()->role);
    }

    public function test_it_creates_a_new_verified_admin_with_a_username_and_hashed_password(): void
    {
        $this->artisan('app:create-admin', ['--email' => 'Boss@Example.com', '--username' => 'Admin'])
            ->expectsQuestion('Full name', 'The Boss')
            ->expectsQuestion('Password', 'a-Strong-password-123!')
            ->expectsQuestion('Confirm password', 'a-Strong-password-123!')
            ->assertSuccessful();

        $user = User::query()->where('email', 'boss@example.com')->firstOrFail();

        $this->assertSame(UserRole::Admin, $user->role);
        $this->assertSame('admin', $user->username);
        $this->assertNotNull($user->email_verified_at);
        $this->assertNotSame('a-Strong-password-123!', $user->getRawOriginal('password'));
        $this->assertTrue(Hash::check('a-Strong-password-123!', $user->getRawOriginal('password')));
    }

    public function test_it_refuses_mismatched_passwords(): void
    {
        $this->artisan('app:create-admin', ['--email' => 'boss@example.com', '--username' => 'admin'])
            ->expectsQuestion('Full name', 'The Boss')
            ->expectsQuestion('Password', 'first-Password-1!')
            ->expectsQuestion('Confirm password', 'second-Password-1!')
            ->assertFailed();

        $this->assertSame(0, User::query()->count());
    }

    public function test_it_refuses_a_taken_username(): void
    {
        User::factory()->create(['username' => 'admin']);

        $this->artisan('app:create-admin', ['--email' => 'new@example.com', '--username' => 'admin'])
            ->expectsQuestion('Full name', 'New Admin')
            ->expectsQuestion('Password', 'a-Strong-password-123!')
            ->expectsQuestion('Confirm password', 'a-Strong-password-123!')
            ->assertFailed();

        $this->assertNull(User::query()->where('email', 'new@example.com')->first());
    }
}
