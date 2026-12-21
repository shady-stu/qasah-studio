<?php

namespace Tests\Feature;

use App\Enums\ContentStatus;
use App\Models\Barber;
use App\Models\BarberSchedule;
use App\Models\Branch;
use App\Models\BranchHour;
use App\Models\SchedulePeriod;
use App\Models\Service;
use Illuminate\Support\Facades\DB;

class BookingAvailabilityTest extends ApiTestCase
{
    private function ids(): array
    {
        return [
            'ramallah' => Branch::query()->where('slug', 'ramallah-main')->value('id'),
            'nablus' => Branch::query()->where('slug', 'nablus-rafidia')->value('id'),
            'classic' => Service::query()->where('slug', 'classic-haircut')->value('id'),
            'skin' => Service::query()->where('slug', 'skin-fade')->value('id'),
            'kids' => Service::query()->where('slug', 'kids-haircut')->value('id'),
            'oil' => Service::query()->where('slug', 'argan-beard-oil')->value('id'),
            'tariq' => Barber::query()->where('slug', 'tariq-al-khatib')->value('id'),
            'kareem' => Barber::query()->where('slug', 'kareem-mansour')->value('id'),
            'omar' => Barber::query()->where('slug', 'omar-darwish')->value('id'),
        ];
    }

    private function url(array $params): string
    {
        return '/api/v1/bookings/availability?'.http_build_query($params);
    }

    public function test_open_day_returns_slots_that_respect_break_and_notice(): void
    {
        $this->freezeLocal('2026-12-22 09:00:00');
        $ids = $this->ids();

        $response = $this->getJson($this->url([
            'branch_id' => $ids['ramallah'],
            'service_id' => $ids['classic'],
            'date' => '2026-12-23',
        ]))->assertOk();

        $response->assertJsonPath('success', true)
            ->assertJsonPath('data.day_status', 'open')
            ->assertJsonPath('data.message_code', 'OK')
            ->assertJsonPath('data.business_date', '2026-12-23')
            ->assertJsonPath('data.timezone', 'Asia/Hebron')
            ->assertJsonPath('data.branch.slug', 'ramallah-main')
            ->assertJsonPath('data.service.slug', 'classic-haircut')
            ->assertJsonPath('data.service.duration_minutes', 30)
            ->assertJsonPath('data.service.price_ils', '40.00')
            ->assertJsonPath('meta.window.min_date', '2026-12-22')
            ->assertJsonPath('meta.window.max_date', '2027-01-21')
            ->assertJsonPath('meta.window.min_notice_minutes', 60)
            ->assertJsonPath('meta.window.slot_interval_minutes', 30)
            ->assertJsonPath('meta.previous_date', '2026-12-22')
            ->assertJsonPath('meta.next_date', '2026-12-24');

        $slots = $response->json('data.slots');
        $this->assertNotEmpty($slots);
        $this->assertStringStartsWith('2026-12-23T10:00:00', $slots[0]['starts_at_local']);
        $this->assertSame([$ids['tariq'], $ids['kareem']], $slots[0]['barber_ids']);
        $this->assertSame($ids['tariq'], $slots[0]['first_available_barber_id']);
        $this->assertStringEndsWith('Z', $slots[0]['starts_at']);

        $locals = array_column($slots, 'starts_at_local');
        $last = end($locals);
        $this->assertStringStartsWith('2026-12-23T21:30:00', $last);

        foreach ($locals as $local) {
            $minutes = (int) substr($local, 11, 2) * 60 + (int) substr($local, 14, 2);
            // 14:00–15:00 is the seeded barber break for every working day.
            $this->assertFalse($minutes >= 14 * 60 && $minutes < 15 * 60, "Slot {$local} overlaps the barber break.");
        }
    }

    public function test_slots_earlier_than_minimum_notice_are_excluded(): void
    {
        $this->freezeLocal('2026-12-22 09:30:00');
        $ids = $this->ids();

        $sameDay = $this->getJson($this->url([
            'branch_id' => $ids['ramallah'],
            'service_id' => $ids['classic'],
            'date' => '2026-12-22',
        ]))->assertOk();

        $this->assertStringStartsWith('2026-12-22T10:30:00', $sameDay->json('data.slots.0.starts_at_local'));
    }

