<?php

namespace Tests\Feature;

use App\Models\Barber;
use App\Models\BarberSchedule;
use App\Models\Branch;
use App\Models\BranchHour;
use App\Models\SchedulePeriod;

class AdminScheduleTest extends ApiTestCase
{
    public function test_admin_lists_periods_with_statuses(): void
    {
        $this->freezeLocal('2026-12-22 09:00:00');
        $this->actingAsAdmin();

        $list = $this->getJson('/api/v1/admin/schedule-periods')->assertOk();
        $list->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.slug', 'regular')
            ->assertJsonPath('data.0.is_default', true)
            ->assertJsonPath('data.0.status', 'default')
            ->assertJsonPath('data.0.starts_on', null)
            ->assertJsonPath('data.0.branch_hours_count', 14); // 2 branches × 7 days

        $bySlug = collect($list->json('data'))->keyBy('slug');
        $this->assertSame('upcoming', $bySlug['ramadan-1448']['status']);
        $this->assertSame('2027-02-08', $bySlug['ramadan-1448']['starts_on']);
        $this->assertSame('2027-03-09', $bySlug['ramadan-1448']['ends_on']);
        $this->assertSame('eid-al-fitr-1448', $bySlug['eid-al-fitr-1448']['slug']);

        $this->getJson('/api/v1/admin/schedule-periods/'.$bySlug['ramadan-1448']['id'])->assertOk()
            ->assertJsonPath('data.period.slug', 'ramadan-1448');

        // During Ramadan the period becomes active.
        $this->freezeLocal('2027-02-15 12:00:00');
        $this->assertSame('active', collect($this->getJson('/api/v1/admin/schedule-periods')->json('data'))
            ->firstWhere('slug', 'ramadan-1448')['status']);
    }

    public function test_admin_can_create_update_and_delete_periods(): void
    {
        $this->freezeLocal('2026-12-22 09:00:00');
        $this->actingAsAdmin();

        $create = $this->postJson('/api/v1/admin/schedule-periods', [
            'slug' => 'spring-hours',
            'name_ar' => 'ساعات الربيع',
            'name_en' => 'Spring Hours',
            'starts_on' => '2027-04-01',
            'ends_on' => '2027-04-10',
            'priority' => 5,
        ])->assertCreated();

        $create->assertJsonPath('data.period.slug', 'spring-hours')
            ->assertJsonPath('data.period.is_default', false)
            ->assertJsonPath('data.period.status', 'upcoming')
            ->assertJsonPath('data.period.priority', 5);

        $id = $create->json('data.period.id');

        // Overlap with an existing active period is rejected.
        $this->postJson('/api/v1/admin/schedule-periods', [
            'slug' => 'ramadan-overlap',
            'name_ar' => 'تداخل',
            'starts_on' => '2027-03-01',
            'ends_on' => '2027-03-15',
        ])->assertStatus(422)->assertJsonStructure(['errors' => ['starts_on']]);

        // End before start.
        $this->postJson('/api/v1/admin/schedule-periods', [
            'slug' => 'bad-range',
            'name_ar' => 'نطاق خاطئ',
            'starts_on' => '2027-05-10',
            'ends_on' => '2027-05-01',
        ])->assertStatus(422)->assertJsonStructure(['errors' => ['ends_on']]);

        // is_default cannot be set via API.
        $this->postJson('/api/v1/admin/schedule-periods', [
            'slug' => 'imposter',
            'name_ar' => 'افتراضي',
            'starts_on' => '2027-06-01',
            'ends_on' => '2027-06-10',
            'is_default' => true,
        ])->assertStatus(422)->assertJsonStructure(['errors' => ['is_default']]);

        // Update.
        $this->patchJson("/api/v1/admin/schedule-periods/{$id}", [
            'name_ar' => 'ساعات نيسان',
            'ends_on' => '2027-04-20',
            'is_active' => false,
        ])->assertOk()
            ->assertJsonPath('data.period.name_ar', 'ساعات نيسان')
            ->assertJsonPath('data.period.ends_on', '2027-04-20')
            ->assertJsonPath('data.period.status', 'inactive');

        // Non-conflicting update while active works.
        $this->patchJson("/api/v1/admin/schedule-periods/{$id}", ['is_active' => true])
            ->assertOk()->assertJsonPath('data.period.status', 'upcoming');

        // Delete.
        $this->deleteJson("/api/v1/admin/schedule-periods/{$id}")->assertNoContent();
        $this->assertNull(SchedulePeriod::query()->find($id));
    }

    public function test_default_period_is_protected(): void
    {
        $this->actingAsAdmin();
        $default = SchedulePeriod::query()->where('is_default', true)->firstOrFail();

        $this->deleteJson("/api/v1/admin/schedule-periods/{$default->id}")
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'DEFAULT_PERIOD_PROTECTED');

