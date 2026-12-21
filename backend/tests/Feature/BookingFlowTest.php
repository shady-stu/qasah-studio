<?php

namespace Tests\Feature;

use App\Models\Barber;
use App\Models\BarberSchedule;
use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Branch;
use App\Models\BranchHour;
use App\Models\SchedulePeriod;
use App\Models\Service;
use Illuminate\Support\Facades\DB;

class BookingFlowTest extends ApiTestCase
{
    private function ids(): array
    {
        return [
            'ramallah' => Branch::query()->where('slug', 'ramallah-main')->value('id'),
            'nablus' => Branch::query()->where('slug', 'nablus-rafidia')->value('id'),
            'classic' => Service::query()->where('slug', 'classic-haircut')->value('id'),
            'skin' => Service::query()->where('slug', 'skin-fade')->value('id'),
            'oil' => Service::query()->where('slug', 'argan-beard-oil')->value('id'),
            'tariq' => Barber::query()->where('slug', 'tariq-al-khatib')->value('id'),
            'kareem' => Barber::query()->where('slug', 'kareem-mansour')->value('id'),
            'omar' => Barber::query()->where('slug', 'omar-darwish')->value('id'),
        ];
    }

    private function payload(array $overrides = []): array
    {
        $ids = $this->ids();

        return array_merge([
            'branch_id' => $ids['ramallah'],
            'service_id' => $ids['classic'],
            'starts_at' => '2026-12-23T10:00:00+02:00',
            'customer_name' => 'أحمد خليل',
            'customer_phone' => '0591234567',
            'customer_email' => 'ahmad@example.com',
            'notes' => 'يفضّل قصّة قصيرة',
            'locale' => 'ar',
        ], $overrides);
    }

    public function test_guest_booking_is_created_as_pending_with_auto_assigned_barber_and_lookup_works(): void
    {
        $this->freezeLocal('2026-12-22 09:00:00');
        $ids = $this->ids();

        $response = $this->postJson('/api/v1/bookings', $this->payload())->assertCreated();

        $response->assertJsonPath('success', true)
            ->assertJsonPath('data.booking.status', 'pending')
            ->assertJsonPath('data.booking.barber.slug', 'tariq-al-khatib')
            ->assertJsonPath('data.booking.branch.slug', 'ramallah-main')
            ->assertJsonPath('data.booking.service.slug', 'classic-haircut')
            ->assertJsonPath('data.booking.booking_date', '2026-12-23')
            ->assertJsonPath('data.booking.starts_at_local', '2026-12-23T10:00:00+02:00')
            ->assertJsonPath('data.booking.ends_at_local', '2026-12-23T10:30:00+02:00')
            ->assertJsonPath('data.booking.starts_at', '2026-12-23T08:00:00Z')
            ->assertJsonPath('data.booking.duration_minutes', 30)
            ->assertJsonPath('data.booking.price_ils', '40.00')
            ->assertJsonPath('data.booking.customer.phone', '+970591234567')
            ->assertJsonPath('data.booking.customer.name', 'أحمد خليل');

        $reference = $response->json('data.booking.reference');
        $this->assertMatchesRegularExpression('/^QS-[ABCDEFGHJKLMNPQRSTUVWXYZ23456789]{4}-[ABCDEFGHJKLMNPQRSTUVWXYZ23456789]{4}$/', $reference);
        $response->assertHeader('Location', '/api/v1/bookings/'.$reference);

        $booking = Booking::query()->where('reference', $reference)->firstOrFail();
        $this->assertSame('pending', $booking->status->value);
        $this->assertSame('web', $booking->source->value);
        $this->assertSame($ids['tariq'], $booking->barber_id);
        $this->assertSame('+970591234567', $booking->customer_phone);
        $this->assertSame('2026-12-23', $booking->booking_date->format('Y-m-d'));
        $this->assertNull($booking->confirmed_at);
        $this->assertNull($booking->created_by);
        $this->assertSame('ar', $booking->locale);

        // 30-minute booking holds six 5-minute slot locks (08:00–08:25 UTC).
        $slots = BookingSlot::query()->where('booking_id', $booking->id)->orderBy('slot_at')->pluck('slot_at')->all();
        $this->assertCount(6, $slots);
        $this->assertSame('2026-12-23 08:00:00', (string) $slots[0]);
        $this->assertSame($ids['tariq'], (int) BookingSlot::query()->where('booking_id', $booking->id)->value('barber_id'));

        // Lookup accepts any casing and masks personal data.
        $lookup = $this->getJson('/api/v1/bookings/'.strtolower($reference))->assertOk();
        $lookup->assertJsonPath('data.reference', $reference)
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.customer.name', 'أحمد خ.')
            ->assertJsonPath('data.customer.phone', '+97059*****67')
            ->assertJsonPath('data.booking_date', '2026-12-23')
            ->assertJsonPath('data.starts_at_local', '2026-12-23T10:00:00+02:00')
            ->assertJsonPath('data.ends_at_local', '2026-12-23T10:30:00+02:00')
            ->assertJsonPath('data.barber.slug', 'tariq-al-khatib')
            ->assertJsonPath('data.branch.slug', 'ramallah-main')
            ->assertJsonMissingPath('data.customer_email')
            ->assertJsonMissingPath('data.customer.phone_full');

        $this->assertStringNotContainsString('0591234567', $lookup->getContent());
        $this->assertStringNotContainsString('ahmad@example.com', $lookup->getContent());
    }

