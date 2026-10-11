<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Features;
use Tests\TestCase;

/**
 * Customers never need an account, so the website offers no public sign-up.
 */
class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_is_turned_off(): void
    {
        $this->assertFalse(Features::enabled(Features::registration()));
        $this->assertFalse(Route::has('register'));
        $this->assertFalse(Route::has('register.store'));
    }

    public function test_nobody_can_sign_up_through_the_old_register_address(): void
    {
        $this->get('/register')->assertNotFound();

        $this->post('/register', [
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertSame(0, User::query()->count());
        $this->assertGuest();
    }
}