        // Name can change, slug/dates/active cannot.
        $this->patchJson("/api/v1/admin/schedule-periods/{$default->id}", ['name_ar' => 'الساعات الأساسية'])
            ->assertOk()->assertJsonPath('data.period.name_ar', 'الساعات الأساسية');

        $this->patchJson("/api/v1/admin/schedule-periods/{$default->id}", ['slug' => 'base'])
            ->assertStatus(422)->assertJsonStructure(['errors' => ['slug']]);
        $this->patchJson("/api/v1/admin/schedule-periods/{$default->id}", ['starts_on' => '2027-01-01'])
            ->assertStatus(422)->assertJsonStructure(['errors' => ['starts_on']]);
        $this->patchJson("/api/v1/admin/schedule-periods/{$default->id}", ['is_active' => false])
            ->assertStatus(422)->assertJsonStructure(['errors' => ['is_active']]);

        $this->assertTrue($default->fresh()->is_default);
        $this->assertTrue((bool) $default->fresh()->is_active);
    }

    public function test_branch_hours_matrix_read_and_update(): void
    {
        $this->actingAsAdmin();
        $default = SchedulePeriod::query()->where('is_default', true)->firstOrFail();
        $branch = Branch::query()->where('slug', 'ramallah-main')->firstOrFail();

        $read = $this->getJson("/api/v1/admin/schedule-periods/{$default->id}/branch-hours?branch_id={$branch->id}")
            ->assertOk();
        $read->assertJsonPath('data.branch.slug', 'ramallah-main')
            ->assertJsonPath('data.period.slug', 'regular');
        $days = $read->json('data.days');
        $this->assertCount(7, $days);
        $this->assertSame(0, $days[0]['day_of_week']);
        $this->assertSame('10:00', substr($days[0]['opens_at'], 0, 5));
        $this->assertSame('14:00', substr($days[5]['opens_at'], 0, 5));

        // Friday closed, Sunday extended.
        $days[5] = ['day_of_week' => 5, 'is_closed' => true, 'opens_at' => null, 'closes_at' => null];
        $days[0] = ['day_of_week' => 0, 'is_closed' => false, 'opens_at' => '12:00', 'closes_at' => '23:00'];

        $this->putJson("/api/v1/admin/schedule-periods/{$default->id}/branch-hours/{$branch->id}", [
            'days' => $days,
        ])->assertOk()->assertJsonPath('data.days.5.is_closed', true);

        $friday = BranchHour::query()
            ->where('branch_id', $branch->id)
            ->where('schedule_period_id', $default->id)
            ->where('day_of_week', 5)->firstOrFail();
        $this->assertTrue((bool) $friday->is_closed);
        $this->assertNull($friday->opens_at);

        $sunday = BranchHour::query()
            ->where('branch_id', $branch->id)
            ->where('schedule_period_id', $default->id)
            ->where('day_of_week', 0)->firstOrFail();
        $this->assertSame('12:00:00', (string) $sunday->opens_at);

        // Validation: exactly 7 days.
        $this->putJson("/api/v1/admin/schedule-periods/{$default->id}/branch-hours/{$branch->id}", [
            'days' => array_slice($days, 0, 6),
        ])->assertStatus(422)->assertJsonStructure(['errors' => ['days']]);

        // Closed days cannot carry times.
        $bad = $days;
        $bad[5] = ['day_of_week' => 5, 'is_closed' => true, 'opens_at' => '10:00', 'closes_at' => '14:00'];
        $this->putJson("/api/v1/admin/schedule-periods/{$default->id}/branch-hours/{$branch->id}", ['days' => $bad])
            ->assertStatus(422)->assertJsonStructure(['errors' => ['days.5.opens_at']]);

        // Close must be after open.
        $bad = $days;
        $bad[0] = ['day_of_week' => 0, 'is_closed' => false, 'opens_at' => '20:00', 'closes_at' => '18:00'];
        $this->putJson("/api/v1/admin/schedule-periods/{$default->id}/branch-hours/{$branch->id}", ['days' => $bad])
            ->assertStatus(422)->assertJsonStructure(['errors' => ['days.0.closes_at']]);

        // Overnight flags must match the range.
        $bad = $days;
        $bad[0] = ['day_of_week' => 0, 'is_closed' => false, 'opens_at' => '16:00', 'closes_at' => '00:30', 'spans_next_day' => true];
        $this->putJson("/api/v1/admin/schedule-periods/{$default->id}/branch-hours/{$branch->id}", ['days' => $bad])
            ->assertOk();

        $bad[0] = ['day_of_week' => 0, 'is_closed' => false, 'opens_at' => '16:00', 'closes_at' => '00:30', 'spans_next_day' => false];
        $this->putJson("/api/v1/admin/schedule-periods/{$default->id}/branch-hours/{$branch->id}", ['days' => $bad])
            ->assertStatus(422)->assertJsonStructure(['errors' => ['days.0.closes_at']]);
    }

    public function test_barber_schedule_overrides_and_day_off(): void
    {
        $this->actingAsAdmin();
        $default = SchedulePeriod::query()->where('is_default', true)->firstOrFail();
        $barber = Barber::query()->where('slug', 'tariq-al-khatib')->firstOrFail();

        $read = $this->getJson("/api/v1/admin/schedule-periods/{$default->id}/barbers/{$barber->id}/schedule")
            ->assertOk();
        $read->assertJsonPath('data.barber.slug', 'tariq-al-khatib');
        $days = $read->json('data.days');
        $this->assertCount(7, $days);

        // Seeded breaks are stored as overrides; clear them to check the inherit view.
        BarberSchedule::query()
            ->where('barber_id', $barber->id)
            ->where('schedule_period_id', $default->id)
            ->delete();

        $days = $this->getJson("/api/v1/admin/schedule-periods/{$default->id}/barbers/{$barber->id}/schedule")
            ->assertOk()->json('data.days');
        foreach ($days as $day) {
            $this->assertTrue($day['inherit']);
        }
        $this->assertSame(0, BarberSchedule::query()
            ->where('barber_id', $barber->id)
            ->where('schedule_period_id', $default->id)
            ->count());

        // Sunday custom shift, Monday day off, rest inherit.
        $payload = [];
        for ($dow = 0; $dow < 7; $dow++) {
            $payload[] = match ($dow) {
                0 => [
                    'day_of_week' => 0, 'inherit' => false, 'is_day_off' => false,
                    'starts_at' => '12:00', 'ends_at' => '20:00',
                    'break_start' => '15:00', 'break_end' => '16:00', 'spans_next_day' => false,
                ],
                1 => ['day_of_week' => 1, 'inherit' => false, 'is_day_off' => true],
                default => ['day_of_week' => $dow, 'inherit' => true],
            };
        }

        $this->putJson("/api/v1/admin/schedule-periods/{$default->id}/barbers/{$barber->id}/schedule", [
            'days' => $payload,
        ])->assertOk();

        $this->assertSame(2, BarberSchedule::query()
            ->where('barber_id', $barber->id)
            ->where('schedule_period_id', $default->id)
            ->count());

        $sunday = BarberSchedule::query()
            ->where('barber_id', $barber->id)
            ->where('schedule_period_id', $default->id)
            ->where('day_of_week', 0)->firstOrFail();
        $this->assertSame('12:00:00', (string) $sunday->starts_at);
        $this->assertSame('15:00:00', (string) $sunday->break_start);

        $monday = BarberSchedule::query()
            ->where('barber_id', $barber->id)
            ->where('schedule_period_id', $default->id)
            ->where('day_of_week', 1)->firstOrFail();
        $this->assertTrue((bool) $monday->is_day_off);

        // Shifts must overlap branch hours: Friday branch opens at 14:00.
        $bad = $payload;
        $bad[5] = [
            'day_of_week' => 5, 'inherit' => false, 'is_day_off' => false,
            'starts_at' => '08:00', 'ends_at' => '10:00', 'spans_next_day' => false,
        ];
        $this->putJson("/api/v1/admin/schedule-periods/{$default->id}/barbers/{$barber->id}/schedule", ['days' => $bad])
            ->assertStatus(422)->assertJsonStructure(['errors' => ['days.5.starts_at']]);

        // Incomplete break rejected.
        $bad = $payload;
        $bad[0]['break_end'] = null;
        $this->putJson("/api/v1/admin/schedule-periods/{$default->id}/barbers/{$barber->id}/schedule", ['days' => $bad])
            ->assertStatus(422)->assertJsonStructure(['errors' => ['days.0.break_start']]);

        // Switching back to inherit removes the override rows.
        $inheritAll = array_map(fn ($dow) => ['day_of_week' => $dow, 'inherit' => true], range(0, 6));
        $this->putJson("/api/v1/admin/schedule-periods/{$default->id}/barbers/{$barber->id}/schedule", [
            'days' => $inheritAll,
        ])->assertOk();
        $this->assertSame(0, BarberSchedule::query()
            ->where('barber_id', $barber->id)
            ->where('schedule_period_id', $default->id)
            ->count());
    }

    public function test_schedule_management_is_admin_only(): void
    {
        $this->actingAsEditor();
        $this->getJson('/api/v1/admin/schedule-periods')->assertForbidden()->assertJsonPath('error.code', 'FORBIDDEN');
        $this->getJson('/api/v1/admin/branches')->assertForbidden();
    }
}
