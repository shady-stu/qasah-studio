<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\ContactInquiry;

class AdminInquiryTest extends ApiTestCase
{
    private function createInquiry(array $overrides = []): ContactInquiry
    {
        $branch = Branch::query()->where('slug', 'ramallah-main')->firstOrFail();

        return ContactInquiry::query()->create(array_merge([
            'name' => 'ليلى حسن',
            'phone' => '+970591234567',
            'email' => 'layla@example.com',
            'branch_id' => $branch->id,
            'subject' => 'حجز مناسبة خاصة',
            'message' => 'أرغب بحجز موعد لمجموعة عرس قادمة نهاية الشهر.',
            'status' => 'new',
            'locale' => 'ar',
        ], $overrides));
    }

    public function test_admin_lists_filters_and_searches_inquiries(): void
    {
        $this->freezeLocal('2026-12-22 09:00:00');
        $this->actingAsAdmin();

        $first = $this->createInquiry(['subject' => 'حجز مناسبة خاصة']);
        $second = $this->createInquiry([
            'name' => 'سمير قدري',
            'phone' => '+970569876543',
            'subject' => 'استفسار عن الأسعار',
            'message' => 'كم سعر الباكدجات؟',
        ]);

        $list = $this->getJson('/api/v1/admin/inquiries')->assertOk();
        $list->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.id', $second->id)
            ->assertJsonPath('data.0.status', 'new')
            ->assertJsonPath('data.0.phone', '+970569876543')
            ->assertJsonPath('data.0.branch.slug', 'ramallah-main')
            ->assertJsonMissingPath('data.0.handled_by.name');

        $this->getJson('/api/v1/admin/inquiries?q='.urlencode('قدري'))->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $second->id);

        $this->getJson('/api/v1/admin/inquiries?q=569876543')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $second->id);

        $this->getJson('/api/v1/admin/inquiries?q='.urlencode('الأسعار'))->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $second->id);

        $this->getJson('/api/v1/admin/inquiries?status=new&sort=oldest')->assertOk()
            ->assertJsonCount(2, 'data')->assertJsonPath('data.0.id', $first->id);

        $this->getJson('/api/v1/admin/inquiries?date_from=2026-12-23&date_to=2026-12-20')
            ->assertStatus(422)->assertJsonStructure(['errors' => ['date_to']]);

        $this->getJson("/api/v1/admin/inquiries/{$first->id}")->assertOk()
            ->assertJsonPath('data.inquiry.id', $first->id)
            ->assertJsonPath('data.inquiry.message', $first->message)
            ->assertJsonPath('data.inquiry.admin_notes', null);

        $this->getJson('/api/v1/admin/inquiries/999999')->assertNotFound()->assertJsonPath('error.code', 'NOT_FOUND');
    }

    public function test_update_sets_notes_and_status_with_handler_and_resolution_timestamps(): void
    {
        $this->freezeLocal('2026-12-22 09:00:00');
        $inquiry = $this->createInquiry();

        // Same-status update is a no-op for timestamps but still marks the handler.
        $this->actingAsAdmin()
            ->patchJson("/api/v1/admin/inquiries/{$inquiry->id}", ['status' => 'new'])
            ->assertOk()
            ->assertJsonPath('data.inquiry.status', 'new')
            ->assertJsonPath('data.inquiry.handled_by.name', 'مدير قصّة ستوديو')
            ->assertJsonPath('data.inquiry.resolved_at', null);

        $fresh = $inquiry->fresh();
        $this->assertSame($fresh->created_at->toDateTimeString(), $fresh->updated_at->toDateTimeString());
        $this->assertSame($this->admin()->id, $fresh->handled_by);

        // Notes only.
        $this->patchJson("/api/v1/admin/inquiries/{$inquiry->id}", [
            'admin_notes' => 'تم التواصل مع الزبون.',
        ])->assertOk()->assertJsonPath('data.inquiry.admin_notes', 'تم التواصل مع الزبون.');

        // Resolve.
        $this->patchJson("/api/v1/admin/inquiries/{$inquiry->id}", [
            'status' => 'resolved',
        ])->assertOk()
            ->assertJsonPath('data.inquiry.status', 'resolved')
            ->assertJsonPath('data.inquiry.handled_by.id', $this->admin()->id);
        $this->assertNotNull($inquiry->fresh()->resolved_at);

        // Reopening clears resolved_at.
        $this->patchJson("/api/v1/admin/inquiries/{$inquiry->id}", [
            'status' => 'in_progress',
        ])->assertOk()->assertJsonPath('data.inquiry.status', 'in_progress');
        $this->assertNull($inquiry->fresh()->resolved_at);

        // Editor can manage inquiries too and becomes the handler.
        $this->actingAsEditor()
            ->patchJson("/api/v1/admin/inquiries/{$inquiry->id}", ['status' => 'resolved'])
            ->assertOk()
            ->assertJsonPath('data.inquiry.handled_by.name', $this->editor()->name);
        $this->assertNotNull($inquiry->fresh()->resolved_at);
    }

    public function test_update_validates_payloads(): void
    {
        $this->freezeLocal('2026-12-22 09:00:00');
        $inquiry = $this->createInquiry();
        $this->actingAsAdmin();

        $this->patchJson("/api/v1/admin/inquiries/{$inquiry->id}", [])
            ->assertStatus(422)->assertJsonStructure(['errors' => ['status']]);

        $this->patchJson("/api/v1/admin/inquiries/{$inquiry->id}", ['status' => 'archived'])
            ->assertStatus(422)->assertJsonStructure(['errors' => ['status']]);

        $this->patchJson("/api/v1/admin/inquiries/{$inquiry->id}", ['admin_notes' => str_repeat('ن', 2001)])
            ->assertStatus(422)->assertJsonStructure(['errors' => ['admin_notes']]);

        $this->assertSame('new', $inquiry->fresh()->status->value);
        $this->assertNull($inquiry->fresh()->handled_by);
    }

    public function test_inquiries_require_authentication(): void
    {
        $this->getJson('/api/v1/admin/inquiries')->assertUnauthorized()->assertJsonPath('error.code', 'UNAUTHENTICATED');
    }
}
