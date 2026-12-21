<?php

namespace Tests\Feature;

use App\Models\Barber;
use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Branch;
use App\Models\Service;

class AdminBookingTest extends ApiTestCase
{
    private function ids(): array
    {
        return [
            'ramallah' => Branch::query()->where('slug', 'ramallah-main')->value('id'),
            'nablus' => Branch::query()->where('slug', 'nablus-rafidia')->value('id'),
            'classic' => Service::query()->where('slug', 'classic-haircut')->value('id'),
            'skin' => Service::query()->where('slug', 'skin-fade')->value('id'),
            'tariq' => Barber::query()->where('slug', 'tariq-al-khatib')->value('id'),
            'kareem' => Barber::query()->where('slug', 'kareem-mansour')->value('id'),
            'omar' => Barber::query()->where('slug', 'omar-darwish')->value('id'),
        ];
    }

    private function adminPayload(array $overrides = []): array
    {
        $ids = $this->ids();

        return array_merge([
            'branch_id' => $ids['ramallah'],
            'service_id' => $ids['classic'],
            'barber_id' => $ids['tariq'],
            'starts_at' => '2026-12-23T10:00:00+02:00',
            'customer_name' => 'ضيف الفرع',
            'customer_phone' => '0592223333',
            'locale' => 'ar',
        ], $overrides);
    }

    private function createBooking(array $overrides = []): Booking
    {
        $this->actingAsAdmin();
        $response = $this->postJson('/api/v1/admin/bookings', $this->adminPayload($overrides))->assertCreated();

        return Booking::query()->findOrFail($response->json('data.booking.id'));
    }

    public function test_admin_can_create_walk_in_booking_defaulting_to_confirmed(): void
    {
        $this->freezeLocal('2026-12-22 09:00:00');
        $this->actingAsAdmin();

        $response = $this->postJson('/api/v1/admin/bookings', $this->adminPayload([
            'admin_notes' => 'اتصل عند الوصول',
        ]))->assertCreated();

        $response->assertJsonPath('data.booking.status', 'confirmed')
            ->assertJsonPath('data.booking.source', 'admin')
            ->assertJsonPath('data.booking.barber.slug', 'tariq-al-khatib')
            ->assertJsonPath('data.booking.customer.phone', '+970592223333')
            ->assertJsonPath('data.booking.admin_notes', 'اتصل عند الوصول')
            ->assertJsonPath('data.booking.created_by.name', 'مدير قصّة ستوديو')
            ->assertJsonPath('data.booking.allowed_transitions', ['completed', 'cancelled']);

        $booking = Booking::query()->findOrFail($response->json('data.booking.id'));
        $this->assertNotNull($booking->confirmed_at);
        $this->assertSame($this->admin()->id, $booking->created_by);
        $this->assertSame($this->admin()->id, $booking->status_changed_by);
        $this->assertSame(6, BookingSlot::query()->where('booking_id', $booking->id)->count());
    }

    public function test_admin_can_create_pending_booking_and_validation_applies(): void
    {
        $this->freezeLocal('2026-12-22 09:00:00');
        $this->actingAsAdmin();

        $this->postJson('/api/v1/admin/bookings', $this->adminPayload(['status' => 'pending']))
            ->assertCreated()
            ->assertJsonPath('data.booking.status', 'pending')
            ->assertJsonPath('data.booking.allowed_transitions', ['confirmed', 'cancelled']);

        $this->postJson('/api/v1/admin/bookings', $this->adminPayload(['starts_at' => '2026-12-23 10:00']))
            ->assertStatus(422)->assertJsonStructure(['errors' => ['starts_at']]);

        $this->postJson('/api/v1/admin/bookings', $this->adminPayload(['customer_phone' => '123']))
            ->assertStatus(422)->assertJsonStructure(['errors' => ['customer_phone']]);

        $this->postJson('/api/v1/admin/bookings', $this->adminPayload(['status' => 'completed']))
            ->assertStatus(422)->assertJsonStructure(['errors' => ['status']]);

        $this->postJson('/api/v1/admin/bookings', [])
            ->assertStatus(422)
            ->assertJsonStructure(['errors' => ['branch_id', 'service_id', 'barber_id', 'starts_at', 'customer_name', 'customer_phone']]);
    }

