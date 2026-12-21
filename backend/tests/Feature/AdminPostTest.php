<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Media;
use App\Models\MediaAttachment;
use App\Models\Post;

class AdminPostTest extends ApiTestCase
{
    private function postCategory(): Category
    {
        return Category::query()->where('type', 'post')->orderBy('id')->firstOrFail();
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'category_id' => $this->postCategory()->id,
            'slug' => 'test-post',
            'title_ar' => 'مقال تجريبي عن العناية',
            'title_en' => 'A Test Grooming Article',
            'excerpt_ar' => 'مقتطف قصير للمقال التجريبي.',
            'body_ar' => '## مقدمة

هذا نص المقال التجريبي الذي يحتوي على ما يكفي من الكلمات لحساب دقائق القراءة بشكل صحيح.',
        ], $overrides);
    }

    public function test_admin_can_create_show_update_and_delete_posts(): void
    {
        $this->freezeLocal('2026-12-22 09:00:00');
        $this->actingAsAdmin();

        $mediaIds = Media::query()->orderBy('id')->limit(2)->pluck('id')->all();
        $this->assertCount(2, $mediaIds);
        [$firstMedia, $secondMedia] = $mediaIds;

        $create = $this->postJson('/api/v1/admin/posts', $this->payload([
            'status' => 'draft',
            'gallery_media_ids' => [$firstMedia, $secondMedia],
            'is_featured' => true,
        ]))->assertCreated();

        $create->assertJsonPath('data.post.slug', 'test-post')
            ->assertJsonPath('data.post.status', 'draft')
            ->assertJsonPath('data.post.published_at', null)
            ->assertJsonPath('data.post.is_featured', true)
            ->assertJsonPath('data.post.reading_minutes', 1)
            ->assertJsonPath('data.post.author.name', 'مدير قصّة ستوديو')
            ->assertJsonPath('data.post.category.slug', $this->postCategory()->slug);

        $gallery = collect($create->json('data.post.gallery'))->pluck('id')->all();
        $this->assertSame([$firstMedia, $secondMedia], $gallery);
        $this->assertSame(2, MediaAttachment::query()
            ->where('mediable_type', 'post')
            ->where('mediable_id', $create->json('data.post.id'))
            ->count());

        $id = $create->json('data.post.id');

        // A post category is required and a service category is rejected.
        $serviceCategory = Category::query()->where('type', 'service')->firstOrFail();
        $this->postJson('/api/v1/admin/posts', $this->payload(['slug' => 'x-two', 'category_id' => $serviceCategory->id]))
            ->assertStatus(422)->assertJsonStructure(['errors' => ['category_id']]);

        // Duplicate slug rejected.
        $this->postJson('/api/v1/admin/posts', $this->payload(['title_ar' => 'آخر']))
            ->assertStatus(422)->assertJsonStructure(['errors' => ['slug']]);

        // Show.
        $this->getJson("/api/v1/admin/posts/{$id}")->assertOk()
            ->assertJsonPath('data.post.id', $id);

        // Gallery reorder via sync replaces attachments.
        $this->patchJson("/api/v1/admin/posts/{$id}", [
            'gallery_media_ids' => [$secondMedia, $firstMedia],
        ])->assertOk();
        $fresh = Post::query()->findOrFail($id);
        $this->assertSame([$secondMedia, $firstMedia], $fresh->gallery->pluck('id')->all());

        // Empty gallery detaches everything.
        $this->patchJson("/api/v1/admin/posts/{$id}", ['gallery_media_ids' => []])->assertOk();
        $this->assertSame([], Post::query()->findOrFail($id)->gallery->pluck('id')->all());

        // Update body recalculates reading minutes.
        $this->patchJson("/api/v1/admin/posts/{$id}", [
            'body_ar' => implode(' ', array_fill(0, 250, 'كلمة')),
        ])->assertOk()->assertJsonPath('data.post.reading_minutes', 2);

        // Draft is invisible publicly.
        $this->getJson('/api/v1/posts/test-post')->assertNotFound();

        // Delete soft-deletes.
        $this->deleteJson("/api/v1/admin/posts/{$id}")->assertNoContent();
        $this->assertNotNull(Post::withTrashed()->findOrFail($id)->deleted_at);
    }

    public function test_publishing_flow_and_featured_filter(): void
    {
        $this->freezeLocal('2026-12-22 09:00:00');
        $this->actingAsAdmin();

        $post = $this->postJson('/api/v1/admin/posts', $this->payload([
            'slug' => 'will-publish',
            'status' => 'published',
        ]))->assertCreated()->assertJsonPath('data.post.status', 'published');

        $postId = $post->json('data.post.id');
        $publishedAt = $post->json('data.post.published_at');
        $this->assertNotNull($publishedAt);

        // Visible publicly immediately (public detail payload sits at the top level).
        $this->getJson('/api/v1/posts/will-publish')->assertOk()
            ->assertJsonPath('data.slug', 'will-publish')
            ->assertJsonPath('data.published_at', $publishedAt);

        // Featured posts list includes seeded + new (none featured yet).
        $this->patchJson("/api/v1/admin/posts/{$postId}", ['is_featured' => true])->assertOk()
            ->assertJsonPath('data.post.is_featured', true);

        // Editing keeps published_at.
        $this->freezeLocal('2026-12-22 14:00:00');
        $this->patchJson("/api/v1/admin/posts/{$postId}", [
            'title_ar' => 'عنوان جديد',
            'status' => 'published',
        ])->assertOk()->assertJsonPath('data.post.published_at', $publishedAt);

        // Unpublish hides it.
        $this->patchJson("/api/v1/admin/posts/{$postId}", ['status' => 'draft'])
            ->assertOk()->assertJsonPath('data.post.published_at', null);
        $this->getJson('/api/v1/posts/will-publish')->assertNotFound();

        // Admin filters: 3 seeded featured posts + the new one.
        $this->getJson('/api/v1/admin/posts?is_featured=1')->assertOk()
            ->assertJsonCount(4, 'data')
            ->assertJsonFragment(['id' => $postId]);
        $this->getJson('/api/v1/admin/posts?status=published')->assertOk()
            ->assertJsonCount(3, 'data');
        $expectedInCategory = Post::query()->where('category_id', $this->postCategory()->id)->count();
        $this->getJson('/api/v1/admin/posts?category_id='.$this->postCategory()->id)->assertOk()
            ->assertJsonPath('meta.total', $expectedInCategory);
    }

    public function test_editor_can_manage_posts_and_validation_applies(): void
    {
        $this->freezeLocal('2026-12-22 09:00:00');
        $this->actingAsEditor();

        $create = $this->postJson('/api/v1/admin/posts', $this->payload([
            'slug' => 'editor-post',
        ]))->assertCreated()
            ->assertJsonPath('data.post.author.name', $this->editor()->name)
            ->assertJsonPath('data.post.author.id', $this->editor()->id);

        $this->postJson('/api/v1/admin/posts', [
            'slug' => 'missing-bits',
        ])->assertStatus(422)->assertJsonStructure(['errors' => ['category_id', 'title_ar', 'body_ar']]);

        $this->postJson('/api/v1/admin/posts', $this->payload([
            'slug' => 'bad-gallery',
            'gallery_media_ids' => [999999],
        ]))->assertStatus(422)->assertJsonStructure(['errors' => ['gallery_media_ids.0']]);

        $this->deleteJson('/api/v1/admin/posts/'.$create->json('data.post.id'))->assertNoContent();
    }

    public function test_posts_require_authentication(): void
    {
        $this->getJson('/api/v1/admin/posts')->assertUnauthorized()->assertJsonPath('error.code', 'UNAUTHENTICATED');
    }
}
