<?php

namespace Tests\Feature;

use App\Models\Barber;
use App\Models\Category;
use App\Models\Service;

class AdminServiceTest extends ApiTestCase
{
    private function serviceCategory(): Category
    {
        return Category::query()->where('type', 'service')->orderBy('id')->firstOrFail();
    }

    private function ids(): array
    {
        return [
            'tariq' => Barber::query()->where('slug', 'tariq-al-khatib')->value('id'),
            'kareem' => Barber::query()->where('slug', 'kareem-mansour')->value('id'),
        ];
    }

    private function payload(array $overrides = []): array
    {
        $ids = $this->ids();

        return array_merge([
            'category_id' => $this->serviceCategory()->id,
            'type' => 'service',
            'slug' => 'test-service',
            'name_ar' => 'خدمة تجريبية',
            'name_en' => 'Test Service',
            'short_description_ar' => 'وصف قصير للخدمة التجريبية',
            'price_ils' => 35.50,
            'duration_minutes' => 30,
            'barber_ids' => [$ids['tariq'], $ids['kareem']],
        ], $overrides);
    }

    public function test_admin_can_create_publish_and_manage_services(): void
    {
        $this->freezeLocal('2026-12-22 09:00:00');
        $this->actingAsAdmin();
        $ids = $this->ids();

        $create = $this->postJson('/api/v1/admin/services', $this->payload([
            'status' => 'published',
        ]))->assertCreated();

        $create->assertJsonPath('data.service.type', 'service')
            ->assertJsonPath('data.service.status', 'published')
            ->assertJsonPath('data.service.price_ils', '35.50')
            ->assertJsonPath('data.service.duration_minutes', 30)
            ->assertJsonPath('data.service.is_bookable', true)
            ->assertJsonPath('data.service.category.slug', $this->serviceCategory()->slug)
            ->assertJsonPath('data.service.barbers.0.slug', 'tariq-al-khatib');
        $this->assertNotNull($create->json('data.service.published_at'));

        $serviceId = $create->json('data.service.id');

        // Visible publicly right away (public detail payload sits at the top level).
        $this->getJson('/api/v1/services/test-service')->assertOk()
            ->assertJsonPath('data.slug', 'test-service')
            ->assertJsonPath('data.price_ils', '35.50');

        // Duplicate slug.
        $this->postJson('/api/v1/admin/services', $this->payload(['slug' => 'another-one', 'name_ar' => 'x']))
            ->assertCreated();
        $this->postJson('/api/v1/admin/services', $this->payload(['slug' => 'test-service']))
            ->assertStatus(422)->assertJsonStructure(['errors' => ['slug']]);

        // Service category required.
        $postCategory = Category::query()->where('type', 'post')->firstOrFail();
        $this->postJson('/api/v1/admin/services', $this->payload([
            'slug' => 'bad-category', 'category_id' => $postCategory->id,
        ]))->assertStatus(422)->assertJsonStructure(['errors' => ['category_id']]);

        // Duration must be a multiple of 5 within 5..600.
        $this->postJson('/api/v1/admin/services', $this->payload(['slug' => 'odd-duration', 'duration_minutes' => 33]))
            ->assertStatus(422)->assertJsonStructure(['errors' => ['duration_minutes']]);
        $this->postJson('/api/v1/admin/services', $this->payload(['slug' => 'big-duration', 'duration_minutes' => 605]))
            ->assertStatus(422)->assertJsonStructure(['errors' => ['duration_minutes']]);

        // Update: change price and reorder barbers.
        $this->patchJson("/api/v1/admin/services/{$serviceId}", [
            'price_ils' => 40,
            'barber_ids' => [$ids['kareem']],
        ])->assertOk()
            ->assertJsonPath('data.service.price_ils', '40.00')
            ->assertJsonPath('data.service.barbers.0.slug', 'kareem-mansour');
        $this->assertSame([$ids['kareem']], Service::query()->findOrFail($serviceId)->barbers()->pluck('barbers.id')->all());

        // Soft delete hides from public.
        $this->deleteJson("/api/v1/admin/services/{$serviceId}")->assertNoContent();
        $this->assertNotNull(Service::withTrashed()->findOrFail($serviceId)->deleted_at);
        $this->getJson('/api/v1/services/test-service')->assertNotFound()->assertJsonPath('error.code', 'NOT_FOUND');
    }

