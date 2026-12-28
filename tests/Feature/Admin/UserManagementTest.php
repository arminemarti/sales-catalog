<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $role = 'manager'): User
    {
        return User::factory()->create([
            'role' => $role,
        ]);
    }

    private function validUserData(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Test User',
            'email' => 'test-user@example.com',
            'password' => 'SecurePassword123',
            'password_confirmation' => 'SecurePassword123',
            'role' => User::ROLE_MANAGER,
        ], $overrides);
    }

    /*
    |--------------------------------------------------------------------------
    | Middleware
    |--------------------------------------------------------------------------
    */

    public function test_guest_cannot_access_admin_users(): void
    {
        $response = $this->get(route('admin.users.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_manager_cannot_access_admin_users(): void
    {
        $this->actingAs($this->createUser(User::ROLE_MANAGER));

        $this->get(route('admin.users.index'))
            ->assertForbidden();
    }

    public function test_editor_cannot_access_admin_users(): void
    {
        $this->actingAs($this->createUser(User::ROLE_EDITOR));

        $this->get(route('admin.users.index'))
            ->assertForbidden();
    }

    public function test_admin_can_access_admin_users(): void
    {
        $this->actingAs($this->createUser(User::ROLE_ADMIN));

        $this->get(route('admin.users.index'))
            ->assertOk()
            ->assertViewIs('admin.users.index');
    }

    /*
    |--------------------------------------------------------------------------
    | User listing
    |--------------------------------------------------------------------------
    */

    public function test_admin_can_search_users(): void
    {
        $admin = $this->createUser(User::ROLE_ADMIN);

        $target = $this->createUser();

        $this->actingAs($admin);

        $response = $this->get(
            route('admin.users.index', [
                'search' => $target->email,
            ])
        );

        $response->assertOk()
            ->assertSee($target->email);
    }

    /*
    |--------------------------------------------------------------------------
    | Create user
    |--------------------------------------------------------------------------
    */

    public function test_admin_can_create_manager(): void
    {
        $this->actingAs($this->createUser(User::ROLE_ADMIN));

        $response = $this->post(
            route('admin.users.store'),
            $this->validUserData()
        );

        $response->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseHas('users', [
            'email' => 'test-user@example.com',
            'role' => User::ROLE_MANAGER,
        ]);

        $user = User::where('email', 'test-user@example.com')->firstOrFail();

        $this->assertTrue(
            Hash::check('SecurePassword123', $user->password)
        );
    }

    public function test_admin_can_create_editor(): void
    {
        $this->actingAs($this->createUser(User::ROLE_ADMIN));

        $this->post(
            route('admin.users.store'),
            $this->validUserData([
                'email' => 'editor@example.com',
                'role' => User::ROLE_EDITOR,
            ])
        )->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseHas('users', [
            'email' => 'editor@example.com',
            'role' => User::ROLE_EDITOR,
        ]);
    }

    public function test_admin_can_create_another_admin(): void
    {
        $this->actingAs($this->createUser(User::ROLE_ADMIN));

        $this->post(
            route('admin.users.store'),
            $this->validUserData([
                'email' => 'another-admin@example.com',
                'role' => User::ROLE_ADMIN,
            ])
        )->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseHas('users', [
            'email' => 'another-admin@example.com',
            'role' => User::ROLE_ADMIN,
        ]);
    }

    public function test_manager_cannot_create_users(): void
    {
        $this->actingAs($this->createUser(User::ROLE_MANAGER));

        $this->post(
            route('admin.users.store'),
            $this->validUserData()
        )->assertForbidden();

        $this->assertDatabaseMissing('users', [
            'email' => 'test-user@example.com',
        ]);
    }

    public function test_admin_cannot_create_user_with_invalid_role(): void
    {
        $this->actingAs($this->createUser(User::ROLE_ADMIN));

        $this->post(
            route('admin.users.store'),
            $this->validUserData([
                'role' => 'superadmin',
            ])
        )->assertSessionHasErrors('role');
    }

    public function test_admin_cannot_create_user_with_duplicate_email(): void
    {
        $this->actingAs($this->createUser(User::ROLE_ADMIN));

        $this->createUser()->update([
            'email' => 'duplicate@example.com',
        ]);

        $this->post(
            route('admin.users.store'),
            $this->validUserData([
                'email' => 'duplicate@example.com',
            ])
        )->assertSessionHasErrors('email');
    }

    public function test_admin_cannot_create_user_with_weak_password(): void
    {
        $this->actingAs($this->createUser(User::ROLE_ADMIN));

        $this->post(
            route('admin.users.store'),
            $this->validUserData([
                'password' => '123',
                'password_confirmation' => '123',
            ])
        )->assertSessionHasErrors('password');
    }

    /*
    |--------------------------------------------------------------------------
    | Update user
    |--------------------------------------------------------------------------
    */

    public function test_admin_can_update_user(): void
    {
        $admin = $this->createUser(User::ROLE_ADMIN);
        $target = $this->createUser(User::ROLE_MANAGER);

        $this->actingAs($admin);

        $response = $this->put(
            route('admin.users.update', $target),
            [
                'name' => 'Updated Name',
                'email' => 'updated@example.com',
                'role' => User::ROLE_EDITOR,
            ]
        );

        $response->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseHas('users', [
            'id' => $target->id,
            'name' => 'Updated Name',
            'email' => 'updated@example.com',
            'role' => User::ROLE_EDITOR,
        ]);
    }

    public function test_admin_can_update_user_password(): void
    {
        $admin = $this->createUser(User::ROLE_ADMIN);
        $target = $this->createUser();

        $this->actingAs($admin);

        $this->put(
            route('admin.users.update', $target),
            [
                'name' => $target->name,
                'email' => $target->email,
                'role' => $target->role,
                'password' => 'NewSecurePassword123',
                'password_confirmation' => 'NewSecurePassword123',
            ]
        )->assertRedirect(route('admin.users.index'));

        $target->refresh();

        $this->assertTrue(
            Hash::check('NewSecurePassword123', $target->password)
        );
    }

    public function test_empty_password_does_not_change_existing_password(): void
    {
        $admin = $this->createUser(User::ROLE_ADMIN);
        $target = $this->createUser();

        $oldPassword = $target->password;

        $this->actingAs($admin);

        $this->put(
            route('admin.users.update', $target),
            [
                'name' => $target->name,
                'email' => $target->email,
                'role' => $target->role,
                'password' => '',
                'password_confirmation' => '',
            ]
        )->assertRedirect(route('admin.users.index'));

        $this->assertSame($oldPassword, $target->fresh()->password);
    }

    public function test_admin_cannot_change_own_role(): void
    {
        $admin = $this->createUser(User::ROLE_ADMIN);

        $this->actingAs($admin);

        $this->put(
            route('admin.users.update', $admin),
            [
                'name' => $admin->name,
                'email' => $admin->email,
                'role' => User::ROLE_MANAGER,
            ]
        )->assertSessionHasErrors('role');

        $this->assertSame(
            User::ROLE_ADMIN,
            $admin->fresh()->role
        );
    }

    public function test_manager_cannot_update_users(): void
    {
        $manager = $this->createUser(User::ROLE_MANAGER);
        $target = $this->createUser();

        $this->actingAs($manager);

        $this->put(
            route('admin.users.update', $target),
            [
                'name' => 'Hacked',
                'email' => $target->email,
                'role' => User::ROLE_ADMIN,
            ]
        )->assertForbidden();

        $this->assertSame($target->name, $target->fresh()->name);
        $this->assertSame(User::ROLE_MANAGER, $target->fresh()->role);
    }

    /*
    |--------------------------------------------------------------------------
    | Delete user
    |--------------------------------------------------------------------------
    */

    public function test_admin_can_delete_manager(): void
    {
        $admin = $this->createUser(User::ROLE_ADMIN);
        $target = $this->createUser(User::ROLE_MANAGER);

        $this->actingAs($admin);

        $this->delete(
            route('admin.users.destroy', $target)
        )->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseMissing('users', [
            'id' => $target->id,
        ]);
    }

    public function test_admin_cannot_delete_own_account(): void
    {
        $admin = $this->createUser(User::ROLE_ADMIN);

        $this->actingAs($admin);

        $this->delete(
            route('admin.users.destroy', $admin)
        )->assertSessionHasErrors('user');

        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
            'role' => User::ROLE_ADMIN,
        ]);
    }

    public function test_manager_cannot_delete_users(): void
    {
        $manager = $this->createUser(User::ROLE_MANAGER);
        $target = $this->createUser();

        $this->actingAs($manager);

        $this->delete(
            route('admin.users.destroy', $target)
        )->assertForbidden();

        $this->assertDatabaseHas('users', [
            'id' => $target->id,
        ]);
    }

    public function test_last_admin_cannot_be_removed_or_demoted(): void
    {
        $admin = $this->createUser(User::ROLE_ADMIN);

        $this->actingAs($admin);

        // Собственную роль изменить нельзя.
        $this->put(
            route('admin.users.update', $admin),
            [
                'name' => $admin->name,
                'email' => $admin->email,
                'role' => User::ROLE_MANAGER,
            ]
        )->assertSessionHasErrors('role');

        // Удалить самого себя тоже нельзя.
        $this->delete(
            route('admin.users.destroy', $admin)
        )->assertSessionHasErrors('user');

        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
            'role' => User::ROLE_ADMIN,
        ]);

        $this->assertSame(
            1,
            User::where('role', User::ROLE_ADMIN)->count()
        );
    }
}
