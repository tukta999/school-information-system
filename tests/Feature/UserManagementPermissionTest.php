<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserManagementPermissionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_admin_creation_form_defaults_to_general_user_and_excludes_elevated_roles(): void
    {
        $response = $this->actingAs($this->userWithRole('admin'))
            ->get(route('settings.users.create'));

        $response->assertOk();
        $response->assertSee('<option value="general_user" selected>', false);
        $response->assertSee('ผู้ใช้งานทั่วไป');
        $response->assertDontSee('value="admin"', false);
        $response->assertDontSee('value="super_admin"', false);
    }

    public function test_role_is_required_and_admin_can_create_a_fixed_general_user(): void
    {
        $admin = $this->userWithRole('admin');

        $this->actingAs($admin)
            ->post(route('settings.users.store'), $this->userPayload())
            ->assertSessionHasErrors('role');

        $response = $this->actingAs($admin)->post(
            route('settings.users.store'),
            $this->userPayload(['role' => 'general_user']),
        );

        $created = User::where('email', 'new-user@example.test')->firstOrFail();
        $response->assertRedirect(route('settings.users.index'));
        $this->assertTrue($created->hasRole('general_user'));
        $this->assertCount(0, $created->getDirectPermissions());
    }

    public function test_admin_cannot_create_admin_or_super_admin_accounts(): void
    {
        $admin = $this->userWithRole('admin');

        foreach (['admin', 'super_admin'] as $role) {
            $email = $role.'@example.test';

            $this->actingAs($admin)
                ->post(route('settings.users.store'), $this->userPayload([
                    'email' => $email,
                    'role' => $role,
                ]))
                ->assertSessionHasErrors('role');

            $this->assertDatabaseMissing('users', ['email' => $email]);
        }
    }

    public function test_user_cannot_create_a_role_with_permissions_beyond_their_own(): void
    {
        $limitedUserManager = $this->userWithRole('staff');
        $limitedUserManager->givePermissionTo(['users.view', 'users.create']);

        $this->actingAs($limitedUserManager)
            ->get(route('settings.users.create'))
            ->assertOk()
            ->assertSee('value="staff"', false)
            ->assertDontSee('value="executive"', false)
            ->assertDontSee('value="general_user"', false);

        $this->actingAs($limitedUserManager)
            ->post(route('settings.users.store'), $this->userPayload([
                'email' => 'privilege-escalation@example.test',
                'role' => 'executive',
            ]))
            ->assertSessionHasErrors('role');

        $this->assertDatabaseMissing('users', [
            'email' => 'privilege-escalation@example.test',
        ]);
    }

    public function test_general_user_direct_permissions_are_fixed_even_for_super_admin(): void
    {
        $superAdmin = $this->userWithRole('super_admin');
        $generalUser = $this->userWithRole('general_user');

        $this->actingAs($superAdmin)
            ->get(route('settings.users.permissions.edit', $generalUser))
            ->assertForbidden();

        $this->actingAs($superAdmin)
            ->put(route('settings.users.permissions.update', $generalUser), [
                'permissions' => ['students.view'],
            ])
            ->assertForbidden();

        $this->assertCount(0, $generalUser->fresh()->getDirectPermissions());
    }

    public function test_admin_cannot_assign_a_permission_they_do_not_have(): void
    {
        $admin = $this->userWithRole('admin');
        $target = $this->userWithRole('staff');

        $this->actingAs($admin)
            ->put(route('settings.users.permissions.update', $target), [
                'permissions' => ['roles.manage'],
            ])
            ->assertSessionHasErrors('permissions.0');

        $this->assertFalse($target->fresh()->hasDirectPermission('roles.manage'));
    }

    public function test_updating_permissions_preserves_direct_permissions_outside_the_actors_authority(): void
    {
        $admin = $this->userWithRole('admin');
        $target = $this->userWithRole('staff');
        $target->givePermissionTo('roles.manage');

        $this->actingAs($admin)
            ->put(route('settings.users.permissions.update', $target), [
                'permissions' => ['audit.view'],
            ])
            ->assertRedirect(route('settings.users.permissions.edit', $target));

        $this->assertEqualsCanonicalizing([
            'roles.manage',
            'audit.view',
        ], $target->fresh()->getDirectPermissions()->pluck('name')->all());
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    /** @param array<string, string> $overrides */
    private function userPayload(array $overrides = []): array
    {
        return [
            'name' => 'ผู้ใช้ทดสอบ',
            'email' => 'new-user@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            ...$overrides,
        ];
    }
}
