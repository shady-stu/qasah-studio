<?php

namespace Tests\Feature;

use App\Models\Barber;
use App\Models\Branch;
use App\Models\Service;

class AdminBarberTest extends ApiTestCase
{
    private function ids(): array
    {
        return [
            'ramallah' => Branch::query()->where('slug', 'ramallah-main')->value('id'),
            'nablus' => Branch::query()->where('slug', 'nablus-rafidia')->value('id'),
            'classic' => Service::query()->where('slug', 'classic-haircut')->value('id'),
            'skin' => Service::query()->where('slug', 'skin-fade')->value('id'),
            'oil' => Service::query()->where('slug', 'argan-beard-oil')->value('id'),
        ];
    }

    private function payload(array $overrides = []): array
    {
        $ids = $this->ids();

        return array_merge([
            'branch_id' => $ids['ramallah'],
            'slug' => 'new-barber',
            'name_ar' => 'حلّاق جديد',
            'name_en' => 'New Barber',
            'title_ar' => 'حلّاق أول',
            'bio_ar' => 'خبرة عشر سنوات في القصّات الكلاسيكية.',
            'photo_media_id' => \App\Models\Media::query()->orderBy('id')->value('id'),
            'service_ids' => [$ids['classic'], $ids['skin']],
            'sort_order' => 5,
        ], $overrides);
    }

    public function test_admin_can_create_list_update_and_delete_barbers(): void
    {
        $this->actingAsAdmin();
        $ids = $this->ids();

        $create = $this->postJson('/api/v1/admin/barbers', $this->payload())->assertCreated();
        $create->assertJsonPath('data.barber.slug', 'new-barber')
            ->assertJsonPath('data.barber.name_ar', 'حلّاق جديد')
            ->assertJsonPath('data.barber.branch.slug', 'ramallah-main')
            ->assertJsonPath('data.barber.is_active', true)
            ->assertJsonPath('data.barber.photo.id', \App\Models\Media::query()->orderBy('id')->value('id'));
        $this->assertSame(['classic-haircut', 'skin-fade'], array_column($create->json('data.barber.services'), 'slug'));

        $barberId = $create->json('data.barber.id');

        // Duplicate slug.
        $this->postJson('/api/v1/admin/barbers', $this->payload(['name_ar' => 'آخر']))
            ->assertStatus(422)->assertJsonStructure(['errors' => ['slug']]);

        // Products cannot be assigned.
        $this->postJson('/api/v1/admin/barbers', $this->payload([
            'slug' => 'bad-product-barber',
            'service_ids' => [$ids['oil']],
        ]))->assertStatus(422)->assertJsonStructure(['errors' => ['service_ids.0']]);

        // Invalid branch/photo.
        $this->postJson('/api/v1/admin/barbers', $this->payload(['slug' => 'bad-branch', 'branch_id' => 999999]))
            ->assertStatus(422)->assertJsonStructure(['errors' => ['branch_id']]);

        // Filters.
        $this->getJson('/api/v1/admin/barbers')->assertOk()
            ->assertJsonPath('meta.total', 5); // 4 seeded + 1 new
        $this->getJson('/api/v1/admin/barbers?branch_id='.$ids['nablus'])->assertOk()
            ->assertJsonCount(2, 'data');
        $this->getJson('/api/v1/admin/barbers?service_id='.$ids['skin'])->assertOk()
            ->assertJsonCount(4, 'data'); // tariq, kareem, yousef + the new barber
        $this->getJson('/api/v1/admin/barbers?q='.urlencode('جديد'))->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $barberId);

        // Update: move branch and change services.
        $this->patchJson("/api/v1/admin/barbers/{$barberId}", [
            'branch_id' => $ids['nablus'],
            'service_ids' => [$ids['classic']],
            'is_active' => false,
        ])->assertOk()
            ->assertJsonPath('data.barber.branch.slug', 'nablus-rafidia')
            ->assertJsonPath('data.barber.is_active', false);
        $this->assertSame(['classic-haircut'], array_column(
            $this->getJson("/api/v1/admin/barbers/{$barberId}")->json('data.barber.services'),
            'slug'
        ));

        // Delete (no bookings).
        $this->deleteJson("/api/v1/admin/barbers/{$barberId}")->assertNoContent();
        $this->assertNull(Barber::query()->find($barberId));

        // Deleting a barber with bookings is blocked.
        // Freeze before the fixed 2026-12-23 booking slot so the test does
        // not become a time bomb once the real date passes it.
        $this->freezeLocal('2026-12-22 09:00:00');
        $tariq = Barber::query()->where('slug', 'tariq-al-khatib')->firstOrFail();
        $this->postJson('/api/v1/admin/bookings', [
            'branch_id' => $ids['ramallah'],
            'service_id' => $ids['classic'],
            'barber_id' => $tariq->id,
            'starts_at' => '2026-12-23T10:00:00+02:00',
            'customer_name' => 'ضيف',
            'customer_phone' => '0591234567',
        ])->assertCreated();
        $this->deleteJson("/api/v1/admin/barbers/{$tariq->id}")
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'DEPENDENCY_CONFLICT')
            ->assertJsonPath('error.details.reason', 'BARBER_IN_USE');
        $this->assertNotNull($tariq->fresh());
    }

    public function test_barbers_are_admin_only(): void
    {
        $this->actingAsEditor();
        $this->getJson('/api/v1/admin/barbers')->assertForbidden()->assertJsonPath('error.code', 'FORBIDDEN');

        $this->app['auth']->forgetGuards();
        $this->getJson('/api/v1/admin/barbers')->assertUnauthorized();
    }
}
