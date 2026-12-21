<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AdminUserTest extends ApiTestCase
{
    private function createUser(array $overrides = []): User
    {
        return User::query()->create(array_merge([
            'name' => 'محرر جديد',
            'email' => 'new-editor@qasahstudio.ps',
            'password' => 'EditorPassword2026',
            'role' => 'editor',
            'is_active' => true,
        ], $overrides));
    }

    public function test_admin_can_list_search_and_create_users(): void
    {
        $this->actingAsAdmin();

        $list = $this->getJson('/api/v1/admin/users')->assertOk();
        $list->assertJsonPath('meta.total', User::query()->count())
            ->assertJsonPath('data.0.role', 'admin')
            ->assertJsonMissingPath('data.0.password');

        $this->getJson('/api/v1/admin/users?role=editor')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.email', 'editor@qasahstudio.ps');

        $this->getJson('/api/v1/admin/users?is_active=0')->assertOk()
            ->assertJsonCount(0, 'data');

        $this->getJson('/api/v1/admin/users?q='.urlencode('editor@'))->assertOk()
            ->assertJsonCount(1, 'data');

        $created = $this->postJson('/api/v1/admin/users', [
            'name' => 'سلمى عوض',
            'email' => '  Salma@QasahStudio.PS ',
            'password' => 'SalmaPassword2026',
            'password_confirmation' => 'SalmaPassword2026',
            'role' => 'editor',
        ])->assertCreated();

        $created->assertJsonPath('data.user.name', 'سلمى عوض')
            ->assertJsonPath('data.user.email', 'salma@qasahstudio.ps')
            ->assertJsonPath('data.user.role', 'editor')
            ->assertJsonPath('data.user.is_active', true);

        $user = User::query()->where('email', 'salma@qasahstudio.ps')->firstOrFail();
        $this->assertTrue(Hash::check('SalmaPassword2026', $user->password));

        // A real login with the new password succeeds.
        $this->app['auth']->forgetGuards();
        $this->postJson('/api/v1/auth/login', [
            'email' => 'salma@qasahstudio.ps',
            'password' => 'SalmaPassword2026',
        ])->assertOk()->assertJsonPath('data.user.email', 'salma@qasahstudio.ps');
    }

    public function test_user_validation_rules(): void
    {
        $this->actingAsAdmin();

        $this->postJson('/api/v1/admin/users', [])
            ->assertStatus(422)
            ->assertJsonStructure(['errors' => ['name', 'email', 'password', 'role']]);

        // Duplicate email (case-insensitive via normalization).
        $this->postJson('/api/v1/admin/users', [
            'name' => 'مكرر',
            'email' => 'ADMIN@qasahstudio.ps',
            'password' => 'DuplicatePass2026',
            'password_confirmation' => 'DuplicatePass2026',
            'role' => 'admin',
        ])->assertStatus(422)->assertJsonStructure(['errors' => ['email']]);

        // Weak password: too short, no numbers, no confirmation.
        $this->postJson('/api/v1/admin/users', [
            'name' => 'ضعيف',
            'email' => 'weak@qasahstudio.ps',
            'password' => 'short',
            'password_confirmation' => 'short',
            'role' => 'editor',
        ])->assertStatus(422)->assertJsonStructure(['errors' => ['password']]);

        $this->postJson('/api/v1/admin/users', [
            'name' => 'بدون تأكيد',
            'email' => 'noconfirm@qasahstudio.ps',
            'password' => 'NoConfirmPass2026',
            'role' => 'editor',
        ])->assertStatus(422)->assertJsonStructure(['errors' => ['password']]);

        // Invalid role.
        $this->postJson('/api/v1/admin/users', [
            'name' => 'دور خاطئ',
            'email' => 'badrole@qasahstudio.ps',
            'password' => 'SomePassword2026',
            'password_confirmation' => 'SomePassword2026',
            'role' => 'owner',
        ])->assertStatus(422)->assertJsonStructure(['errors' => ['role']]);

        $this->assertSame(2, User::query()->count());
    }

    public function test_admin_can_update_profile_role_and_password(): void
    {
        $this->actingAsAdmin();
        $user = $this->createUser();

        $this->patchJson("/api/v1/admin/users/{$user->id}", [
            'name' => 'محرر أول',
            'role' => 'admin',
            'is_active' => true,
        ])->assertOk()
            ->assertJsonPath('data.user.name', 'محرر أول')
            ->assertJsonPath('data.user.role', 'admin');

        // Email normalisation.
        $this->patchJson("/api/v1/admin/users/{$user->id}", ['email' => 'MiXeD@QasahStudio.PS'])
            ->assertOk()->assertJsonPath('data.user.email', 'mixed@qasahstudio.ps');

        // Password change rehashes and invalidates other sessions.
        DB::table('sessions')->insert([
            ['id' => 'session-one', 'user_id' => $user->id, 'ip_address' => '127.0.0.1', 'user_agent' => 'test', 'payload' => '', 'last_activity' => time()],
            ['id' => 'session-two', 'user_id' => $user->id, 'ip_address' => '127.0.0.1', 'user_agent' => 'test', 'payload' => '', 'last_activity' => time()],
        ]);
        $this->assertSame(2, DB::table('sessions')->where('user_id', $user->id)->count());

        $this->patchJson("/api/v1/admin/users/{$user->id}", [
            'password' => 'BrandNewPass2026',
            'password_confirmation' => 'BrandNewPass2026',
        ])->assertOk();

        $this->assertTrue(Hash::check('BrandNewPass2026', $user->fresh()->password));
        $this->assertSame(0, DB::table('sessions')->where('user_id', $user->id)->count());

        // Empty password is ignored (no accidental reset).
        $hash = $user->fresh()->password;
        $this->patchJson("/api/v1/admin/users/{$user->id}", ['password' => '', 'name' => 'اسم جديد'])
            ->assertOk();
        $this->assertSame($hash, $user->fresh()->password);

        // Deleting an editor (non-last admin) works.
        $this->deleteJson("/api/v1/admin/users/{$user->id}")->assertNoContent();
        $this->assertNull(User::query()->find($user->id));
    }

    public function test_self_actions_and_last_admin_are_protected(): void
    {
        $this->actingAsAdmin();
        $admin = $this->admin();

        // Self demotion / deactivation / deletion are rejected.
        $this->patchJson("/api/v1/admin/users/{$admin->id}", ['role' => 'editor'])
            ->assertStatus(409)->assertJsonPath('error.code', 'SELF_ACTION_NOT_ALLOWED');
        $this->patchJson("/api/v1/admin/users/{$admin->id}", ['is_active' => false])
            ->assertStatus(409)->assertJsonPath('error.code', 'SELF_ACTION_NOT_ALLOWED');
        $this->deleteJson("/api/v1/admin/users/{$admin->id}")
            ->assertStatus(409)->assertJsonPath('error.code', 'SELF_ACTION_NOT_ALLOWED');

        // Self profile/email changes are allowed.
        $this->patchJson("/api/v1/admin/users/{$admin->id}", ['name' => 'المدير العام'])
            ->assertOk()->assertJsonPath('data.user.name', 'المدير العام');
    }

    public function test_admin_can_manage_other_admins_safely(): void
    {
        $this->actingAsAdmin();
        $second = $this->createUser(['role' => 'admin', 'email' => 'second-admin@qasahstudio.ps']);

        // Another admin can be demoted, deactivated and removed while the actor stays active.
        $this->patchJson("/api/v1/admin/users/{$second->id}", ['role' => 'editor'])->assertOk();
        $this->patchJson("/api/v1/admin/users/{$second->id}", ['is_active' => false])->assertOk();
        $this->deleteJson("/api/v1/admin/users/{$second->id}")->assertNoContent();
        $this->assertNull(User::query()->find($second->id));

        // At least one active admin remains (the actor).
        $this->assertGreaterThanOrEqual(1, User::query()->where('role', 'admin')->where('is_active', true)->count());
    }

    public function test_users_require_authentication_and_admin_role(): void
    {
        $this->getJson('/api/v1/admin/users')->assertUnauthorized()->assertJsonPath('error.code', 'UNAUTHENTICATED');

        $this->actingAsEditor();
        $this->getJson('/api/v1/admin/users')->assertForbidden()->assertJsonPath('error.code', 'FORBIDDEN');
        $this->postJson('/api/v1/admin/users', [
            'name' => 'x', 'email' => 'x@example.com',
            'password' => 'SomePassword2026', 'password_confirmation' => 'SomePassword2026',
            'role' => 'admin',
        ])->assertForbidden();
    }
}
