<?php

namespace Tests\Feature;

use App\Exceptions\AiProviderException;
use App\Models\AiGeneration;
use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Service;
use App\Services\Ai\AiProviderInterface;

class AdminAiTest extends ApiTestCase
{
    private function basePayload(array $overrides = []): array
    {
        return array_merge([
            'feature' => 'service_description',
            'subject' => 'قصّة كلاسيكية',
            'tone' => 'warm',
            'locale' => 'ar',
            'length' => 'medium',
            'keywords' => ['حلاقة', 'رام الله'],
        ], $overrides);
    }

    public function test_editor_can_generate_a_service_description_without_saving_content(): void
    {
        $this->freezeLocal('2026-12-22 09:00:00');
        $this->actingAsEditor();

        $counts = [
            'posts' => Post::query()->count(),
            'services' => Service::query()->count(),
            'pages' => Page::query()->count(),
        ];

        $response = $this->postJson('/api/v1/admin/ai/generate', $this->basePayload())->assertOk();

        $response->assertJsonPath('success', true)
            ->assertJsonPath('data.feature', 'service_description')
            ->assertJsonPath('data.content_type', 'service')
            ->assertJsonPath('data.provider', 'fake')
            ->assertJsonPath('data.model', 'fake-qasah-v1');

        $variants = $response->json('data.variants');
        $this->assertCount(1, $variants);
        $this->assertSame('ar', $variants[0]['locale']);
        foreach (['summary', 'meta_title', 'meta_description', 'body', 'suggested_keywords'] as $field) {
            $this->assertNotNull($variants[0][$field], "Variant field {$field} should be populated.");
        }
        $this->assertStringContainsString('قصّة كلاسيكية', $variants[0]['body']);
        $this->assertContains('حلاقة', $variants[0]['suggested_keywords']);

        $this->assertIsArray($response->json('data.usage'));
        $generationId = $response->json('data.generation_id');

        // Audit row recorded for the editor.
        $generation = AiGeneration::query()->findOrFail($generationId);
        $this->assertSame($this->editor()->id, $generation->user_id);
        $this->assertSame('success', $generation->status->value);
        $this->assertSame('service_description', $generation->feature->value);
        $this->assertSame('ar', $generation->locale);
        $this->assertSame('warm', $generation->tone);
        $this->assertSame('قصّة كلاسيكية', $generation->input_snapshot['subject']);
        $this->assertCount(2, $generation->input_snapshot['keywords']);

        // No content was created or modified.
        $this->assertSame($counts['posts'], Post::query()->count());
        $this->assertSame($counts['services'], Service::query()->count());
        $this->assertSame($counts['pages'], Page::query()->count());
    }

    public function test_both_locales_yield_two_variants_and_english_works(): void
    {
        $this->actingAsAdmin();

        $both = $this->postJson('/api/v1/admin/ai/generate', $this->basePayload([
            'feature' => 'article_draft',
            'subject' => 'Winter beard care',
            'tone' => 'professional',
            'locale' => 'both',
            'length' => 'long',
        ]))->assertOk();

        $variants = $both->json('data.variants');
        $this->assertCount(2, $variants);
        $this->assertSame(['ar', 'en'], array_column($variants, 'locale'));
        $this->assertStringContainsString('Winter beard care', $variants[1]['body']);

        $english = $this->postJson('/api/v1/admin/ai/generate', $this->basePayload([
            'subject' => 'Skin fade basics',
            'locale' => 'en',
            'length' => 'short',
        ]))->assertOk();

        $this->assertStringContainsString('Skin fade basics', $english->json('data.variants.0.body'));
    }

    public function test_seo_summary_and_improve_text_variants(): void
    {
        $this->actingAsAdmin();

        $seo = $this->postJson('/api/v1/admin/ai/generate', $this->basePayload([
            'feature' => 'seo_metadata',
            'content_type' => 'page',
            'subject' => 'من نحن',
        ]))->assertOk();

        $variant = $seo->json('data.variants.0');
        $this->assertNotNull($variant['meta_title']);
        $this->assertNotNull($variant['meta_description']);
        $this->assertNotNull($variant['suggested_keywords']);
        $this->assertNull($variant['summary']);
        $this->assertNull($variant['body']);

        $summary = $this->postJson('/api/v1/admin/ai/generate', $this->basePayload([
            'feature' => 'summary',
            'subject' => 'دليل العناية باللحية',
        ]))->assertOk();
        $this->assertNotNull($summary->json('data.variants.0.summary'));
        $this->assertNull($summary->json('data.variants.0.body'));

        $improve = $this->postJson('/api/v1/admin/ai/generate', $this->basePayload([
            'feature' => 'improve_text',
            'subject' => null,
            'existing_text' => 'نص قديم يحتاج إلى تحسين. جملة ثانية هنا.',
        ]))->assertOk();
        $this->assertNotNull($improve->json('data.variants.0.body'));
        $this->assertNotNull($improve->json('data.variants.0.summary'));
        $this->assertNull($improve->json('data.variants.0.meta_title'));
    }

