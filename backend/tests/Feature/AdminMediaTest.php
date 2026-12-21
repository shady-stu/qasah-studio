<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\Post;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class AdminMediaTest extends ApiTestCase
{
    public function test_admin_can_upload_an_image_and_read_metadata(): void
    {
        $this->freezeLocal('2026-12-22 09:00:00');
        Storage::fake('public');
        $this->actingAsAdmin();

        $response = $this->postJson('/api/v1/admin/media', [
            'file' => UploadedFile::fake()->image('studio-photo.jpg', 640, 480),
            'alt_ar' => 'صورة صالون',
            'alt_en' => 'Salon photo',
            'title' => 'واجهة الفرع',
        ])->assertCreated();

        $response->assertJsonPath('data.media.original_name', 'studio-photo.jpg')
            ->assertJsonPath('data.media.mime_type', 'image/jpeg')
            ->assertJsonPath('data.media.extension', 'jpg')
            ->assertJsonPath('data.media.width', 640)
            ->assertJsonPath('data.media.height', 480)
            ->assertJsonPath('data.media.alt_ar', 'صورة صالون')
            ->assertJsonPath('data.media.alt_en', 'Salon photo')
            ->assertJsonPath('data.media.title', 'واجهة الفرع')
            ->assertJsonPath('data.media.uploaded_by.name', 'مدير قصّة ستوديو');

        $path = $response->json('data.media.path');
        Storage::disk('public')->assertExists($path);
        $this->assertSame(0, $response->json('data.media.usages_count'));

        $media = Media::query()->findOrFail($response->json('data.media.id'));

        // Show includes usage list.
        $this->getJson("/api/v1/admin/media/{$media->id}")->assertOk()
            ->assertJsonPath('data.media.id', $media->id)
            ->assertJsonPath('data.media.usages', []);

        // Metadata update.
        $this->patchJson("/api/v1/admin/media/{$media->id}", [
            'alt_ar' => 'وصف محدّث',
            'title' => null,
        ])->assertOk()
            ->assertJsonPath('data.media.alt_ar', 'وصف محدّث')
            ->assertJsonPath('data.media.title', null)
            ->assertJsonPath('data.media.alt_en', 'Salon photo');

        // Unused media can be deleted (file removed too).
        $this->deleteJson("/api/v1/admin/media/{$media->id}")->assertNoContent();
        $this->assertDatabaseMissing('media', ['id' => $media->id]);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_upload_validation_rejects_non_images_and_oversized_dimensions(): void
    {
        Storage::fake('public');
        $this->actingAsAdmin();

        // Plain text file rejected with an explicit media-type error.
        $this->postJson('/api/v1/admin/media', [
            'file' => UploadedFile::fake()->create('notes.jpg', 8, 'image/jpeg'),
        ])->assertStatus(415)->assertJsonPath('error.code', 'UNSUPPORTED_MEDIA_TYPE');

        // Missing file.
        $this->postJson('/api/v1/admin/media', [])->assertStatus(422)->assertJsonStructure(['errors' => ['file']]);

        // Metadata too long.
        $this->postJson('/api/v1/admin/media', [
            'file' => UploadedFile::fake()->image('wide.jpg', 100, 100),
            'alt_ar' => str_repeat('ا', 256),
        ])->assertStatus(422)->assertJsonStructure(['errors' => ['alt_ar']]);

        // A real image larger than the max dimension is rejected.
        $this->postJson('/api/v1/admin/media', [
            'file' => UploadedFile::fake()->image('huge.jpg', 5000, 100),
        ])->assertStatus(422)->assertJsonStructure(['errors' => ['file']]);
    }

    public function test_media_used_by_content_cannot_be_deleted(): void
    {
        $this->freezeLocal('2026-12-22 09:00:00');
        $this->actingAsAdmin();

        // Seeded posts reference their featured media; those must be protected.
        $post = Post::query()->whereNotNull('featured_media_id')->firstOrFail();
        $mediaId = $post->featured_media_id;

        $this->deleteJson("/api/v1/admin/media/{$mediaId}")
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'MEDIA_IN_USE')
            ->assertJsonPath('error.details.usages.0.type', 'post')
            ->assertJsonPath('error.details.usages.0.field', 'featured_media');

        $this->assertDatabaseHas('media', ['id' => $mediaId]);

        // Usage count appears in the admin list.
        $this->getJson('/api/v1/admin/media?q='.urlencode($post->featuredMedia->original_name))->assertOk()
            ->assertJsonPath('data.0.id', $mediaId)
            ->assertJsonPath('data.0.usages_count', 1);

        // Show lists the usage with the post title.
        $this->getJson("/api/v1/admin/media/{$mediaId}")->assertOk()
            ->assertJsonPath('data.media.usages.0.type', 'post')
            ->assertJsonPath('data.media.usages.0.title', $post->title_ar);
    }

    public function test_media_list_filters_and_permissions(): void
    {
        $this->freezeLocal('2026-12-22 09:00:00');
        $this->actingAsAdmin();

        $this->getJson('/api/v1/admin/media')->assertOk()
            ->assertJsonPath('meta.total', Media::query()->count());

        $this->getJson('/api/v1/admin/media?mime_type=image/png')->assertOk()
            ->assertJsonPath('meta.total', Media::query()->where('mime_type', 'image/png')->count());

        $this->getJson('/api/v1/admin/media?sort=oldest&per_page=2')->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', Media::query()->orderBy('created_at')->orderBy('id')->value('id'));

        // Editors can manage media.
        $this->actingAsEditor();
        $this->getJson('/api/v1/admin/media')->assertOk();
    }

    public function test_media_requires_authentication(): void
    {
        $this->getJson('/api/v1/admin/media')->assertUnauthorized()->assertJsonPath('error.code', 'UNAUTHENTICATED');
    }
}