    public function test_day_is_fully_booked_when_no_slot_remains_today(): void
    {
        $this->freezeLocal('2026-12-22 21:30:00');
        $ids = $this->ids();

        $this->getJson($this->url([
            'branch_id' => $ids['ramallah'],
            'service_id' => $ids['classic'],
            'date' => '2026-12-22',
        ]))->assertOk()
            ->assertJsonPath('data.day_status', 'fully_booked')
            ->assertJsonPath('data.message_code', 'FULLY_BOOKED')
            ->assertJsonCount(0, 'data.slots');
    }

    public function test_closed_branch_day_is_reported(): void
    {
        $this->freezeLocal('2026-12-22 09:00:00');
        $ids = $this->ids();
        $default = SchedulePeriod::query()->where('is_default', true)->firstOrFail();

        BranchHour::query()
            ->where('branch_id', $ids['ramallah'])
            ->where('schedule_period_id', $default->id)
            ->where('day_of_week', 5) // Friday
            ->update(['is_closed' => true, 'opens_at' => null, 'closes_at' => null]);

        $this->getJson($this->url([
            'branch_id' => $ids['ramallah'],
            'service_id' => $ids['classic'],
            'date' => '2026-12-25',
        ]))->assertOk()
            ->assertJsonPath('data.day_status', 'closed')
            ->assertJsonPath('data.message_code', 'BRANCH_CLOSED')
            ->assertJsonCount(0, 'data.slots');
    }

    public function test_dates_outside_booking_window_are_rejected_gracefully(): void
    {
        $this->freezeLocal('2026-12-22 09:00:00');
        $ids = $this->ids();

        $this->getJson($this->url([
            'branch_id' => $ids['ramallah'],
            'service_id' => $ids['classic'],
            'date' => '2027-02-01',
        ]))->assertOk()
            ->assertJsonPath('data.day_status', 'outside_window')
            ->assertJsonPath('data.message_code', 'OUTSIDE_BOOKING_WINDOW');

        $this->getJson($this->url([
            'branch_id' => $ids['ramallah'],
            'service_id' => $ids['classic'],
            'date' => '2026-12-21',
        ]))->assertOk()
            ->assertJsonPath('data.day_status', 'outside_window');

        // The last day inside the window still works.
        $this->getJson($this->url([
            'branch_id' => $ids['ramallah'],
            'service_id' => $ids['classic'],
            'date' => '2027-01-21',
        ]))->assertOk()->assertJsonPath('data.day_status', 'open');
    }

    public function test_service_without_eligible_barbers_reports_no_barbers(): void
    {
        $this->freezeLocal('2026-12-22 09:00:00');
        $ids = $this->ids();

        // Kids haircut is only offered by Yousef at Nablus.
        $this->getJson($this->url([
            'branch_id' => $ids['ramallah'],
            'service_id' => $ids['kids'],
            'date' => '2026-12-23',
        ]))->assertOk()
            ->assertJsonPath('data.day_status', 'no_barbers')
            ->assertJsonPath('data.message_code', 'NO_ELIGIBLE_BARBERS');

        // At Nablus only Yousef is eligible.
        $nablus = $this->getJson($this->url([
            'branch_id' => $ids['nablus'],
            'service_id' => $ids['kids'],
            'date' => '2026-12-23',
        ]))->assertOk()->assertJsonPath('data.day_status', 'open');
        $this->assertSame([Barber::query()->where('slug', 'yousef-nasser')->value('id')], $nablus->json('data.slots.0.barber_ids'));

        // Skin fade at Nablus is only offered by Yousef (not Omar).
        $skin = $this->getJson($this->url([
            'branch_id' => $ids['nablus'],
            'service_id' => $ids['skin'],
            'date' => '2026-12-23',
        ]))->assertOk();
        $this->assertSame([Barber::query()->where('slug', 'yousef-nasser')->value('id')], $skin->json('data.slots.0.barber_ids'));
    }

