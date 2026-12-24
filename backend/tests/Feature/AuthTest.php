<?php

namespace Tests\Feature;

use App\Models\User;

class AuthTest extends ApiTestCase
{
    public function test_admin_can_login_and_receive_profile_with_permissions(): void
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'ADMIN@qasahstudio.ps',
            'password' => config('qasah.demo.admin_password'),
            'remember' => true,
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.email', 'admin@qasahstudio.ps')
            ->assertJsonPath('data.user.role', 'admin')
            ->assertJsonPath('data.user.is_active', true)
            ->assertJsonMissingPath('data.user.password');

        $permissions = $response->json('data.user.permissions');
        $this->assertCount(11, $permissions);
        $this->assertContains('users.manage', $permissions);
        $this->assertContains('bookings.manage', $permissions);

        $this->assertNotNull(User::query()->where('email', 'admin@qasahstudio.ps')->value('last_login_at'));
    }

    public function test_editor_login_exposes_limited_permissions(): void
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'editor@qasahstudio.ps',
            'password' => config('qasah.demo.editor_password'),
        ])->assertOk();

        $permissions = $response->json('data.user.permissions');
        $this->assertCount(6, $permissions);
        $this->assertContains('reviews.manage', $permissions);
        $this->assertContains('content.manage', $permissions);
        $this->assertContains('ai.use', $permissions);
        $this->assertNotContains('bookings.manage', $permissions);
        $this->assertNotContains('users.manage', $permissions);
    }

    public function test_wrong_credentials_return_generic_validation_error(): void
    {
        $this->postJson('/api/v1/auth/login', [
            'email' => 'admin@qasahstudio.ps',
            'password' => 'definitely-wrong-password',
        ])->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR')
            ->assertJsonStructure(['errors' => ['email']]);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'nobody@qasahstudio.ps',
            'password' => 'whatever-123456',
        ])->assertStatus(422)
            ->assertJsonStructure(['errors' => ['email']]);

        $this->postJson('/api/v1/auth/login', ['email' => 'not-an-email'])->assertStatus(422)
            ->assertJsonStructure(['errors' => ['email']]);
    }

    public function test_disabled_account_with_valid_credentials_is_rejected(): void
    {
        User::query()->where('email', 'editor@qasahstudio.ps')->update(['is_active' => false]);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'editor@qasahstudio.ps',
            'password' => config('qasah.demo.editor_password'),
        ])->assertStatus(403)->assertJsonPath('error.code', 'ACCOUNT_DISABLED');
    }

    public function test_login_is_rate_limited_after_five_attempts(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/login', [
                'email' => 'admin@qasahstudio.ps',
                'password' => 'wrong-password-'.$i,
            ])->assertStatus(422);
        }

        $this->postJson('/api/v1/auth/login', [
            'email' => 'admin@qasahstudio.ps',
            'password' => 'wrong-password-final',
        ])->assertStatus(429)
            ->assertJsonPath('error.code', 'RATE_LIMITED')
            ->assertHeader('Retry-After');
    }

    public function test_me_and_logout_require_authentication(): void
    {
        $this->getJson('/api/v1/auth/me')->assertUnauthorized()->assertJsonPath('error.code', 'UNAUTHENTICATED');
        $this->postJson('/api/v1/auth/logout')->assertUnauthorized()->assertJsonPath('error.code', 'UNAUTHENTICATED');
    }

    public function test_me_returns_current_user_and_logout_returns_204(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin, 'sanctum')->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.user.id', $admin->id)
            ->assertJsonPath('data.user.role', 'admin');

        $this->actingAs($admin, 'sanctum')->postJson('/api/v1/auth/logout')
            ->assertNoContent();
    }

    public function test_inactive_user_with_existing_session_is_locked_out(): void
    {
        $admin = $this->admin();
        $admin->forceFill(['is_active' => false])->save();

        $this->actingAs($admin, 'sanctum')->getJson('/api/v1/auth/me')
            ->assertUnauthorized()
            ->assertJsonPath('error.code', 'UNAUTHENTICATED');

        $this->actingAs($admin, 'sanctum')->getJson('/api/v1/admin/dashboard')
            ->assertUnauthorized();
    }

    public function test_editor_can_access_content_routes_but_not_admin_only_routes(): void
    {
        $this->actingAsEditor();

        foreach (['dashboard', 'pages', 'posts', 'services', 'categories', 'media', 'inquiries', 'ai/generations'] as $path) {
            $this->getJson('/api/v1/admin/'.$path)->assertOk();
        }

        foreach (['bookings', 'branches', 'barbers', 'schedule-periods', 'navigation-items', 'settings', 'users'] as $path) {
            $this->getJson('/api/v1/admin/'.$path)
                ->assertForbidden()
                ->assertJsonPath('error.code', 'FORBIDDEN');
        }

        $this->postJson('/api/v1/admin/branches', [])->assertForbidden();
        $this->postJson('/api/v1/admin/users', [])->assertForbidden();
    }

    public function test_admin_can_access_all_admin_sections(): void
    {
        $this->actingAsAdmin();

        foreach (['dashboard', 'pages', 'posts', 'services', 'categories', 'media', 'inquiries', 'ai/generations', 'bookings', 'branches', 'barbers', 'schedule-periods', 'navigation-items', 'settings', 'users'] as $path) {
            $this->getJson('/api/v1/admin/'.$path)->assertOk();
        }
    }

    public function test_unauthenticated_admin_requests_return_401(): void
    {
        $this->getJson('/api/v1/admin/dashboard')
            ->assertUnauthorized()
            ->assertJsonPath('error.code', 'UNAUTHENTICATED');

        $this->getJson('/api/v1/admin/pages')->assertUnauthorized();
    }

    public function test_csrf_cookie_endpoint_is_available(): void
    {
        $response = $this->get('/sanctum/csrf-cookie');
        $response->assertNoContent();
        $response->assertCookie('XSRF-TOKEN');
    }
}
