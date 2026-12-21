<?php

namespace Tests\Feature;

class AdminDashboardTest extends ApiTestCase
{
    public function test_admin_dashboard_returns_all_kpis_and_recent_lists(): void
    {
        $this->freezeLocal('2026-12-22 09:00:00');
        $this->actingAsAdmin();

        \App\Models\ContactInquiry::query()->create([
            'name' => 'زائر',
            'phone' => '+970591234567',
            'subject' => 'استفسار',
            'message' => 'رسالة تجريبية للوحة التحكم.',
            'status' => 'new',
            'locale' => 'ar',
        ]);

        $response = $this->getJson('/api/v1/admin/dashboard')->assertOk();

        $response->assertJsonPath('success', true)
            ->assertJsonStructure([
                'data' => [
                    'kpis' => [
                        'posts_published',
                        'posts_draft',
                        'active_services',
                        'new_inquiries',
                        'active_barbers',
                        'today_bookings',
                        'pending_bookings',
                        'upcoming_confirmed_bookings',
                    ],
                    'recent' => ['posts', 'inquiries', 'bookings', 'upcoming_bookings'],
                ],
            ]);

        $this->assertSame(3, $response->json('data.kpis.posts_published'));
        $this->assertSame(1, $response->json('data.kpis.posts_draft'));
        $this->assertSame(4, $response->json('data.kpis.active_barbers'));
        $this->assertSame(1, $response->json('data.kpis.new_inquiries'));

        // Recent lists are capped at 5 and carry the expected summary fields.
        $this->assertLessThanOrEqual(5, count($response->json('data.recent.posts')));
        $this->assertArrayHasKey('title_ar', $response->json('data.recent.posts.0'));
        $this->assertArrayHasKey('status', $response->json('data.recent.inquiries.0') ?? []);
    }

    public function test_editor_dashboard_hides_booking_kpis(): void
    {
        $this->actingAsEditor();

        $response = $this->getJson('/api/v1/admin/dashboard')->assertOk();

        $response->assertJsonPath('data.kpis.posts_published', 3)
            ->assertJsonMissingPath('data.kpis.today_bookings')
            ->assertJsonMissingPath('data.kpis.pending_bookings')
            ->assertJsonMissingPath('data.recent.bookings');
    }

    public function test_dashboard_reflects_activity(): void
    {
        $this->freezeLocal('2026-12-22 09:00:00');
        $this->actingAsAdmin();

        // A walk-in booking shows up in today's count when dated today.
        $this->postJson('/api/v1/admin/bookings', [
            'branch_id' => \App\Models\Branch::query()->where('slug', 'ramallah-main')->value('id'),
            'service_id' => \App\Models\Service::query()->where('slug', 'classic-haircut')->value('id'),
            'barber_id' => \App\Models\Barber::query()->where('slug', 'tariq-al-khatib')->value('id'),
            'starts_at' => '2026-12-22T11:00:00+02:00',
            'customer_name' => 'عميل اليوم',
            'customer_phone' => '0595556666',
            'status' => 'confirmed',
        ])->assertCreated();

        $response = $this->getJson('/api/v1/admin/dashboard')->assertOk();
        $this->assertSame(1, $response->json('data.kpis.today_bookings'));
        $this->assertSame(1, $response->json('data.kpis.upcoming_confirmed_bookings'));
        $this->assertSame(0, $response->json('data.kpis.pending_bookings'));
        $this->assertCount(1, $response->json('data.recent.bookings'));
        $this->assertCount(1, $response->json('data.recent.upcoming_bookings'));
    }

    public function test_dashboard_requires_authentication(): void
    {
        $this->getJson('/api/v1/admin/dashboard')->assertUnauthorized()->assertJsonPath('error.code', 'UNAUTHENTICATED');
    }
}