    public function test_publishing_a_service_requires_at_least_one_active_barber(): void
    {
        $this->freezeLocal('2026-12-22 09:00:00');
        $this->actingAsAdmin();
        $ids = $this->ids();

        // Publishing without any barber assignment fails.
        $noBarbers = $this->postJson('/api/v1/admin/services', $this->payload([
            'slug' => 'no-barbers', 'barber_ids' => [],
        ]))->assertCreated()->assertJsonPath('data.service.status', 'draft');

        $this->patchJson("/api/v1/admin/services/{$noBarbers->json('data.service.id')}", ['status' => 'published'])
            ->assertStatus(422)->assertJsonStructure(['errors' => ['barber_ids']]);

        // Creating directly as published without barbers also fails.
        $this->postJson('/api/v1/admin/services', $this->payload([
            'slug' => 'no-barbers-publish', 'barber_ids' => [], 'status' => 'published',
        ]))->assertStatus(422)->assertJsonStructure(['errors' => ['barber_ids']]);

        // Deactivate the only assigned barber → publish attempt fails.
        $onlyOne = $this->postJson('/api/v1/admin/services', $this->payload([
            'slug' => 'one-barber', 'barber_ids' => [$ids['tariq']],
        ]))->assertCreated();

        Barber::query()->whereKey($ids['tariq'])->update(['is_active' => false]);
        $this->patchJson("/api/v1/admin/services/{$onlyOne->json('data.service.id')}", [
            'status' => 'published',
        ])->assertStatus(422)->assertJsonStructure(['errors' => ['barber_ids']]);

        // Re-activating the barber makes publishing possible without resending barber_ids.
        Barber::query()->whereKey($ids['tariq'])->update(['is_active' => true]);
        $this->patchJson("/api/v1/admin/services/{$onlyOne->json('data.service.id')}", [
            'status' => 'published',
        ])->assertOk()->assertJsonPath('data.service.status', 'published');
    }

    public function test_product_rules_clear_duration_and_barbers(): void
    {
        $this->freezeLocal('2026-12-22 09:00:00');
        $this->actingAsAdmin();

        // Products must not carry a duration or barbers.
        $this->postJson('/api/v1/admin/services', $this->payload([
            'type' => 'product',
            'slug' => 'bad-product',
            'duration_minutes' => 30,
        ]))->assertStatus(422)->assertJsonStructure(['errors' => ['duration_minutes', 'barber_ids']]);

        $product = $this->postJson('/api/v1/admin/services', $this->payload([
            'type' => 'product',
            'slug' => 'good-product',
            'duration_minutes' => null,
            'barber_ids' => null,
            'price_ils' => 20,
        ]))->assertCreated()
            ->assertJsonPath('data.service.type', 'product')
            ->assertJsonPath('data.service.duration_minutes', null)
            ->assertJsonPath('data.service.is_bookable', false)
            ->assertJsonPath('data.service.barbers', []);

        // Publishing a product does not require barbers.
        $this->patchJson("/api/v1/admin/services/{$product->json('data.service.id')}", ['status' => 'published'])
            ->assertOk()->assertJsonPath('data.service.status', 'published');

        // Turning an existing service into a product detaches barbers and clears duration.
        $existing = $this->postJson('/api/v1/admin/services', $this->payload([
            'slug' => 'to-product', 'status' => 'published',
        ]))->assertCreated();

        $this->patchJson("/api/v1/admin/services/{$existing->json('data.service.id')}", [
            'type' => 'product',
        ])->assertOk()
            ->assertJsonPath('data.service.type', 'product')
            ->assertJsonPath('data.service.duration_minutes', null)
            ->assertJsonPath('data.service.barbers', [])
            ->assertJsonPath('data.service.status', 'published')
            ->assertJsonPath('data.service.is_bookable', false);
    }

    public function test_admin_service_list_filters_and_sorting(): void
    {
        $this->freezeLocal('2026-12-22 09:00:00');
        $this->actingAsAdmin();

        $list = $this->getJson('/api/v1/admin/services')->assertOk();
        $list->assertJsonPath('meta.total', Service::query()->count());

        $this->getJson('/api/v1/admin/services?type=product')->assertOk()
            ->assertJsonCount(Service::query()->where('type', 'product')->count(), 'data');
        $this->getJson('/api/v1/admin/services?status=published')->assertOk()
            ->assertJsonCount(Service::query()->where('status', 'published')->count(), 'data');
        $this->getJson('/api/v1/admin/services?sort=price_asc')->assertOk()
            ->assertJsonPath('data.0.slug', 'beard-trim-shape');

        // Search by Arabic name.
        $this->getJson('/api/v1/admin/services?q='.urlencode('العريس'))->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.slug', 'groom-vip-package');
    }

    public function test_services_require_authentication_and_editor_access(): void
    {
        $this->getJson('/api/v1/admin/services')->assertUnauthorized()->assertJsonPath('error.code', 'UNAUTHENTICATED');

        $this->actingAsEditor();
        $this->getJson('/api/v1/admin/services')->assertOk();
        $this->postJson('/api/v1/admin/services', $this->payload(['slug' => 'editor-service']))
            ->assertCreated()
            ->assertJsonPath('data.service.status', 'draft');
    }
}