    public function test_requested_barber_is_honoured_and_first_available_used_for_following_bookings(): void
    {
        $this->freezeLocal('2026-12-22 09:00:00');
        $ids = $this->ids();

        // Preferred barber first.
        $this->postJson('/api/v1/bookings', $this->payload([
            'barber_id' => $ids['kareem'],
            'customer_name' => 'سامي النابلسي',
            'customer_phone' => '0569876543',
        ]))->assertCreated()->assertJsonPath('data.booking.barber.slug', 'kareem-mansour');

        // Auto-assignment skips Kareem and picks Tariq (first available by sort order).
        $auto = $this->postJson('/api/v1/bookings', $this->payload([
            'customer_name' => 'ليلى حسن',
            'customer_phone' => '+970599876543',
        ]))->assertCreated();
        $auto->assertJsonPath('data.booking.barber.slug', 'tariq-al-khatib')
            ->assertJsonPath('data.booking.customer.phone', '+970599876543');

        // Kareem is busy at 10:00 → 409 race/conflict.
        $this->postJson('/api/v1/bookings', $this->payload([
            'barber_id' => $ids['kareem'],
            'customer_name' => 'محمد علي',
            'customer_phone' => '00970591112233',
        ]))->assertStatus(409)
            ->assertJsonPath('success', false)
            ->assertJsonPath('error.code', 'SLOT_UNAVAILABLE');

        // Both barbers busy at 10:00 → deterministic SLOT_NOT_BOOKABLE(barber reasons fallback SLOT_TAKEN).
        $blocked = $this->postJson('/api/v1/bookings', $this->payload([
            'customer_name' => 'محمد علي',
            'customer_phone' => '00970591112233',
        ]))->assertStatus(422)->assertJsonPath('error.code', 'SLOT_NOT_BOOKABLE');
        $this->assertSame('SLOT_TAKEN', $blocked->json('error.details.reason'));

        $this->assertSame(2, Booking::query()->count());
        $this->assertSame(12, BookingSlot::query()->count());

        // Another time slot on the same day still succeeds.
        $this->postJson('/api/v1/bookings', $this->payload([
            'starts_at' => '2026-12-23T10:30:00+02:00',
            'customer_name' => 'محمد علي',
            'customer_phone' => '00970591112233',
        ]))->assertCreated()->assertJsonPath('data.booking.barber.slug', 'tariq-al-khatib');
    }

    public function test_deterministic_booking_failures_return_422_with_reasons(): void
    {
        $this->freezeLocal('2026-12-22 09:00:00');
        $ids = $this->ids();

        $cases = [
            'OFF_GRID' => ['starts_at' => '2026-12-23T10:10:00+02:00'],
            'OUTSIDE_SHIFT' => ['starts_at' => '2026-12-23T21:45:00+02:00'],
            'INSIDE_BREAK' => ['starts_at' => '2026-12-23T14:00:00+02:00'],
            'OUTSIDE_BOOKING_WINDOW' => ['starts_at' => '2027-02-01T10:00:00+02:00'],
            'SERVICE_NOT_BOOKABLE' => ['service_id' => $ids['oil']],
            'BARBER_NOT_ELIGIBLE' => ['barber_id' => $ids['omar']],
            'BRANCH_INACTIVE' => ['branch_id' => $ids['nablus'], 'service_id' => $ids['skin']],
        ];

        // Deactivate Nablus only after preparing the other cases that use Ramallah.
        foreach ($cases as $reason => $overrides) {
            if ($reason === 'BRANCH_INACTIVE') {
                DB::table('branches')->where('id', $ids['nablus'])->update(['is_active' => false]);
            }

            $this->postJson('/api/v1/bookings', $this->payload($overrides))
                ->assertStatus(422)
                ->assertJsonPath('success', false)
                ->assertJsonPath('error.code', 'SLOT_NOT_BOOKABLE')
                ->assertJsonPath('error.details.reason', $reason);

            if ($reason === 'BRANCH_INACTIVE') {
                DB::table('branches')->where('id', $ids['nablus'])->update(['is_active' => true]);
            }
        }

        // Branch closed for the day.
        $default = SchedulePeriod::query()->where('is_default', true)->firstOrFail();
        BranchHour::query()
            ->where('branch_id', $ids['ramallah'])
            ->where('schedule_period_id', $default->id)
            ->where('day_of_week', 5)
            ->update(['is_closed' => true, 'opens_at' => null, 'closes_at' => null]);

        $this->postJson('/api/v1/bookings', $this->payload(['starts_at' => '2026-12-25T16:00:00+02:00']))
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'SLOT_NOT_BOOKABLE')
            ->assertJsonPath('error.details.reason', 'BRANCH_CLOSED');

