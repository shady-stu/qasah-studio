<?php

namespace Tests\Feature;

class ErrorEnvelopeTest extends ApiTestCase
{
    public function test_unknown_api_route_returns_a_structured_404(): void
    {
        // Unmatched routes never run the API middleware stack, so the default locale (ar) applies.
        $response = $this->withHeader('Accept-Language', 'en')
            ->getJson('/api/v1/definitely-not-a-route')
            ->assertNotFound();

        $response->assertJsonPath('success', false)
            ->assertJsonPath('error.code', 'NOT_FOUND')
            ->assertJsonPath('message', 'العنصر المطلوب غير موجود.');

        $this->assertMatchesRegularExpression('/^req_/', $response->json('meta.request_id'));
    }

    public function test_method_not_allowed_returns_a_structured_405(): void
    {
        $this->withHeader('Accept-Language', 'en')
            ->postJson('/api/v1/site')
            ->assertStatus(405)
            ->assertJsonPath('success', false)
            ->assertJsonPath('error.code', 'METHOD_NOT_ALLOWED')
            ->assertJsonPath('message', 'طريقة الطلب غير مدعومة.');
    }

    public function test_validation_errors_are_localized_and_shaped(): void
    {
        $this->withHeader('Accept-Language', 'ar')
            ->postJson('/api/v1/bookings', [])
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR');

        $this->withHeader('Accept-Language', 'en')
            ->postJson('/api/v1/bookings', [])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR')
            ->assertJsonStructure(['message', 'error' => ['code'], 'errors' => ['branch_id', 'service_id', 'starts_at', 'customer_name', 'customer_phone']]);

        // The Arabic message is not the English one.
        $ar = $this->withHeader('Accept-Language', 'ar')
            ->postJson('/api/v1/contact-inquiries', [])
            ->assertStatus(422)
            ->json('message');
        $en = $this->withHeader('Accept-Language', 'en')
            ->postJson('/api/v1/contact-inquiries', [])
            ->assertStatus(422)
            ->json('message');

        $this->assertNotSame($en, $ar);
    }

    public function test_form_upload_and_json_errors_use_the_same_envelope(): void
    {
        // A request without a JSON content type still gets a JSON error body.
        $response = $this->call('POST', '/api/v1/bookings', [], [], [], [
            'HTTP_ACCEPT' => 'application/json',
        ]);

        $response->assertStatus(422);
        $payload = $response->json();
        $this->assertFalse($payload['success']);
        $this->assertSame('VALIDATION_ERROR', $payload['error']['code']);
        $this->assertArrayHasKey('errors', $payload);
        $this->assertArrayHasKey('request_id', $payload['meta']);
    }
}
