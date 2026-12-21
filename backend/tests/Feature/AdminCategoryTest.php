<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Post;
use App\Models\Service;

class AdminCategoryTest extends ApiTestCase
{
    public function test_admin_can_create_list_update_and_delete_categories(): void
    {
        $this->freezeLocal('2026-12-22 09:00:00');
        $this->actingAsAdmin();

        $create = $this->postJson('/api/v1/admin/categories', [
            'type' => 'service',
            'name_ar' => 'عناية بالبشرة',
            'name_en' => 'Skincare',
            'slug' => 'skincare',
            'description_ar' => 'خدمات العناية بالبشرة والوجه.',
            'sort_order' => 9,
        ])->assertCreated();

        $create->assertJsonPath('data.category.type', 'service')
            ->assertJsonPath('data.category.slug', 'skincare')
            ->assertJsonPath('data.category.items_count', 0)
            ->assertJsonPath('data.category.sort_order', 9);

        $id = $create->json('data.category.id');

        // Duplicate slug rejected.
        $this->postJson('/api/v1/admin/categories', [
            'type' => 'post', 'name_ar' => 'أخرى', 'slug' => 'skincare',
        ])->assertStatus(422)->assertJsonStructure(['errors' => ['slug']]);

        // Type must be service|post; name/slug required.
        $this->postJson('/api/v1/admin/categories', [])
            ->assertStatus(422)->assertJsonStructure(['errors' => ['type', 'name_ar', 'slug']]);
        $this->postJson('/api/v1/admin/categories', [
            'type' => 'media', 'name_ar' => 'x', 'slug' => 'x-slug',
        ])->assertStatus(422)->assertJsonStructure(['errors' => ['type']]);

        // Update partial.
        $this->patchJson("/api/v1/admin/categories/{$id}", ['name_ar' => 'العناية بالبشرة'])
            ->assertOk()->assertJsonPath('data.category.name_ar', 'العناية بالبشرة')
            ->assertJsonPath('data.category.slug', 'skincare');

        // Changing type is allowed while empty.
        $this->patchJson("/api/v1/admin/categories/{$id}", ['type' => 'post'])
            ->assertOk()->assertJsonPath('data.category.type', 'post');

        // Empty category delete works.
        $this->deleteJson("/api/v1/admin/categories/{$id}")->assertNoContent();
        $this->assertSame(0, Category::query()->where('slug', 'skincare')->count());
    }

    public function test_category_lists_expose_item_counts_and_filters(): void
    {
        $this->freezeLocal('2026-12-22 09:00:00');
        $this->actingAsAdmin();

        $list = $this->getJson('/api/v1/admin/categories')->assertOk();
        $list->assertJsonPath('meta.total', Category::query()->count());

        $serviceCategory = Category::query()
            ->where('type', 'service')
            ->withCount('services')
            ->orderBy('sort_order')->orderBy('id')
            ->firstOrFail();
        $list->assertJsonPath('data.0.type', 'service')
            ->assertJsonPath('data.0.items_count', $serviceCategory->services_count);

        $this->getJson('/api/v1/admin/categories?type=post')->assertOk()
            ->assertJsonCount(Category::query()->where('type', 'post')->count(), 'data');

        $this->getJson('/api/v1/admin/categories?q='.urlencode($serviceCategory->name_ar))->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $serviceCategory->id);
    }

    public function test_categories_in_use_cannot_be_deleted_or_retyped(): void
    {
        $this->freezeLocal('2026-12-22 09:00:00');
        $this->actingAsAdmin();

        $postCategory = Category::query()->where('type', 'post')->whereHas('posts')->firstOrFail();
        $serviceCategory = Category::query()->where('type', 'service')->whereHas('services')->firstOrFail();

        $this->deleteJson("/api/v1/admin/categories/{$postCategory->id}")
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'DEPENDENCY_CONFLICT')
            ->assertJsonPath('error.details.reason', 'CATEGORY_IN_USE')
            ->assertJsonPath('error.details.posts_count', $postCategory->posts()->count());
        $this->assertNotNull($postCategory->fresh());

        $this->deleteJson("/api/v1/admin/categories/{$serviceCategory->id}")
            ->assertStatus(409)
            ->assertJsonPath('error.details.reason', 'CATEGORY_IN_USE');

        // Retyping a category with items is rejected.
        $this->patchJson("/api/v1/admin/categories/{$postCategory->id}", ['type' => 'service'])
            ->assertStatus(422)->assertJsonStructure(['errors' => ['type']]);
        $this->assertSame('post', $postCategory->fresh()->type);

        // Empty categories of either type can be deleted.
        $empty = Category::query()->create([
            'type' => 'post', 'name_ar' => 'فارغة', 'slug' => 'empty-category', 'sort_order' => 99,
        ]);
        $this->deleteJson("/api/v1/admin/categories/{$empty->id}")->assertNoContent();
    }

    public function test_categories_require_authentication_and_editor_access(): void
    {
        $this->getJson('/api/v1/admin/categories')->assertUnauthorized()->assertJsonPath('error.code', 'UNAUTHENTICATED');

        $this->actingAsEditor();
        $this->getJson('/api/v1/admin/categories')->assertOk();
        $this->postJson('/api/v1/admin/categories', [
            'type' => 'post', 'name_ar' => 'فئة المحرر', 'slug' => 'editor-category',
        ])->assertCreated();
    }
}