        // Requested barber is off on that weekday.
        BarberSchedule::query()->updateOrCreate(
            ['barber_id' => $ids['tariq'], 'schedule_period_id' => $default->id, 'day_of_week' => 3],
            ['is_day_off' => true, 'starts_at' => null, 'ends_at' => null, 'spans_next_day' => false, 'break_start' => null, 'break_end' => null]
        );

        $this->postJson('/api/v1/bookings', $this->payload([
            'barber_id' => $ids['tariq'],
            'starts_at' => '2026-12-23T11:00:00+02:00',
        ]))->assertStatus(422)
            ->assertJsonPath('error.code', 'SLOT_NOT_BOOKABLE')
            ->assertJsonPath('error.details.reason', 'BARBER_DAY_OFF');

        $this->assertSame(0, Booking::query()->count());
        $this->assertSame(0, BookingSlot::query()->count());
    }

    public function test_too_soon_bookings_are_rejected(): void
    {
        $this->freezeLocal('2026-12-22 09:30:00');

        $this->postJson('/api/v1/bookings', $this->payload([
            'starts_at' => '2026-12-22T10:00:00+02:00',
        ]))->assertStatus(422)
            ->assertJsonPath('error.code', 'SLOT_NOT_BOOKABLE')
            ->assertJsonPath('error.details.reason', 'TOO_SOON');

        // Past times are too soon as well.
        $this->freezeLocal('2026-12-22 12:00:00');
        $this->postJson('/api/v1/bookings', $this->payload([
            'starts_at' => '2026-12-22T10:00:00+02:00',
        ]))->assertStatus(422)
            ->assertJsonPath('error.code', 'SLOT_NOT_BOOKABLE')
            ->assertJsonPath('error.details.reason', 'TOO_SOON');
    }

    public function test_booking_validation_rejects_bad_payloads(): void
    {
        $this->freezeLocal('2026-12-22 09:00:00');

        $this->postJson('/api/v1/bookings', [])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR')
            ->assertJsonStructure(['errors' => ['branch_id', 'service_id', 'starts_at', 'customer_name', 'customer_phone']]);

        // starts_at must be ISO-8601 with an explicit timezone.
        $this->postJson('/api/v1/bookings', $this->payload(['starts_at' => '2026-12-23 10:00:00']))
            ->assertStatus(422)->assertJsonStructure(['errors' => ['starts_at']]);

        // Invalid Palestinian numbers.
        foreach (['12345', '041234567'] as $bad) {
            $this->postJson('/api/v1/bookings', $this->payload(['customer_phone' => $bad]))
                ->assertStatus(422)->assertJsonStructure(['errors' => ['customer_phone']]);
        }

        // Past dates are outside the booking window.
        $this->postJson('/api/v1/bookings', $this->payload(['starts_at' => '2026-12-21T10:00:00+02:00']))
            ->assertStatus(422)->assertJsonPath('error.details.reason', 'OUTSIDE_BOOKING_WINDOW');

        // Unknown branch fails validation.
        $this->postJson('/api/v1/bookings', $this->payload(['branch_id' => 99999]))
            ->assertStatus(422)->assertJsonStructure(['errors' => ['branch_id']]);
    }

    public function test_accepted_phone_formats_are_normalized_to_e164(): void
    {
        $this->freezeLocal('2026-12-22 09:00:00');

        $formats = ['0591111111', '569222222', '+970595333333', '00970569444444'];
        $times = ['11:00', '11:30', '12:00', '12:30'];

        foreach ($formats as $index => $format) {
            $this->postJson('/api/v1/bookings', $this->payload([
                'starts_at' => '2026-12-23T'.$times[$index].':00+02:00',
                'customer_phone' => $format,
                'customer_name' => 'عميل '.$index,
            ]))->assertCreated()->assertJsonPath('data.booking.customer.phone', [
                '+970591111111', '+970569222222', '+970595333333', '+970569444444',
            ][$index]);
        }

        $this->assertSame(
            ['+970591111111', '+970569222222', '+970595333333', '+970569444444'],
            Booking::query()->orderBy('id')->pluck('customer_phone')->all()
        );
    }

    public function test_ramadan_overnight_booking_uses_previous_business_date(): void
    {
        $this->freezeLocal('2027-02-10 12:00:00');
        $ids = $this->ids();

        // 00:00 on Feb 11 belongs to the Ramadan night shift that starts Feb 10 at 16:00.
        $midnight = $this->postJson('/api/v1/bookings', $this->payload([
            'starts_at' => '2027-02-11T00:00:00+02:00',
        ]))->assertCreated();
        $midnight->assertJsonPath('data.booking.booking_date', '2027-02-10')
            ->assertJsonPath('data.booking.barber.slug', 'tariq-al-khatib');

        // A 40-minute skin fade at 23:30 ends 00:10, inside the 00:30 closing.
        $this->postJson('/api/v1/bookings', $this->payload([
            'service_id' => $ids['skin'],
            'starts_at' => '2027-02-10T23:30:00+02:00',
            'barber_id' => $ids['kareem'],
        ]))->assertCreated()->assertJsonPath('data.booking.booking_date', '2027-02-10');

        // A 40-minute skin fade at 00:00 would end 00:40 past closing.
        $this->postJson('/api/v1/bookings', $this->payload([
            'service_id' => $ids['skin'],
            'starts_at' => '2027-02-12T00:00:00+02:00',
            'barber_id' => $ids['kareem'],
        ]))->assertStatus(422)->assertJsonPath('error.code', 'SLOT_NOT_BOOKABLE');

        // A 120-minute VIP package at the Nablus branch can start at 22:30 and end 00:30.
        $this->postJson('/api/v1/bookings', $this->payload([
            'branch_id' => $ids['nablus'],
            'service_id' => Service::query()->where('slug', 'groom-vip-package')->value('id'),
            'starts_at' => '2027-02-10T22:30:00+02:00',
            'barber_id' => $ids['omar'],
        ]))->assertCreated()
            ->assertJsonPath('data.booking.booking_date', '2027-02-10')
            ->assertJsonPath('data.booking.barber.slug', 'omar-darwish');

        // A 120-minute VIP package at 23:00 would end at 01:00, past closing.
        $this->postJson('/api/v1/bookings', $this->payload([
            'branch_id' => $ids['nablus'],
            'service_id' => Service::query()->where('slug', 'groom-vip-package')->value('id'),
            'starts_at' => '2027-02-11T23:00:00+02:00',
            'barber_id' => $ids['omar'],
        ]))->assertStatus(422)->assertJsonPath('error.details.reason', 'OUTSIDE_SHIFT');
    }

    public function test_eid_booking_uses_eid_hours(): void
    {
        $this->freezeLocal('2027-03-10 08:00:00');

        $this->postJson('/api/v1/bookings', $this->payload([
            'starts_at' => '2027-03-10T10:00:00+02:00',
        ]))->assertCreated()
            ->assertJsonPath('data.booking.booking_date', '2027-03-10')
            ->assertJsonPath('data.booking.starts_at_local', '2027-03-10T10:00:00+02:00');
    }

    public function test_booking_creation_is_rate_limited_after_ten_requests(): void
    {
        $this->freezeLocal('2026-12-22 09:00:00');

        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/v1/bookings', [])->assertStatus(422);
        }

        $this->postJson('/api/v1/bookings', [])
            ->assertStatus(429)
            ->assertJsonPath('error.code', 'RATE_LIMITED')
            ->assertHeader('Retry-After');
    }

    public function test_lookup_returns_404_for_unknown_references_and_is_rate_limited(): void
    {
        $this->freezeLocal('2026-12-22 09:00:00');

        $this->getJson('/api/v1/bookings/not-a-reference')->assertNotFound()->assertJsonPath('error.code', 'NOT_FOUND');
        $this->getJson('/api/v1/bookings/QS-AAAA-AAAA')->assertNotFound()->assertJsonPath('error.code', 'NOT_FOUND');

        // 20 lookups per minute per IP; the first 2 already counted.
        for ($i = 0; $i < 18; $i++) {
            $this->getJson('/api/v1/bookings/QS-AAAA-AAAA')->assertNotFound();
        }

        $this->getJson('/api/v1/bookings/QS-AAAA-AAAA')
            ->assertStatus(429)
            ->assertJsonPath('error.code', 'RATE_LIMITED');
    }
}