    public function test_barber_day_off_removes_only_that_barber(): void
    {
        $this->freezeLocal('2026-12-22 09:00:00');
        $ids = $this->ids();
        $default = SchedulePeriod::query()->where('is_default', true)->firstOrFail();
        $date = '2026-12-23'; // Wednesday
        $dow = 3;

        BarberSchedule::query()->updateOrCreate(
            ['barber_id' => $ids['tariq'], 'schedule_period_id' => $default->id, 'day_of_week' => $dow],
            ['is_day_off' => true, 'starts_at' => null, 'ends_at' => null, 'spans_next_day' => false, 'break_start' => null, 'break_end' => null]
        );

        $all = $this->getJson($this->url([
            'branch_id' => $ids['ramallah'],
            'service_id' => $ids['classic'],
            'date' => $date,
        ]))->assertOk()->assertJsonPath('data.day_status', 'open');

        $this->assertSame([$ids['kareem']], $all->json('data.slots.0.barber_ids'));

        $this->getJson($this->url([
            'branch_id' => $ids['ramallah'],
            'service_id' => $ids['classic'],
            'date' => $date,
            'barber_id' => $ids['tariq'],
        ]))->assertOk()
            ->assertJsonPath('data.day_status', 'no_barbers')
            ->assertJsonPath('data.message_code', 'BARBER_DAY_OFF');

        // Taking Kareem off too makes the whole day unavailable.
        BarberSchedule::query()->updateOrCreate(
            ['barber_id' => $ids['kareem'], 'schedule_period_id' => $default->id, 'day_of_week' => $dow],
            ['is_day_off' => true, 'starts_at' => null, 'ends_at' => null, 'spans_next_day' => false, 'break_start' => null, 'break_end' => null]
        );

        $this->getJson($this->url([
            'branch_id' => $ids['ramallah'],
            'service_id' => $ids['classic'],
            'date' => $date,
        ]))->assertOk()
            ->assertJsonPath('data.day_status', 'no_barbers')
            ->assertJsonPath('data.message_code', 'BARBER_DAY_OFF');
    }

    public function test_booked_slots_disappear_from_availability(): void
    {
        $this->freezeLocal('2026-12-22 09:00:00');
        $ids = $this->ids();
        $startsAt = '2026-12-23T10:00:00+02:00';

        $this->postJson('/api/v1/bookings', [
            'branch_id' => $ids['ramallah'],
            'service_id' => $ids['classic'],
            'barber_id' => $ids['tariq'],
            'starts_at' => $startsAt,
            'customer_name' => 'أحمد خليل',
            'customer_phone' => '0591234567',
        ])->assertCreated();

        $all = $this->getJson($this->url([
            'branch_id' => $ids['ramallah'],
            'service_id' => $ids['classic'],
            'date' => '2026-12-23',
        ]))->assertOk();

        $first = $all->json('data.slots.0');
        $this->assertStringStartsWith('2026-12-23T10:00:00', $first['starts_at_local']);
        $this->assertSame([$ids['kareem']], $first['barber_ids']);
        $this->assertSame($ids['kareem'], $first['first_available_barber_id']);

        // A 40-minute skin fade at 10:00 would overlap the 30-minute booking.
        $this->postJson('/api/v1/bookings', [
            'branch_id' => $ids['ramallah'],
            'service_id' => $ids['skin'],
            'barber_id' => $ids['tariq'],
            'starts_at' => $startsAt,
            'customer_name' => 'أحمد خليل',
            'customer_phone' => '0591234567',
        ])->assertStatus(409)->assertJsonPath('error.code', 'SLOT_UNAVAILABLE');

        // Requesting Tariq for 10:00 classic leaves no slot for him.
        $tariq = $this->getJson($this->url([
            'branch_id' => $ids['ramallah'],
            'service_id' => $ids['classic'],
            'date' => '2026-12-23',
            'barber_id' => $ids['tariq'],
        ]))->assertOk();
        $this->assertNotContains('2026-12-23T10:00:00+02:00', array_column($tariq->json('data.slots'), 'starts_at_local'));
    }

