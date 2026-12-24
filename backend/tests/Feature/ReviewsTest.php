<?php

namespace Tests\Feature;

use App\Models\Barber;
use App\Models\Branch;
use App\Models\Category;
use App\Models\Review;
use App\Models\Service;

class ReviewsTest extends ApiTestCase
{
    private function serviceId(string $slug = 'classic-haircut'): int
    {
        return Service::query()->where('slug', $slug)->value('id');
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'service_id' => $this->serviceId(),
            'customer_name' => 'مراجع تجريبي',
            'rating' => 5,
            'title' => 'تجربة ممتازة',
            'comment' => 'تعليق كافٍ الطول للاختبار يصف التجربة بدقة.',
            'locale' => 'ar',
        ], $overrides);
    }

    public function test_guest_review_stays_pending_until_editor_approves_it(): void
    {
        $before = $this->getJson('/api/v1/services/classic-haircut')->assertOk();
        $countBefore = $before->json('data.reviews_count');

        $this->postJson('/api/v1/reviews', $this->payload())
            ->assertCreated()
            ->assertJsonPath('data.received', true);

        $review = Review::query()->where('customer_name', 'مراجع تجريبي')->firstOrFail();
        $this->assertSame('pending', $review->status->value);

        // Not public yet, and aggregates unchanged.
        $this->getJson('/api/v1/reviews?service_id='.$this->serviceId())
            ->assertOk()
            ->assertJsonMissing(['customer_name' => 'مراجع تجريبي']);
        $this->getJson('/api/v1/services/classic-haircut')
            ->assertOk()
            ->assertJsonPath('data.reviews_count', $countBefore);

        // Editor moderates.
        $this->actingAsEditor();
        $this->patchJson("/api/v1/admin/reviews/{$review->id}/status", ['status' => 'approved'])
            ->assertOk()
            ->assertJsonPath('data.review.status', 'approved')
            ->assertJsonPath('data.review.moderated_by.id', $this->editor()->id);

        // Now public with updated aggregates.
        $this->getJson('/api/v1/reviews?service_id='.$this->serviceId())
            ->assertOk()
            ->assertJsonPath('data.0.customer_name', 'مراجع تجريبي');
        $detail = $this->getJson('/api/v1/services/classic-haircut')->assertOk();
        $this->assertSame($countBefore + 1, $detail->json('data.reviews_count'));
    }

    public function test_review_validation_barber_and_published_service_rules(): void
    {
        // Rating bounds + short comment.
        $this->postJson('/api/v1/reviews', $this->payload(['rating' => 6]))
            ->assertStatus(422)->assertJsonStructure(['errors' => ['rating']]);
        $this->postJson('/api/v1/reviews', $this->payload(['rating' => 0]))
            ->assertStatus(422)->assertJsonStructure(['errors' => ['rating']]);
        $this->postJson('/api/v1/reviews', $this->payload(['comment' => 'قصير']))
            ->assertStatus(422)->assertJsonStructure(['errors' => ['comment']]);

        // Draft services cannot be reviewed.
        $this->actingAsAdmin();
        $categoryId = Category::query()->where('type', 'service')->value('id');
        $tariqId = Barber::query()->where('slug', 'tariq-al-khatib')->value('id');
        $draft = $this->postJson('/api/v1/admin/services', [
            'category_id' => $categoryId,
            'type' => 'service',
            'slug' => 'draft-review-service',
            'name_ar' => 'خدمة مسودة',
            'price_ils' => 25,
            'duration_minutes' => 30,
            'barber_ids' => [$tariqId],
        ])->assertCreated()->json('data.service.id');

        $this->postJson('/api/v1/reviews', $this->payload(['service_id' => $draft]))
            ->assertStatus(422)->assertJsonStructure(['errors' => ['service_id']]);

        // Barber who does not offer the service cannot be tagged.
        $branchId = Branch::query()->where('slug', 'ramallah-main')->value('id');
        $barberId = $this->postJson('/api/v1/admin/barbers', [
            'branch_id' => $branchId,
            'name_ar' => 'حلاق تجريبي',
            'slug' => 'review-test-barber',
            'service_ids' => [],
        ])->assertCreated()->json('data.barber.id');

        $this->postJson('/api/v1/reviews', $this->payload(['barber_id' => $barberId]))
            ->assertStatus(422)->assertJsonStructure(['errors' => ['barber_id']]);
    }

    public function test_honeypot_review_is_silently_discarded(): void
    {
        $this->postJson('/api/v1/reviews', $this->payload([
            'customer_name' => 'Bot Reviewer',
            'website' => 'https://spam.example',
        ]))->assertCreated()->assertJsonPath('data.received', true);

        $this->assertSame(0, Review::query()->where('customer_name', 'Bot Reviewer')->count());
    }

    public function test_admin_can_reject_and_delete_and_guest_cannot_moderate(): void
    {
        $this->postJson('/api/v1/reviews', $this->payload())->assertCreated();
        $review = Review::query()->where('customer_name', 'مراجع تجريبي')->firstOrFail();

        // Guest cannot list or moderate.
        $this->getJson('/api/v1/admin/reviews')
            ->assertUnauthorized()->assertJsonPath('error.code', 'UNAUTHENTICATED');
        $this->patchJson("/api/v1/admin/reviews/{$review->id}/status", ['status' => 'approved'])
            ->assertUnauthorized();

        // Admin rejects, then approving a rejected review is allowed,
        // but approving an already-approved review is an invalid transition.
        $this->actingAsAdmin();
        $this->patchJson("/api/v1/admin/reviews/{$review->id}/status", ['status' => 'rejected'])
            ->assertOk()->assertJsonPath('data.review.status', 'rejected');
        $this->patchJson("/api/v1/admin/reviews/{$review->id}/status", ['status' => 'approved'])
            ->assertOk()->assertJsonPath('data.review.status', 'approved');
        $this->patchJson("/api/v1/admin/reviews/{$review->id}/status", ['status' => 'approved'])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'INVALID_STATUS_TRANSITION')
            ->assertJsonPath('error.details.from', 'approved');

        // Delete hides it everywhere.
        $this->deleteJson("/api/v1/admin/reviews/{$review->id}")->assertNoContent();
        $this->getJson('/api/v1/admin/reviews/'.$review->id)->assertNotFound();
        $this->getJson('/api/v1/reviews?service_id='.$this->serviceId())
            ->assertOk()
            ->assertJsonMissing(['customer_name' => 'مراجع تجريبي']);
    }

    public function test_review_submissions_are_rate_limited(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/v1/reviews', $this->payload([
                'customer_name' => 'عميل '.$i,
                'comment' => 'تعليق رقم '.$i.' كافٍ الطول للاختبار.',
            ]))->assertCreated();
        }

        $this->postJson('/api/v1/reviews', $this->payload(['customer_name' => 'عميل زيادة']))
            ->assertStatus(429)
            ->assertJsonPath('error.code', 'RATE_LIMITED');
    }
}