    public function test_generate_validates_payloads(): void
    {
        $this->actingAsAdmin();

        $this->postJson('/api/v1/admin/ai/generate', [])
            ->assertStatus(422)
            ->assertJsonStructure(['errors' => ['feature', 'tone', 'locale', 'length']]);

        // Subject required for non-improve features.
        $this->postJson('/api/v1/admin/ai/generate', $this->basePayload(['subject' => null]))
            ->assertStatus(422)->assertJsonStructure(['errors' => ['subject']]);

        // Existing text required for improve_text.
        $this->postJson('/api/v1/admin/ai/generate', $this->basePayload([
            'feature' => 'improve_text',
        ]))->assertStatus(422)->assertJsonStructure(['errors' => ['existing_text']]);

        // Enums.
        $this->postJson('/api/v1/admin/ai/generate', $this->basePayload([
            'feature' => 'poem',
        ]))->assertStatus(422)->assertJsonStructure(['errors' => ['feature']]);
        $this->postJson('/api/v1/admin/ai/generate', $this->basePayload([
            'tone' => 'sarcastic',
        ]))->assertStatus(422)->assertJsonStructure(['errors' => ['tone']]);
        $this->postJson('/api/v1/admin/ai/generate', $this->basePayload([
            'locale' => 'fr',
        ]))->assertStatus(422)->assertJsonStructure(['errors' => ['locale']]);
        $this->postJson('/api/v1/admin/ai/generate', $this->basePayload([
            'length' => 'huge',
        ]))->assertStatus(422)->assertJsonStructure(['errors' => ['length']]);

        // Too many keywords / long keyword.
        $this->postJson('/api/v1/admin/ai/generate', $this->basePayload([
            'keywords' => array_map(fn ($i) => 'keyword-'.$i, range(1, 11)),
        ]))->assertStatus(422)->assertJsonStructure(['errors' => ['keywords']]);
        $this->postJson('/api/v1/admin/ai/generate', $this->basePayload([
            'keywords' => [str_repeat('ك', 41)],
        ]))->assertStatus(422)->assertJsonStructure(['errors' => ['keywords.0']]);

        // Category must match content type; pages cannot have categories.
        $postCategory = Category::query()->where('type', 'post')->firstOrFail();
        $this->postJson('/api/v1/admin/ai/generate', $this->basePayload([
            'content_type' => 'service',
            'category_id' => $postCategory->id,
        ]))->assertStatus(422)->assertJsonStructure(['errors' => ['category_id']]);

        $this->postJson('/api/v1/admin/ai/generate', $this->basePayload([
            'content_type' => 'page',
            'category_id' => $postCategory->id,
        ]))->assertStatus(422)->assertJsonStructure(['errors' => ['category_id']]);

        $this->assertSame(0, AiGeneration::query()->count());
    }

    public function test_provider_timeout_is_wrapped_and_audited(): void
    {
        $this->actingAsEditor();

        $this->app->instance(AiProviderInterface::class, new class implements AiProviderInterface
        {
            public function generate(array $input): array
            {
                throw new AiProviderException('TIMEOUT');
            }
        });

        $this->postJson('/api/v1/admin/ai/generate', $this->basePayload())
            ->assertStatus(503)
            ->assertJsonPath('error.code', 'AI_GENERATION_FAILED');

        $failed = AiGeneration::query()->latest('id')->firstOrFail();
        $this->assertSame('failed', $failed->status->value);
        $this->assertSame('TIMEOUT', $failed->error_code);
        $this->assertSame($this->editor()->id, $failed->user_id);
    }

    public function test_provider_refusal_maps_to_422_and_rejected_audit(): void
    {
        $this->actingAsEditor();

        $this->app->instance(AiProviderInterface::class, new class implements AiProviderInterface
        {
            public function generate(array $input): array
            {
                throw new AiProviderException('REFUSED');
            }
        });

        $this->postJson('/api/v1/admin/ai/generate', $this->basePayload())
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'AI_REFUSED');

