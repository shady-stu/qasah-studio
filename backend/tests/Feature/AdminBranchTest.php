<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Branch;
use App\Models\BranchHour;
use App\Models\SchedulePeriod;

class AdminBranchTest extends ApiTestCase
{
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'slug' => 'hebron-branch',
            'name_ar' => 'فرع الخليل',
            'name_en' => 'Hebron Branch',
            'city_ar' => 'الخليل',
            'city_en' => 'Hebron',
            'address_ar' => 'شارع عين سارة، الخليل',
            'phone' => '0593334444',
            'whatsapp' => '+970569333444',
            'email' => 'hebron@qasahstudio.ps',
            'photo_media_id' => \App\Models\Media::query()->orderBy('id')->value('id'),
            'slot_interval_minutes' => 30,
        ], $overrides);
    }

    public function test_admin_can_create_a_branch_with_default_working_hours(): void
    {
        $this->actingAsAdmin();
        $default = SchedulePeriod::query()->where('is_default', true)->firstOrFail();

        $create = $this->postJson('/api/v1/admin/branches', $this->payload())->assertCreated();

        $create->assertJsonPath('data.branch.slug', 'hebron-branch')
            ->assertJsonPath('data.branch.name_ar', 'فرع الخليل')
            ->assertJsonPath('data.branch.phone', '+970593334444')
            ->assertJsonPath('data.branch.whatsapp', '+970569333444')
            ->assertJsonPath('data.branch.slot_interval_minutes', 30)
            ->assertJsonPath('data.branch.is_active', true)
            ->assertJsonPath('data.branch.photo.id', \App\Models\Media::query()->orderBy('id')->value('id'));

        $branch = Branch::query()->where('slug', 'hebron-branch')->firstOrFail();

        // A full default weekly matrix is created.
        $this->assertSame(7, BranchHour::query()
            ->where('branch_id', $branch->id)
            ->where('schedule_period_id', $default->id)
            ->count());

        $friday = BranchHour::query()
            ->where('branch_id', $branch->id)
            ->where('schedule_period_id', $default->id)
            ->where('day_of_week', 5)
            ->firstOrFail();
        $this->assertSame('14:00:00', (string) $friday->opens_at);

        // Public list shows it.
        $this->getJson('/api/v1/branches')->assertOk()
            ->assertJsonFragment(['slug' => 'hebron-branch']);

        // Duplicate slug + validation failures.
        $this->postJson('/api/v1/admin/branches', $this->payload(['name_ar' => 'مكرر']))
            ->assertStatus(422)->assertJsonStructure(['errors' => ['slug']]);
        $this->postJson('/api/v1/admin/branches', ['slug' => 'bad-branch'])
            ->assertStatus(422)->assertJsonStructure(['errors' => ['name_ar', 'city_ar', 'address_ar', 'phone']]);
        $this->postJson('/api/v1/admin/branches', $this->payload(['slug' => 'bad-phone', 'phone' => '12345']))
            ->assertStatus(422)->assertJsonStructure(['errors' => ['phone']]);
        $this->postJson('/api/v1/admin/branches', $this->payload(['slug' => 'bad-interval', 'slot_interval_minutes' => 45]))
            ->assertStatus(422)->assertJsonStructure(['errors' => ['slot_interval_minutes']]);
        $this->postJson('/api/v1/admin/branches', $this->payload(['slug' => 'bad-map', 'map_url' => 'http://maps.example']))
            ->assertStatus(422)->assertJsonStructure(['errors' => ['map_url']]);
        $this->postJson('/api/v1/admin/branches', $this->payload(['slug' => 'bad-photo', 'photo_media_id' => 999999]))
            ->assertStatus(422)->assertJsonStructure(['errors' => ['photo_media_id']]);

        // Update partial.
        $this->patchJson("/api/v1/admin/branches/{$branch->id}", [
            'phone' => '0561234567',
            'whatsapp' => null,
            'is_active' => false,
            'slot_interval_minutes' => 15,
        ])->assertOk()
            ->assertJsonPath('data.branch.phone', '+970561234567')
            ->assertJsonPath('data.branch.whatsapp', null)
            ->assertJsonPath('data.branch.is_active', false)
            ->assertJsonPath('data.branch.slot_interval_minutes', 15);
    }

    public function test_branch_list_filters_and_counts(): void
    {
        $this->actingAsAdmin();

        $list = $this->getJson('/api/v1/admin/branches')->assertOk();
        $list->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.slug', 'ramallah-main')
            ->assertJsonPath('data.0.barbers_count', 2);

        $this->getJson('/api/v1/admin/branches?q='.urlencode('نابلس'))->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.slug', 'nablus-rafidia');

        $this->getJson('/api/v1/admin/branches?is_active=0')->assertOk()->assertJsonCount(0, 'data');

        // Deactivate one branch and filter.
        $nablus = Branch::query()->where('slug', 'nablus-rafidia')->firstOrFail();
        $this->patchJson("/api/v1/admin/branches/{$nablus->id}", ['is_active' => false])->assertOk();
        $this->getJson('/api/v1/admin/branches?is_active=0')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.slug', 'nablus-rafidia');
    }

    public function test_branches_in_use_cannot_be_deleted_and_editors_are_forbidden(): void
    {
        $this->actingAsAdmin();
        $ramallah = Branch::query()->where('slug', 'ramallah-main')->firstOrFail();

        $this->deleteJson("/api/v1/admin/branches/{$ramallah->id}")
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'DEPENDENCY_CONFLICT')
            ->assertJsonPath('error.details.reason', 'BRANCH_IN_USE');
        $this->assertNotNull($ramallah->fresh());

        // A brand-new, empty branch can be deleted.
        $new = Branch::query()->create([
            'slug' => 'temp-branch', 'name_ar' => 'مؤقت', 'city_ar' => 'رام الله',
            'address_ar' => 'عنوان', 'phone' => '+970591111111', 'is_active' => true,
        ]);
        $this->deleteJson("/api/v1/admin/branches/{$new->id}")->assertNoContent();
        $this->assertNull(Branch::query()->find($new->id));

        // Branch with bookings cannot be deleted either.
        $bookingBranch = Branch::query()->create([
            'slug' => 'booked-branch', 'name_ar' => 'محجوز', 'city_ar' => 'رام الله',
            'address_ar' => 'عنوان', 'phone' => '+970591111112', 'is_active' => true,
        ]);
        $service = \App\Models\Service::query()->where('slug', 'classic-haircut')->firstOrFail();
        $barber = \App\Models\Barber::query()->where('slug', 'tariq-al-khatib')->firstOrFail();
        Booking::query()->create([
            'reference' => 'QS-TEST-0001',
            'branch_id' => $bookingBranch->id,
            'service_id' => $service->id,
            'barber_id' => $barber->id,
            'booking_date' => '2026-12-23',
            'starts_at' => '2026-12-23 08:00:00',
            'ends_at' => '2026-12-23 08:30:00',
            'duration_minutes' => 30,
            'price_ils' => 40,
            'service_name_ar' => 'قصّة كلاسيكية',
            'branch_name_ar' => 'محجوز',
            'barber_name_ar' => 'طارق الخطيب',
            'customer_name' => 'عميل',
            'customer_phone' => '+970591111113',
            'status' => 'pending',
            'source' => 'admin',
            'locale' => 'ar',
        ]);
        $this->deleteJson("/api/v1/admin/branches/{$bookingBranch->id}")
            ->assertStatus(409)
            ->assertJsonPath('error.details.reason', 'BRANCH_IN_USE');

        $this->actingAsEditor();
        $this->getJson('/api/v1/admin/branches')->assertForbidden()->assertJsonPath('error.code', 'FORBIDDEN');
    }
}