    public function test_ramadan_overnight_slots_span_past_midnight(): void
    {
        $this->freezeLocal('2027-02-10 12:00:00');
        $ids = $this->ids();

        $response = $this->getJson($this->url([
            'branch_id' => $ids['ramallah'],
            'service_id' => $ids['classic'],
            'date' => '2027-02-11',
        ]))->assertOk()->assertJsonPath('data.day_status', 'open');

        $slots = $response->json('data.slots');
        $first = $slots[0];
        $last = $slots[count($slots) - 1];

        $this->assertStringStartsWith('2027-02-11T16:00:00', $first['starts_at_local']);
        $this->assertStringStartsWith('2027-02-12T00:00:00', $last['starts_at_local']);
        $this->assertStringStartsWith('2027-02-12T00:30:00', $last['ends_at_local']);
        $this->assertSame('2027-02-11 14:00:00', \Carbon\CarbonImmutable::parse($first['starts_at'])->utc()->format('Y-m-d H:i:s'));
    }

    public function test_eid_hours_are_applied(): void
    {
        $this->freezeLocal('2027-03-10 09:00:00');
        $ids = $this->ids();

        $response = $this->getJson($this->url([
            'branch_id' => $ids['ramallah'],
            'service_id' => $ids['classic'],
            'date' => '2027-03-10',
        ]))->assertOk()->assertJsonPath('data.day_status', 'open');

        $slots = $response->json('data.slots');
        $this->assertStringStartsWith('2027-03-10T10:00:00', $slots[0]['starts_at_local']);
        $last = $slots[count($slots) - 1];
        $this->assertStringStartsWith('2027-03-10T22:30:00', $last['starts_at_local']);
    }

    public function test_availability_validates_inputs(): void
    {
        $this->freezeLocal('2026-12-22 09:00:00');
        $ids = $this->ids();

        $this->getJson('/api/v1/bookings/availability')
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR')
            ->assertJsonStructure(['errors' => ['branch_id', 'service_id', 'date']]);

        // Product is not bookable online.
        $this->getJson($this->url([
            'branch_id' => $ids['ramallah'],
            'service_id' => $ids['oil'],
            'date' => '2026-12-23',
        ]))->assertStatus(422)->assertJsonStructure(['errors' => ['service_id']]);

        // Draft service is not bookable online.
        Service::query()->whereKey($ids['classic'])->update(['status' => ContentStatus::Draft->value, 'published_at' => null]);
        $this->getJson($this->url([
            'branch_id' => $ids['ramallah'],
            'service_id' => $ids['classic'],
            'date' => '2026-12-23',
        ]))->assertStatus(422)->assertJsonStructure(['errors' => ['service_id']]);

        // Invalid calendar date.
        $this->getJson($this->url([
            'branch_id' => $ids['ramallah'],
            'service_id' => $ids['skin'],
            'date' => '2026-02-31',
        ]))->assertStatus(422)->assertJsonStructure(['errors' => ['date']]);

        // Barber from another branch is not eligible.
        $this->getJson($this->url([
            'branch_id' => $ids['ramallah'],
            'service_id' => $ids['skin'],
            'date' => '2026-12-23',
            'barber_id' => $ids['omar'],
        ]))->assertStatus(422)->assertJsonStructure(['errors' => ['barber_id']]);

        // Inactive branch.
        DB::table('branches')->where('id', $ids['nablus'])->update(['is_active' => false]);
        $this->getJson($this->url([
            'branch_id' => $ids['nablus'],
            'service_id' => $ids['classic'],
            'date' => '2026-12-23',
        ]))->assertStatus(422)->assertJsonStructure(['errors' => ['branch_id']]);
    }

    public function test_availability_is_rate_limited(): void
    {
        $this->freezeLocal('2026-12-22 09:00:00');
        $ids = $this->ids();
        $url = $this->url([
            'branch_id' => $ids['ramallah'],
            'service_id' => $ids['classic'],
            'date' => '2026-12-23',
        ]);

        for ($i = 0; $i < 60; $i++) {
            $this->getJson($url)->assertOk();
        }

        $this->getJson($url)
            ->assertStatus(429)
            ->assertJsonPath('error.code', 'RATE_LIMITED')
            ->assertHeader('Retry-After');
    }
}
