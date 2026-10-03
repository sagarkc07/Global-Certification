<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_registrations_are_customers(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertSessionHasNoErrors();

        $user = User::query()->where('email', 'jane@example.com')->firstOrFail();

        $this->assertSame(UserRole::Customer, $user->role);
    }

    public function test_registration_cannot_grant_admin_role(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Sneaky User',
            'email' => 'sneaky@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'admin',
        ]);

        $user = User::query()->where('email', 'sneaky@example.com')->firstOrFail();

        $this->assertSame(UserRole::Customer, $user->role);
        $this->assertFalse($user->isAdmin());
    }

    public function test_customers_see_the_customer_dashboard(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('customer dashboard');
    }

    public function test_admins_are_redirected_from_dashboard_to_admin_panel(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('dashboard'))
            ->assertRedirect(route('filament.admin.pages.dashboard'));
    }

    public function test_guests_are_redirected_from_admin_panel_to_login(): void
    {
        $this->get('/admin')->assertRedirect(route('login'));
    }

    public function test_customers_cannot_access_admin_panel(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/admin')
            ->assertForbidden();
    }

    public function test_admins_can_access_admin_panel(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get('/admin')
            ->assertOk();
    }

    public function test_role_middleware_allows_matching_role(): void
    {
        Route::middleware(['web', 'auth', 'role:customer'])->get('/_test/customer-only', fn () => 'ok');

        $this->actingAs(User::factory()->create())
            ->get('/_test/customer-only')
            ->assertOk();
    }

    public function test_role_middleware_blocks_other_roles(): void
    {
        Route::middleware(['web', 'auth', 'role:customer'])->get('/_test/customer-only', fn () => 'ok');

        $this->actingAs(User::factory()->admin()->create())
            ->get('/_test/customer-only')
            ->assertForbidden();
    }
}
