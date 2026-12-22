<?php

namespace Tests\Feature;

use App\Models\Page;

class AdminPageTest extends ApiTestCase
{
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'slug' => 'test-page',
            'title_ar' => 'صفحة تجريبية',
            'title_en' => 'Test Page',
            'body_ar' => '## مقدمة

محتوى الصفحة التجريبية.',
            'body_en' => '## Intro

Test page body.',
            'seo_title_ar' => 'صفحة تجريبية | قصّة ستوديو',
        ], $overrides);
    }

    public function test_admin_can_create_list_show_update_and_delete_pages(): void
    {
        // Seed timestamps use the real clock; keep the new page newer than the
        // seeded system pages regardless of the time of day the suite runs.
        $this->travelTo(\Carbon\CarbonImmutable::now()->addMinute());
        $this->actingAsAdmin();

        $create = $this->postJson('/api/v1/admin/pages', $this->payload())->assertCreated();
        $create->assertJsonPath('success', true)
            ->assertJsonPath('data.page.slug', 'test-page')
            ->assertJsonPath('data.page.title_ar', 'صفحة تجريبية')
            ->assertJsonPath('data.page.status', 'draft')
            ->assertJsonPath('data.page.published_at', null)
            ->assertJsonPath('data.page.is_system', false)
            ->assertJsonPath('data.page.created_by', $this->admin()->id)
            ->assertJsonPath('data.page.seo.title_ar', 'صفحة تجريبية | قصّة ستوديو');

        $id = $create->json('data.page.id');

        // Duplicate slug is rejected.
        $this->postJson('/api/v1/admin/pages', $this->payload(['title_ar' => 'أخرى']))
            ->assertStatus(422)->assertJsonStructure(['errors' => ['slug']]);

        // Reserved + malformed slugs are rejected.
        $this->postJson('/api/v1/admin/pages', $this->payload(['slug' => 'book']))
            ->assertStatus(422)->assertJsonStructure(['errors' => ['slug']]);
        $this->postJson('/api/v1/admin/pages', $this->payload(['slug' => 'Bad Slug']))
            ->assertStatus(422)->assertJsonStructure(['errors' => ['slug']]);

        // List with filters.
        $list = $this->getJson('/api/v1/admin/pages')->assertOk();
        $list->assertJsonPath('meta.total', Page::query()->count())
            ->assertJsonPath('data.0.slug', 'test-page')
            ->assertJsonPath('data.0.status', 'draft');

        $this->getJson('/api/v1/admin/pages?status=published')->assertOk()
            ->assertJsonCount(3, 'data'); // the three seeded system pages
        $this->getJson('/api/v1/admin/pages?status=draft')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.slug', 'test-page');

        $this->getJson('/api/v1/admin/pages?q='.urlencode('تجريبية'))->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $id);

        $this->getJson('/api/v1/admin/pages?sort=title')->assertOk()
            ->assertJsonPath('meta.total', 4);

        // Show.
        $this->getJson("/api/v1/admin/pages/{$id}")->assertOk()
            ->assertJsonPath('data.page.id', $id)
            ->assertJsonPath('data.page.body_ar', '## مقدمة

محتوى الصفحة التجريبية.');

        // Update.
        $this->patchJson("/api/v1/admin/pages/{$id}", [
            'title_ar' => 'صفحة معدّلة',
            'body_ar' => 'المحتوى الجديد',
        ])->assertOk()
            ->assertJsonPath('data.page.title_ar', 'صفحة معدّلة')
            ->assertJsonPath('data.page.body_ar', 'المحتوى الجديد')
            ->assertJsonPath('data.page.updated_by', $this->admin()->id)
            ->assertJsonPath('data.page.slug', 'test-page');

        // Delete is a soft delete.
        $this->deleteJson("/api/v1/admin/pages/{$id}")->assertNoContent();
        $this->assertNotNull(Page::withTrashed()->findOrFail($id)->deleted_at);
        $this->getJson("/api/v1/admin/pages/{$id}")->assertNotFound()->assertJsonPath('error.code', 'NOT_FOUND');
        $this->getJson('/api/v1/admin/pages')->assertOk()
            ->assertJsonMissing(['id' => $id]);

        // Slug becomes available again after soft delete? unique rule uses exists on base table.
        $this->assertSame(0, Page::query()->where('slug', 'test-page')->count());
    }

    public function test_publishing_rules_are_applied(): void
    {
        $this->freezeLocal('2026-12-22 09:00:00');
        $this->actingAsAdmin();

        // Create directly as published.
        $published = $this->postJson('/api/v1/admin/pages', $this->payload([
            'slug' => 'direct-publish',
            'status' => 'published',
        ]))->assertCreated()
            ->assertJsonPath('data.page.status', 'published');
        $this->assertNotNull($published->json('data.page.published_at'));

        $publishedId = $published->json('data.page.id');
        $publishedAt = $published->json('data.page.published_at');

        // Visible publicly (public payload nests at the top level of data).
        $this->getJson('/api/v1/pages/direct-publish')->assertOk()
            ->assertJsonPath('data.slug', 'direct-publish')
            ->assertJsonPath('data.published_at', $publishedAt);

        // Editing a published page keeps the original published_at.
        $this->freezeLocal('2026-12-22 12:00:00');
        $this->patchJson("/api/v1/admin/pages/{$publishedId}", [
            'body_ar' => 'محتوى محدّث',
            'status' => 'published',
        ])->assertOk()
            ->assertJsonPath('data.page.status', 'published')
            ->assertJsonPath('data.page.published_at', $publishedAt);

        // Unpublishing clears published_at and hides the page publicly.
        $this->patchJson("/api/v1/admin/pages/{$publishedId}", ['status' => 'draft'])
            ->assertOk()
            ->assertJsonPath('data.page.status', 'draft')
            ->assertJsonPath('data.page.published_at', null);

        $this->getJson('/api/v1/pages/direct-publish')->assertNotFound()->assertJsonPath('error.code', 'NOT_FOUND');

        // Republishing stamps a fresh published_at.
        $this->freezeLocal('2026-12-22 15:00:00');
        $republished = $this->patchJson("/api/v1/admin/pages/{$publishedId}", ['status' => 'published'])
            ->assertOk()->assertJsonPath('data.page.status', 'published');
        $this->assertNotSame($publishedAt, $republished->json('data.page.published_at'));

        // A draft page stays hidden even with a stale published_at column value.
        $draft = $this->postJson('/api/v1/admin/pages', $this->payload(['slug' => 'still-draft']))->assertCreated();
        $this->getJson('/api/v1/pages/still-draft')->assertNotFound();
    }

    public function test_system_pages_cannot_be_deleted_and_editor_permissions_apply(): void
    {
        $this->freezeLocal('2026-12-22 09:00:00');
        $about = Page::query()->where('slug', 'about')->firstOrFail();
        $this->actingAsAdmin();

        $this->deleteJson("/api/v1/admin/pages/{$about->id}")
            ->assertStatus(409)
            ->assertJsonPath('success', false)
            ->assertJsonPath('error.code', 'SYSTEM_PAGE_PROTECTED');
        $this->assertNotNull($about->fresh());

        // Editors CAN manage content (pages) per the RBAC matrix.
        $this->actingAsEditor();
        $this->getJson('/api/v1/admin/pages')->assertOk()->assertJsonPath('meta.total', Page::query()->count());
        $editorCreate = $this->postJson('/api/v1/admin/pages', $this->payload([
            'slug' => 'editor-page',
            'title_ar' => 'صفحة المحرر',
        ]))->assertCreated()->assertJsonPath('data.page.created_by', $this->editor()->id);
        $this->assertNotNull($editorCreate->json('data.page.id'));

        // System pages can still be edited by editors.
        $this->patchJson("/api/v1/admin/pages/{$about->id}", [
            'excerpt_ar' => 'نبذة محدّثة',
        ])->assertOk()->assertJsonPath('data.page.excerpt_ar', 'نبذة محدّثة');
    }

    public function test_pages_require_authentication(): void
    {
        $this->getJson('/api/v1/admin/pages')->assertUnauthorized()->assertJsonPath('error.code', 'UNAUTHENTICATED');
        $this->postJson('/api/v1/admin/pages', $this->payload())->assertUnauthorized();
    }
}
