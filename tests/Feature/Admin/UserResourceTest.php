<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
                'email' => 'new-admin@example.com',
                'role' => UserRole::Admin->value,
                'password' => 'password',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $user = User::query()->where('email', 'new-admin@example.com')->firstOrFail();

        $this->assertSame(UserRole::Admin, $user->role);
        $this->assertNotNull($user->email_verified_at);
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
}