        $rejected = AiGeneration::query()->latest('id')->firstOrFail();
        $this->assertSame('rejected', $rejected->status->value);
        $this->assertSame('REFUSED', $rejected->error_code);
    }

    public function test_unexpected_provider_errors_are_logged_as_failed(): void
    {
        $this->actingAsEditor();

        $this->app->instance(AiProviderInterface::class, new class implements AiProviderInterface
        {
            public function generate(array $input): array
            {
                throw new \RuntimeException('boom');
            }
        });

        $this->postJson('/api/v1/admin/ai/generate', $this->basePayload())
            ->assertStatus(503)->assertJsonPath('error.code', 'AI_GENERATION_FAILED');

        $internal = AiGeneration::query()->latest('id')->firstOrFail();
        $this->assertSame('failed', $internal->status->value);
        $this->assertSame('INTERNAL_ERROR', $internal->error_code);
    }

    public function test_daily_limit_is_enforced_by_the_service(): void
    {
        config(['qasah.ai.daily_limit' => 2]);
        $this->actingAsEditor();

        $this->postJson('/api/v1/admin/ai/generate', $this->basePayload())->assertOk();
        $this->postJson('/api/v1/admin/ai/generate', $this->basePayload([
            'subject' => 'موضوع ثانٍ',
        ]))->assertOk();

        $limited = $this->postJson('/api/v1/admin/ai/generate', $this->basePayload())
            ->assertStatus(429)
            ->assertJsonPath('error.code', 'AI_LIMIT_EXCEEDED')
            ->assertJsonPath('error.details.scope', 'daily')
            ->assertJsonPath('error.details.limit', 2)
            ->assertHeader('Retry-After');

        $this->assertGreaterThan(0, $limited->json('error.details.retry_after_seconds'));
        $this->assertSame(2, AiGeneration::query()->count());
    }

    public function test_hourly_limit_is_enforced_by_the_router(): void
    {
        $this->actingAsEditor();

        for ($i = 0; $i < 20; $i++) {
            $this->postJson('/api/v1/admin/ai/generate', $this->basePayload([
                'subject' => 'موضوع '.$i,
            ]))->assertOk();
        }

        $this->postJson('/api/v1/admin/ai/generate', $this->basePayload(['subject' => 'الموضوع الأخير']))
            ->assertStatus(429)
            ->assertJsonPath('error.code', 'AI_LIMIT_EXCEEDED')
            ->assertJsonPath('error.details.scope', 'hourly')
            ->assertJsonPath('error.details.limit', 20)
            ->assertHeader('Retry-After');

        // Only the 20 successful calls are stored.
        $this->assertSame(20, AiGeneration::query()->count());
    }

    public function test_history_is_scoped_by_role(): void
    {
        $this->actingAsEditor();
        $editorGeneration = $this->postJson('/api/v1/admin/ai/generate', $this->basePayload())->assertOk();

        $this->actingAsAdmin();
        $adminGeneration = $this->postJson('/api/v1/admin/ai/generate', $this->basePayload([
            'feature' => 'seo_metadata',
            'subject' => 'عنوان SEO',
        ]))->assertOk();

        // Admin sees everything, with the author attached.
        $all = $this->getJson('/api/v1/admin/ai/generations')->assertOk();
        $all->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.id', $adminGeneration->json('data.generation_id'))
            ->assertJsonPath('data.0.user.name', 'مدير قصّة ستوديو')
            ->assertJsonPath('data.1.user.name', $this->editor()->name);

        $this->getJson('/api/v1/admin/ai/generations?user_id='.$this->editor()->id)->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $editorGeneration->json('data.generation_id'));

        $this->getJson('/api/v1/admin/ai/generations?feature=seo_metadata')->assertOk()
            ->assertJsonCount(1, 'data');

        $this->getJson('/api/v1/admin/ai/generations?status=success')->assertOk()
            ->assertJsonPath('meta.total', 2);

        // Editor sees only their own rows and cannot request the admin's.
        $this->actingAsEditor();
        $this->getJson('/api/v1/admin/ai/generations')->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $editorGeneration->json('data.generation_id'))
            ->assertJsonPath('data.0.user.id', $this->editor()->id);

        $this->getJson('/api/v1/admin/ai/generations?user_id='.$this->admin()->id)
            ->assertStatus(403)->assertJsonPath('error.code', 'FORBIDDEN');

        $this->getJson('/api/v1/admin/ai/generations/'.$adminGeneration->json('data.generation_id'))
            ->assertNotFound()->assertJsonPath('error.code', 'NOT_FOUND');

        $editorShow = $this->getJson('/api/v1/admin/ai/generations/'.$editorGeneration->json('data.generation_id'))->assertOk();
        $editorShow->assertJsonPath('data.generation.id', $editorGeneration->json('data.generation_id'))
            ->assertJsonStructure(['data' => ['generation' => ['input_snapshot', 'output' => ['variants']]]]);

        // Admin detail includes snapshot + output.
        $this->actingAsAdmin();
        $this->getJson('/api/v1/admin/ai/generations/'.$adminGeneration->json('data.generation_id'))->assertOk()
            ->assertJsonPath('data.generation.input_snapshot.subject', 'عنوان SEO')
            ->assertJsonPath('data.generation.output.variants.0.locale', 'ar');
    }

    public function test_ai_requires_authentication(): void
    {
        $this->getJson('/api/v1/admin/ai/generations')->assertUnauthorized()->assertJsonPath('error.code', 'UNAUTHENTICATED');
        $this->postJson('/api/v1/admin/ai/generate', $this->basePayload())->assertUnauthorized();
    }
}
