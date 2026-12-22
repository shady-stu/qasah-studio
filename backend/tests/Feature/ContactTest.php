<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\ContactInquiry;

class ContactTest extends ApiTestCase
{
    public function test_contact_inquiry_is_persisted_with_normalized_phone(): void
    {
        $branch = Branch::query()->where('slug', 'ramallah-main')->firstOrFail();

        $payload = [
            'name' => 'ليلى أحمد',
            'phone' => '0591234567',
            'email' => 'layla@example.com',
            'branch_id' => $branch->id,
            'subject' => 'سؤال عن باقة العريس',
            'message' => 'هل تتوفر باقة العريس يوم الخميس بعد العصر؟',
            'locale' => 'ar',
            'website' => '',
        ];

        $this->postJson('/api/v1/contact-inquiries', $payload)
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.received', true);

        $inquiry = ContactInquiry::query()->firstOrFail();
        $this->assertSame('+970591234567', $inquiry->phone);
        $this->assertSame('new', $inquiry->status->value);
        $this->assertSame($branch->id, $inquiry->branch_id);
        $this->assertNull($inquiry->handled_by);
        $this->assertNull($inquiry->resolved_at);
    }

    public function test_honeypot_submission_is_silently_discarded(): void
    {
        $this->postJson('/api/v1/contact-inquiries', [
            'name' => 'Bot',
            'phone' => '0591234567',
            'subject' => 'spam subject',
            'message' => 'Buy cheap things now from this spam message.',
            'website' => 'https://spam.example',
        ])->assertCreated()->assertJsonPath('data.received', true);

        $this->assertSame(0, ContactInquiry::query()->count());
    }

    public function test_contact_inquiry_validates_phone_and_message(): void
    {
        $this->postJson('/api/v1/contact-inquiries', [
            'name' => 'A',
            'phone' => '12345',
            'subject' => 'ab',
            'message' => 'short',
        ])->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR')
            ->assertJsonStructure(['errors' => ['name', 'phone', 'subject', 'message']]);
    }

    public function test_phone_formats_are_normalized(): void
    {
        $formats = ['0591234567', '591234567', '+970591234567', '00970591234567', '059-123-4567'];

        foreach ($formats as $index => $format) {
            $this->postJson('/api/v1/contact-inquiries', [
                'name' => 'عميل '.$index,
                'phone' => $format,
                'subject' => 'استفسار رقم '.$index,
                'message' => 'هذه رسالة اختبار كافية الطول للتأكد من التطبيع.',
            ])->assertCreated();
        }

        $phones = ContactInquiry::query()->orderBy('id')->pluck('phone')->all();
        $this->assertSame(array_fill(0, 5, '+970591234567'), $phones);
    }

    public function test_contact_inquiry_rejects_an_inactive_branch(): void
    {
        $branch = Branch::query()->where('slug', 'ramallah-main')->firstOrFail();
        $branch->update(['is_active' => false]);

        $this->postJson('/api/v1/contact-inquiries', [
            'name' => 'ليلى أحمد',
            'phone' => '0591234567',
            'branch_id' => $branch->id,
            'subject' => 'سؤال عن الفرع',
            'message' => 'هذه رسالة اختبار كافية الطول للتحقق من الفرع.',
        ])->assertStatus(422)->assertJsonStructure(['errors' => ['branch_id']]);

        $this->assertSame(0, ContactInquiry::query()->count());
    }

    public function test_contact_submissions_are_rate_limited(): void
    {
        $payload = [
            'name' => 'عميل',
            'phone' => '0591234567',
            'subject' => 'استفسار',
            'message' => 'هذه رسالة اختبار كافية الطول للتأكد من الحد.',
        ];

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/contact-inquiries', $payload)->assertCreated();
        }

        $this->postJson('/api/v1/contact-inquiries', $payload)
            ->assertStatus(429)
            ->assertJsonPath('error.code', 'RATE_LIMITED');
    }
}
