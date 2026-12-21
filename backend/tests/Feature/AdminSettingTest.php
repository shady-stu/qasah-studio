<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\SiteSetting;

class AdminSettingTest extends ApiTestCase
{
    public function test_admin_sees_all_six_setting_groups(): void
    {
        $this->actingAsAdmin();

        $response = $this->getJson('/api/v1/admin/settings')->assertOk();

        $groups = $response->json('data.groups');
        $this->assertSame(['brand', 'home_hero', 'contact', 'booking', 'seo', 'footer'], array_keys($groups));

        $response->assertJsonPath('data.groups.brand.name_en', 'Qasah Studio')
            ->assertJsonPath('data.groups.brand.primary_color', '#123326')
            ->assertJsonPath('data.groups.contact.phone', '+970590000001')
            ->assertJsonPath('data.groups.booking.min_notice_minutes', 60)
            ->assertJsonPath('data.groups.booking.max_advance_days', 30)
            ->assertJsonPath('data.groups.home_hero.is_active', true)
            ->assertJsonPath('data.groups.home_hero.primary_cta_url', '/book');

        // Media-backed settings resolve to integer IDs (auto-increment is not stable across tests).
        $this->assertIsInt($groups['brand']['logo_media_id']);
        $this->assertIsInt($groups['seo']['og_media_id']);
        $this->assertSame('logo.jpg', Media::query()->findOrFail($groups['brand']['logo_media_id'])->original_name);
    }

    public function test_admin_can_update_a_group_partially(): void
    {
        $this->actingAsAdmin();

        $response = $this->putJson('/api/v1/admin/settings/brand', [
            'settings' => [
                'name_ar' => 'قصّة جديدة',
                'primary_color' => '#1F4D36',
            ],
        ])->assertOk();

        // Response contains the full updated group, with untouched keys preserved.
        $response->assertJsonPath('data.settings.name_ar', 'قصّة جديدة')
            ->assertJsonPath('data.settings.name_en', 'Qasah Studio')
            ->assertJsonPath('data.settings.primary_color', '#1F4D36')
            ->assertJsonPath('data.settings.accent_color', '#C83824');

        // Persisted as site_settings rows.
        $this->assertSame('قصّة جديدة', SiteSetting::query()->where('key', 'brand.name_ar')->value('value'));
        $this->assertSame('#1F4D36', SiteSetting::query()->where('key', 'brand.primary_color')->value('value'));

        // Unknown keys are rejected with a per-key error.
        $this->putJson('/api/v1/admin/settings/brand', [
            'settings' => ['unknown_key' => 'x'],
        ])->assertStatus(422)->assertJsonStructure(['errors' => ['settings.unknown_key']]);

        // Missing settings object is rejected.
        $this->putJson('/api/v1/admin/settings/brand', [])->assertStatus(422)
            ->assertJsonStructure(['errors' => ['settings']]);

        // Unknown group → 404.
        $this->putJson('/api/v1/admin/settings/nope', ['settings' => []])
            ->assertNotFound()->assertJsonPath('error.code', 'NOT_FOUND');

        // Validation per type.
        $this->putJson('/api/v1/admin/settings/brand', ['settings' => ['primary_color' => 'red']])
            ->assertStatus(422)->assertJsonStructure(['errors' => ['settings.primary_color']]);
        $this->putJson('/api/v1/admin/settings/brand', ['settings' => ['contact_email' => 'not-an-email']])
            ->assertStatus(422)->assertJsonStructure(['errors' => ['settings.contact_email']]);
        $this->putJson('/api/v1/admin/settings/brand', ['settings' => ['name_ar' => '']])
            ->assertStatus(422)->assertJsonStructure(['errors' => ['settings.name_ar']]);

        // Media references must exist.
        $this->putJson('/api/v1/admin/settings/brand', ['settings' => ['logo_media_id' => 999999]])
            ->assertStatus(422)->assertJsonStructure(['errors' => ['settings.logo_media_id']]);

        // Booking numbers are coerced to integers with range validation.
        $this->putJson('/api/v1/admin/settings/booking', ['settings' => ['min_notice_minutes' => '90']])
            ->assertOk()->assertJsonPath('data.settings.min_notice_minutes', 90);
        $this->putJson('/api/v1/admin/settings/booking', ['settings' => ['min_notice_minutes' => 5000]])
            ->assertStatus(422)->assertJsonStructure(['errors' => ['settings.min_notice_minutes']]);
    }

