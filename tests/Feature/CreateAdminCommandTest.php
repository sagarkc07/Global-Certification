<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

    public function test_it_creates_a_new_verified_admin(): void
    {
        $this->artisan('app:create-admin', ['--email' => 'Boss@Example.com'])
            ->expectsQuestion('Full name', 'The Boss')
            ->expectsQuestion('Password', 'a-Strong-password-123!')
            ->assertSuccessful();

        $user = User::query()->where('email', 'boss@example.com')->firstOrFail();

        $this->assertSame(UserRole::Admin, $user->role);
        $this->assertNotNull($user->email_verified_at);
    }
}
