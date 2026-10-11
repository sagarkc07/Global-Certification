<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_staff_sign_in_page_lives_under_admin_and_is_hidden_from_search_engines(): void
    {
        $this->assertSame(url('/admin/login'), route('login'));

        $this->get('/admin/login')
            ->assertOk()
            ->assertSee('Admin sign in')
            ->assertSee('<meta name="robots" content="noindex, nofollow" />', false)
            ->assertDontSee('Sign up');
    }

    public function test_old_login_address_is_gone(): void
    {
        $this->get('/login')->assertNotFound();
    }

    public function test_guests_opening_admin_are_sent_to_the_admin_sign_in_page(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_admins_sign_in_and_land_in_the_admin_panel(): void
    {
        $admin = User::factory()->admin()->create();

        $this->post('/admin/login', ['username' => $admin->email, 'password' => 'password'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticatedAs($admin);
        $this->get(route('dashboard'))->assertRedirect(route('filament.admin.pages.dashboard'));
    }

    public function test_admins_can_sign_in_with_their_username_in_any_letter_case(): void
    {
        $admin = User::factory()->admin()->create(['username' => 'admin']);

        $this->post('/admin/login', ['username' => 'Admin', 'password' => 'password'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_wrong_password_shows_a_generic_error_and_is_not_echoed_back(): void
    {
        User::factory()->admin()->create(['username' => 'admin']);

        $this->from('/admin/login')
            ->post('/admin/login', ['username' => 'admin', 'password' => 'not-the-password'])
            ->assertRedirect('/admin/login')
            ->assertSessionHasErrors(['username' => __('auth.failed')]);

        $this->assertGuest();
        $this->get('/admin/login')->assertDontSee('not-the-password');
    }

    public function test_unknown_or_empty_usernames_do_not_sign_in(): void
    {
        User::factory()->admin()->create(['username' => 'admin']);

        $this->post('/admin/login', ['username' => 'nobody', 'password' => 'password'])->assertSessionHasErrors('username');
        $this->post('/admin/login', ['username' => '', 'password' => 'password'])->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_passwords_are_stored_only_as_a_hash(): void
    {
        $admin = User::factory()->admin()->create(['password' => 'Secret-pass-123']);
        $stored = (string) $admin->getRawOriginal('password');

        $this->assertNotSame('Secret-pass-123', $stored);
        $this->assertTrue(Hash::isHashed($stored));
        $this->assertTrue(Hash::check('Secret-pass-123', $stored));
        $this->assertArrayNotHasKey('password', $admin->toArray());
    }

    public function test_password_confirmation_checks_the_signed_in_user_even_without_a_username(): void
    {
        User::factory()->create(['username' => null, 'password' => 'other-users-password']);
        $admin = User::factory()->admin()->create(['username' => null]);

        $this->actingAs($admin)
            ->post(route('password.confirm.store'), ['password' => 'other-users-password'])
            ->assertSessionHasErrors('password');

        $this->actingAs($admin)
            ->post(route('password.confirm.store'), ['password' => 'password'])
            ->assertSessionHasNoErrors();
    }

    public function test_public_pages_have_no_customer_sign_in(): void
    {
        foreach (['home', 'contact', 'products.index'] as $page) {
            $this->get(route($page))
                ->assertOk()
                ->assertDontSee('Sign in')
                ->assertDontSee('My account')
                ->assertDontSee(route('login'), false);
        }
    }
}