    public function test_status_transitions_follow_the_state_machine(): void
    {
        $this->freezeLocal('2026-12-22 09:00:00');
        $booking = $this->createBooking(['status' => 'pending']);
        $this->actingAsAdmin();

        // pending → completed is not allowed.
        $this->patchJson("/api/v1/admin/bookings/{$booking->id}/status", ['status' => 'completed'])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'INVALID_STATUS_TRANSITION')
            ->assertJsonPath('error.details.from', 'pending')
            ->assertJsonPath('error.details.to', 'completed')
            ->assertJsonPath('error.details.allowed', ['confirmed', 'cancelled']);

        // pending → pending is not a transition.
        $this->patchJson("/api/v1/admin/bookings/{$booking->id}/status", ['status' => 'pending'])
            ->assertStatus(422)->assertJsonPath('error.code', 'INVALID_STATUS_TRANSITION');

        // pending → confirmed.
        $confirmed = $this->patchJson("/api/v1/admin/bookings/{$booking->id}/status", [
            'status' => 'confirmed',
            'admin_notes' => 'تم التأكيد هاتفياً',
        ])->assertOk();
        $confirmed->assertJsonPath('data.booking.status', 'confirmed')
            ->assertJsonPath('data.booking.admin_notes', 'تم التأكيد هاتفياً')
            ->assertJsonPath('data.booking.allowed_transitions', ['completed', 'cancelled']);
        $this->assertNotNull($confirmed->json('data.booking.confirmed_at'));

        // confirmed → pending is not allowed.
        $this->patchJson("/api/v1/admin/bookings/{$booking->id}/status", ['status' => 'pending'])
            ->assertStatus(422)
            ->assertJsonPath('error.details.allowed', ['completed', 'cancelled']);

        // confirmed → completed.
        $completed = $this->patchJson("/api/v1/admin/bookings/{$booking->id}/status", ['status' => 'completed'])->assertOk();
        $completed->assertJsonPath('data.booking.status', 'completed')
            ->assertJsonPath('data.booking.allowed_transitions', []);
        $this->assertNotNull($completed->json('data.booking.completed_at'));
        // admin_notes untouched when omitted.
        $this->assertSame('تم التأكيد هاتفياً', $completed->json('data.booking.admin_notes'));

        // completed is terminal.
        foreach (['cancelled', 'confirmed', 'pending', 'completed'] as $target) {
            $this->patchJson("/api/v1/admin/bookings/{$booking->id}/status", ['status' => $target])
                ->assertStatus(422)
                ->assertJsonPath('error.code', 'INVALID_STATUS_TRANSITION')
                ->assertJsonPath('error.details.from', 'completed');
        }

