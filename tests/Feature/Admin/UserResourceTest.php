<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class UserResourceTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->actingAs($this->admin);
    }

    public function test_admin_can_email_a_password_reset_link_from_the_edit_page(): void
    {
        Notification::fake();
        $staff = User::factory()->admin()->create(['email' => 'staff@gmail.com']);

        Livewire::test(EditUser::class, ['record' => $staff->getRouteKey()])
            ->callAction('sendPasswordReset')
            ->assertNotified('Reset link sent to staff@gmail.com');

        Notification::assertSentTo($staff, ResetPassword::class);
    }

    public function test_admin_menu_offers_account_settings_and_change_password(): void
    {
        $this->get('/admin')
            ->assertOk()
            ->assertSee(route('profile.edit'), false)
            ->assertSee(route('security.edit'), false)
            ->assertSee('Change password');
    }

    public function test_admin_can_list_users(): void
    {
        $customers = User::factory()->count(3)->create();

        Livewire::test(ListUsers::class)
            ->assertOk()
            ->assertCanSeeTableRecords($customers);
    }

    public function test_admin_can_create_an_admin_user(): void
    {
        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'New Admin',
                'username' => 'New.Admin',
                'email' => 'new-admin@example.com',
                'role' => UserRole::Admin->value,
                'password' => 'password',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $user = User::query()->where('email', 'new-admin@example.com')->firstOrFail();

        $this->assertSame(UserRole::Admin, $user->role);
        $this->assertSame('new.admin', $user->username);
        $this->assertNotNull($user->email_verified_at);
    }

    public function test_usernames_must_be_unique_and_simple(): void
    {
        User::factory()->create(['username' => 'taken']);

        Livewire::test(CreateUser::class)
            ->fillForm(['name' => 'A', 'username' => 'taken', 'email' => 'a@example.com', 'role' => UserRole::Admin->value, 'password' => 'password'])
            ->call('create')
            ->assertHasFormErrors(['username' => 'unique']);

        Livewire::test(CreateUser::class)
            ->fillForm(['name' => 'B', 'username' => 'has space', 'email' => 'b@example.com', 'role' => UserRole::Admin->value, 'password' => 'password'])
            ->call('create')
            ->assertHasFormErrors(['username' => 'regex']);
    }

    public function test_the_edit_page_never_sends_the_password_hash_to_the_browser(): void
    {
        $customer = User::factory()->create();

        $this->get(route('filament.admin.resources.users.edit', $customer))
            ->assertOk()
            ->assertDontSee($customer->getRawOriginal('password'), false);
    }

    public function test_admin_can_change_another_users_role(): void
    {
        $customer = User::factory()->create();

        Livewire::test(EditUser::class, ['record' => $customer->getRouteKey()])
            ->fillForm(['role' => UserRole::Admin->value])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(UserRole::Admin, $customer->refresh()->role);
    }

    public function test_editing_without_password_keeps_existing_password(): void
    {
        $customer = User::factory()->create();
        $originalHash = $customer->password;

        Livewire::test(EditUser::class, ['record' => $customer->getRouteKey()])
            ->fillForm(['name' => 'Renamed', 'password' => ''])
            ->call('save')
            ->assertHasNoFormErrors();

        $customer->refresh();
        $this->assertSame('Renamed', $customer->name);
        $this->assertSame($originalHash, $customer->password);
    }

    public function test_admin_cannot_change_their_own_role(): void
    {
        Livewire::test(EditUser::class, ['record' => $this->admin->getRouteKey()])
            ->assertFormFieldDisabled('role')
            ->fillForm(['role' => UserRole::Customer->value])
            ->call('save');

        $this->assertSame(UserRole::Admin, $this->admin->refresh()->role);
    }

    public function test_admin_cannot_delete_themselves(): void
    {
        Livewire::test(EditUser::class, ['record' => $this->admin->getRouteKey()])
            ->assertActionHidden(DeleteAction::class);

        $this->assertModelExists($this->admin);
    }

    public function test_admin_can_delete_other_users(): void
    {
        $customer = User::factory()->create();

        Livewire::test(EditUser::class, ['record' => $customer->getRouteKey()])
            ->callAction(DeleteAction::class);

        $this->assertModelMissing($customer);
    }

    public function test_admin_can_delete_other_users_from_the_list_but_not_themselves(): void
    {
        $customer = User::factory()->create();

        Livewire::test(ListUsers::class)
            ->assertActionHidden(TestAction::make(DeleteAction::class)->table($this->admin))
            ->callAction(TestAction::make(DeleteAction::class)->table($customer));

        $this->assertModelMissing($customer);
        $this->assertModelExists($this->admin);
    }
}
