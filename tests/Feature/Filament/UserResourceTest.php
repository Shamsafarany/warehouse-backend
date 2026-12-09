<?php

namespace Tests\Feature\Filament;

use App\Domains\Identity\Application\Actions\ChangeUserRoleAction;
use App\Domains\Identity\Application\Actions\CreateUserByAdminAction;
use App\Domains\Identity\Application\Actions\DeleteUserByAdminAction;
use App\Domains\Identity\Application\Actions\UpdateUserProfileAction;
use App\Domains\Identity\Application\Notifications\QueuedVerifyEmail;
use App\Domains\Identity\Domain\Enums\UserRole;
use App\Domains\Identity\Domain\Exceptions\CannotChangeOwnRoleException;
use App\Domains\Identity\Domain\Exceptions\CannotDeleteOwnAccountException;
use App\Domains\Identity\Infrastructure\Models\User;
use App\Domains\Identity\Presentation\Filament\Resources\Users\Pages\CreateUser;
use App\Domains\Identity\Presentation\Filament\Resources\Users\Pages\EditUser;
use App\Domains\Identity\Presentation\Filament\Resources\Users\Pages\ListUsers;
use App\Domains\Identity\Presentation\Filament\Resources\Users\UserResource;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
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

        $this->admin = User::factory()->create(['role' => UserRole::ADMIN]);
        $this->actingAs($this->admin);
    }

    public function test_admin_sees_the_users_in_the_list(): void
    {
        $users = User::factory()->count(3)->create();

        Livewire::test(ListUsers::class)
            ->assertCanSeeTableRecords($users);
    }

    public function test_customer_cannot_open_the_users_page(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::CUSTOMER]));

        $this->get(UserResource::getUrl('index'))->assertStatus(403);
    }

    public function test_list_can_be_searched_by_name_and_email(): void
    {
        $ahmed = User::factory()->create(['first_name' => 'Ahmed', 'last_name' => 'Zed']);
        $sara = User::factory()->create(['first_name' => 'Sara', 'last_name' => 'Kim', 'email' => 'sara@example.org']);

        Livewire::test(ListUsers::class)
            ->searchTable('Ahmed')
            ->assertCanSeeTableRecords([$ahmed])
            ->assertCanNotSeeTableRecords([$sara])
            ->searchTable('sara@example.org')
            ->assertCanSeeTableRecords([$sara])
            ->assertCanNotSeeTableRecords([$ahmed]);
    }

    public function test_list_can_be_filtered_by_role(): void
    {
        $customer = User::factory()->create(['role' => UserRole::CUSTOMER]);

        Livewire::test(ListUsers::class)
            ->filterTable('role', UserRole::ADMIN->value)
            ->assertCanSeeTableRecords([$this->admin])
            ->assertCanNotSeeTableRecords([$customer]);
    }

    public function test_list_can_be_filtered_by_verification(): void
    {
        $unverified = User::factory()->unverified()->create();

        Livewire::test(ListUsers::class)
            ->filterTable('email_verified_at', false)
            ->assertCanSeeTableRecords([$unverified])
            ->assertCanNotSeeTableRecords([$this->admin]);
    }

    public function test_admin_can_create_a_user_through_the_action(): void
    {
        Notification::fake();

        Livewire::test(CreateUser::class)
            ->fillForm([
                'first_name' => 'New',
                'last_name' => 'Person',
                'email' => 'new.person@example.com',
                'role' => UserRole::CUSTOMER->value,
                'password' => 'secret-pass-1',
                'password_confirmation' => 'secret-pass-1',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $user = User::where('email', 'new.person@example.com')->first();

        $this->assertNotNull($user);
        $this->assertSame(UserRole::CUSTOMER, $user->role);
        $this->assertTrue(Hash::check('secret-pass-1', $user->password));
        Notification::assertSentTo($user, QueuedVerifyEmail::class);
    }

    public function test_admin_can_create_another_admin(): void
    {
        Livewire::test(CreateUser::class)
            ->fillForm([
                'first_name' => 'Second',
                'last_name' => 'Admin',
                'email' => 'second.admin@example.com',
                'role' => UserRole::ADMIN->value,
                'password' => 'secret-pass-1',
                'password_confirmation' => 'secret-pass-1',
            ])
            ->call('create');

        $this->assertTrue(User::where('email', 'second.admin@example.com')->first()->isAdmin());
    }

    public function test_create_goes_through_the_action(): void
    {
        $this->mock(CreateUserByAdminAction::class)
            ->shouldReceive('execute')
            ->once()
            ->andReturn(User::factory()->create());

        Livewire::test(CreateUser::class)
            ->fillForm([
                'first_name' => 'A',
                'last_name' => 'B',
                'email' => 'a.b@example.com',
                'role' => UserRole::CUSTOMER->value,
                'password' => 'secret-pass-1',
                'password_confirmation' => 'secret-pass-1',
            ])
            ->call('create');
    }

    public function test_create_validates_the_form(): void
    {
        $existing = User::factory()->create();

        Livewire::test(CreateUser::class)
            ->fillForm([
                'first_name' => '',
                'email' => $existing->email,
                'password' => 'short',
                'password_confirmation' => 'different',
            ])
            ->call('create')
            ->assertHasFormErrors([
                'first_name' => 'required',
                'last_name' => 'required',
                'email' => 'unique',
                'role' => 'required',
                'password',
            ]);
    }

    public function test_admin_can_edit_a_user_profile(): void
    {
        $user = User::factory()->create();

        Livewire::test(EditUser::class, ['record' => $user->getKey()])
            ->fillForm(['first_name' => 'Renamed', 'email' => 'renamed@example.com'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('users', ['id' => $user->id, 'first_name' => 'Renamed', 'email' => 'renamed@example.com']);
    }

    public function test_edit_goes_through_the_profile_action(): void
    {
        $user = User::factory()->create();

        $this->mock(UpdateUserProfileAction::class)
            ->shouldReceive('execute')
            ->once()
            ->andReturn($user);

        Livewire::test(EditUser::class, ['record' => $user->getKey()])
            ->fillForm(['first_name' => 'Renamed'])
            ->call('save');
    }

    public function test_admin_can_change_the_role_of_another_user(): void
    {
        $user = User::factory()->create(['role' => UserRole::CUSTOMER]);

        Livewire::test(EditUser::class, ['record' => $user->getKey()])
            ->fillForm(['role' => UserRole::ADMIN->value])
            ->call('save');

        $this->assertTrue($user->fresh()->isAdmin());
    }

    public function test_admin_cannot_change_their_own_role(): void
    {
        Livewire::test(EditUser::class, ['record' => $this->admin->getKey()])
            ->assertFormFieldDisabled('role')
            ->fillForm(['first_name' => 'Still Admin'])
            ->call('save');

        $this->assertTrue($this->admin->fresh()->isAdmin());
        $this->assertSame('Still Admin', $this->admin->fresh()->first_name);
    }

    public function test_change_role_action_refuses_own_role(): void
    {
        $this->expectException(CannotChangeOwnRoleException::class);

        app(ChangeUserRoleAction::class)->execute($this->admin, $this->admin, UserRole::CUSTOMER);
    }

    public function test_admin_can_delete_a_user(): void
    {
        $user = User::factory()->create();

        Livewire::test(ListUsers::class)
            ->callTableAction('delete', $user);

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    public function test_delete_removes_the_tokens_of_the_user(): void
    {
        $user = User::factory()->create();
        $user->createToken('device');

        Livewire::test(ListUsers::class)
            ->callTableAction('delete', $user);

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_delete_button_is_hidden_for_the_logged_in_admin(): void
    {
        Livewire::test(ListUsers::class)
            ->assertTableActionHidden('delete', $this->admin);
    }

    public function test_delete_action_refuses_own_account(): void
    {
        $this->expectException(CannotDeleteOwnAccountException::class);

        app(DeleteUserByAdminAction::class)->execute($this->admin, $this->admin);
    }

    public function test_admin_can_resend_the_verification_email(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();

        Livewire::test(ListUsers::class)
            ->callTableAction('resendVerification', $user)
            ->assertNotified();

        Notification::assertSentTo($user, QueuedVerifyEmail::class);
    }

    public function test_resend_button_is_hidden_for_verified_users(): void
    {
        $user = User::factory()->create();

        Livewire::test(ListUsers::class)
            ->assertTableActionHidden('resendVerification', $user);
    }
}