        // Invalid enum value fails validation.
        $this->patchJson("/api/v1/admin/bookings/{$booking->id}/status", ['status' => 'archived'])
            ->assertStatus(422)->assertJsonStructure(['errors' => ['status']]);
    }

    public function test_cancelling_releases_slot_locks_and_allows_rebooking(): void
    {
        $this->freezeLocal('2026-12-22 09:00:00');
        $ids = $this->ids();
        $booking = $this->createBooking();

        $this->assertSame(6, BookingSlot::query()->where('booking_id', $booking->id)->count());

        $this->actingAsAdmin()
            ->patchJson("/api/v1/admin/bookings/{$booking->id}/status", ['status' => 'cancelled'])
            ->assertOk()
            ->assertJsonPath('data.booking.status', 'cancelled')
            ->assertJsonPath('data.booking.allowed_transitions', []);

        $fresh = $booking->fresh();
        $this->assertNotNull($fresh->cancelled_at);
        $this->assertSame(0, BookingSlot::query()->where('booking_id', $booking->id)->count());

        // Slots are free again: the same barber/time can be booked online.
        $this->postJson('/api/v1/bookings', [
            'branch_id' => $ids['ramallah'],
            'service_id' => $ids['classic'],
            'barber_id' => $ids['tariq'],
            'starts_at' => '2026-12-23T10:00:00+02:00',
            'customer_name' => 'عميل جديد',
            'customer_phone' => '0593334444',
        ])->assertCreated()->assertJsonPath('data.booking.barber.slug', 'tariq-al-khatib');

        // Cancelled is terminal.
        $this->actingAsAdmin()
            ->patchJson("/api/v1/admin/bookings/{$booking->id}/status", ['status' => 'confirmed'])
            ->assertStatus(422)->assertJsonPath('error.code', 'INVALID_STATUS_TRANSITION');
    }

    public function test_lookup_reflects_admin_status_changes(): void
    {
        $this->freezeLocal('2026-12-22 09:00:00');
        $booking = $this->createBooking(['status' => 'pending']);

        $this->getJson('/api/v1/bookings/'.$booking->reference)->assertOk()->assertJsonPath('data.status', 'pending');

        $this->actingAsAdmin()->patchJson("/api/v1/admin/bookings/{$booking->id}/status", ['status' => 'confirmed'])->assertOk();

        $this->getJson('/api/v1/bookings/'.$booking->reference)->assertOk()->assertJsonPath('data.status', 'confirmed');
    }

    public function test_admin_can_list_filter_search_and_view_bookings(): void
    {
        $this->freezeLocal('2026-12-22 09:00:00');
        $ids = $this->ids();
        $first = $this->createBooking(['status' => 'confirmed', 'customer_name' => 'طارق ضيف']);
        $second = $this->createBooking([
            'status' => 'pending',
            'starts_at' => '2026-12-23T11:00:00+02:00',
            'customer_name' => 'منى ضيفة',
            'customer_phone' => '0567778888',
            'barber_id' => $ids['kareem'],
        ]);
        $this->actingAsAdmin();

        $list = $this->getJson('/api/v1/admin/bookings')->assertOk();
        $list->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.id', $second->id);

        $this->getJson('/api/v1/admin/bookings?status=pending')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $second->id);

        $this->getJson('/api/v1/admin/bookings?status=confirmed')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $first->id);

        $this->getJson('/api/v1/admin/bookings?q='.urlencode('طارق'))->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $first->id);

        // Searching by the raw local phone format still finds the normalized E.164 value.
        $this->getJson('/api/v1/admin/bookings?q=0567778888')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $second->id);

        $this->getJson('/api/v1/admin/bookings?branch_id='.$ids['ramallah'].'&barber_id='.$ids['kareem'])->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $second->id);

        $this->getJson('/api/v1/admin/bookings?booking_date=2026-12-23&sort=appointment_desc')->assertOk()
            ->assertJsonCount(2, 'data')->assertJsonPath('data.0.id', $second->id);

        $this->getJson('/api/v1/admin/bookings?date_from=2026-12-25&date_to=2026-12-20')
            ->assertStatus(422)->assertJsonStructure(['errors' => ['date_to']]);

        $this->getJson("/api/v1/admin/bookings/{$first->id}")->assertOk()
            ->assertJsonPath('data.booking.reference', $first->reference)
            ->assertJsonPath('data.booking.customer.phone', '+970592223333')
            ->assertJsonPath('data.booking.branch.address_ar', Branch::query()->findOrFail($ids['ramallah'])->address_ar)
            ->assertJsonPath('data.booking.status_changed_by.name', 'مدير قصّة ستوديو');

        $this->getJson('/api/v1/admin/bookings/999999')->assertNotFound()->assertJsonPath('error.code', 'NOT_FOUND');
    }

    public function test_editor_cannot_manage_bookings(): void
    {
        $this->freezeLocal('2026-12-22 09:00:00');
        $booking = $this->createBooking();

        $this->actingAsEditor();

        $this->getJson('/api/v1/admin/bookings')->assertForbidden()->assertJsonPath('error.code', 'FORBIDDEN');
        $this->postJson('/api/v1/admin/bookings', $this->adminPayload())->assertForbidden();
        $this->getJson("/api/v1/admin/bookings/{$booking->id}")->assertForbidden();
        $this->patchJson("/api/v1/admin/bookings/{$booking->id}/status", ['status' => 'cancelled'])->assertForbidden();

        $this->assertSame('confirmed', $booking->fresh()->status->value);
    }

    public function test_admin_pages_respect_authentication(): void
    {
        $this->getJson('/api/v1/admin/bookings')->assertUnauthorized()->assertJsonPath('error.code', 'UNAUTHENTICATED');
    }
}