    public function test_phone_and_url_settings_are_normalized_and_validated(): void
    {
        $this->actingAsAdmin();

        // Local format normalises to E.164.
        $this->putJson('/api/v1/admin/settings/contact', [
            'settings' => ['phone' => '0591234567', 'whatsapp' => '+970569876543'],
        ])->assertOk()
            ->assertJsonPath('data.settings.phone', '+970591234567')
            ->assertJsonPath('data.settings.whatsapp', '+970569876543');

        // Invalid phone rejected.
        $this->putJson('/api/v1/admin/settings/contact', ['settings' => ['phone' => '12345']])
            ->assertStatus(422)->assertJsonStructure(['errors' => ['settings.phone']]);

        // Empty string clears to null.
        $this->putJson('/api/v1/admin/settings/contact', ['settings' => ['whatsapp' => '']])
            ->assertOk()->assertJsonPath('data.settings.whatsapp', null);

        // Social URLs must be https.
        $this->putJson('/api/v1/admin/settings/contact', ['settings' => ['instagram_url' => 'http://instagram.com/qasah']])
            ->assertStatus(422)->assertJsonStructure(['errors' => ['settings.instagram_url']]);
        $this->putJson('/api/v1/admin/settings/contact', ['settings' => ['instagram_url' => 'https://instagram.com/qasah']])
            ->assertOk()->assertJsonPath('data.settings.instagram_url', 'https://instagram.com/qasah');

        // CTA paths must be internal or https.
        $this->putJson('/api/v1/admin/settings/home_hero', ['settings' => ['primary_cta_url' => '//evil.example']])
            ->assertStatus(422)->assertJsonStructure(['errors' => ['settings.primary_cta_url']]);
        $this->putJson('/api/v1/admin/settings/home_hero', ['settings' => ['primary_cta_url' => '/book']])
            ->assertOk()->assertJsonPath('data.settings.primary_cta_url', '/book');

        // Booleans accepted in multiple representations.
        $this->putJson('/api/v1/admin/settings/home_hero', ['settings' => ['is_active' => 0]])
            ->assertOk()->assertJsonPath('data.settings.is_active', false);
        $this->putJson('/api/v1/admin/settings/home_hero', ['settings' => ['is_active' => 1]])
            ->assertOk()->assertJsonPath('data.settings.is_active', true);
    }

    public function test_public_site_reflects_brand_changes_and_settings_are_admin_only(): void
    {
        $this->actingAsAdmin();

        $this->putJson('/api/v1/admin/settings/brand', [
            'settings' => ['name_ar' => 'قصّة محدّثة', 'primary_color' => '#000000'],
        ])->assertOk();

        $this->getJson('/api/v1/site')->assertOk()
            ->assertJsonPath('data.settings.brand.name_ar', 'قصّة محدّثة')
            ->assertJsonPath('data.settings.brand.primary_color', '#000000')
            ->assertJsonMissingPath('data.settings.home_hero');

        // Editors cannot manage settings.
        $this->actingAsEditor();
        $this->getJson('/api/v1/admin/settings')->assertForbidden()->assertJsonPath('error.code', 'FORBIDDEN');
        $this->putJson('/api/v1/admin/settings/brand', ['settings' => ['name_ar' => 'x']])->assertForbidden();

        // Unauthenticated → 401.
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/v1/admin/settings')->assertUnauthorized();
    }
}
