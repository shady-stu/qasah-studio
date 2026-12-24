<?php

namespace Tests\Unit;

use App\Exceptions\AiProviderException;
use App\Services\Ai\AiProviderInterface;
use App\Services\Ai\GeminiProvider;
use App\Services\Ai\OpenAiProvider;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Contract tests for the REAL AI provider transports.
 *
 * Http::fake() mocks only the HTTP layer (no live network call, no real key):
 * these tests pin the request shape each provider must send to its real API
 * (endpoint, auth header, JSON mode) and how responses/errors map back to
 * AiProviderException codes consumed by AiContentAssistantService.
 */
class AiProvidersHttpTest extends TestCase
{
    /** @return array<string, mixed> */
    private function input(): array
    {
        return [
            'feature' => 'service_description',
            'content_type' => 'service',
            'subject' => 'Groom package',
            'tone' => 'premium',
            'locale' => 'ar',
            'length' => 'medium',
            'keywords' => ['groom'],
        ];
    }

    private function variantsJson(): string
    {
        return json_encode([
            'variants' => [[
                'locale' => 'ar',
                'summary' => 'ملخص الباقة',
                'meta_title' => 'باقة العريس',
                'meta_description' => 'وصف قصير',
                'body' => 'نص الباقة',
                'suggested_keywords' => ['groom'],
            ]],
        ], JSON_UNESCAPED_UNICODE);
    }

    private function expectCode(string $code, callable $fn): void
    {
        try {
            $fn();
            $this->fail("Expected AiProviderException with code {$code}.");
        } catch (AiProviderException $e) {
            $this->assertSame($code, $e->errorCode);
        }
    }

    public function test_gemini_sends_real_api_request_and_parses_usage(): void
    {
        Http::fake(['*' => Http::response([
            'candidates' => [[
                'finishReason' => 'STOP',
                'content' => ['parts' => [['text' => $this->variantsJson()]]],
            ]],
            'usageMetadata' => ['promptTokenCount' => 42, 'candidatesTokenCount' => 17],
        ], 200)]);

        $provider = new GeminiProvider('test-key', 'gemini-2.5-flash', 'https://generativelanguage.googleapis.com/v1beta', 2000);
        $result = $provider->generate($this->input());

        $this->assertSame('gemini-2.5-flash', $result['model']);
        $this->assertSame(42, $result['prompt_tokens']);
        $this->assertSame(17, $result['completion_tokens']);
        $this->assertSame('ar', $result['variants'][0]['locale']);

        Http::assertSent(function (Request $request) {
            $data = $request->data();

            return str_contains($request->url(), 'generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent')
                && $request->hasHeader('x-goog-api-key', 'test-key')
                && ($data['generationConfig']['responseMimeType'] ?? null) === 'application/json'
                && ($data['generationConfig']['maxOutputTokens'] ?? null) === 2000;
        });
    }

    public function test_gemini_maps_401_to_not_configured(): void
    {
        Http::fake(['*' => Http::response(['error' => ['message' => 'bad key']], 401)]);

        $provider = new GeminiProvider('bad-key', 'gemini-2.5-flash', 'https://generativelanguage.googleapis.com/v1beta', 2000);

        $this->expectCode('NOT_CONFIGURED', fn () => $provider->generate($this->input()));
    }

    public function test_gemini_maps_429_to_rate_limited(): void
    {
        Http::fake(['*' => Http::response(['error' => ['message' => 'quota']], 429)]);

        $provider = new GeminiProvider('test-key', 'gemini-2.5-flash', 'https://generativelanguage.googleapis.com/v1beta', 2000);

        $this->expectCode('RATE_LIMITED', fn () => $provider->generate($this->input()));
    }

    public function test_gemini_maps_safety_finish_reason_to_refused(): void
    {
        Http::fake(['*' => Http::response([
            'candidates' => [[
                'finishReason' => 'SAFETY',
                'content' => ['parts' => [['text' => '']]],
            ]],
        ], 200)]);

        $provider = new GeminiProvider('test-key', 'gemini-2.5-flash', 'https://generativelanguage.googleapis.com/v1beta', 2000);

        $this->expectCode('REFUSED', fn () => $provider->generate($this->input()));
    }

    public function test_gemini_maps_empty_candidates_to_invalid_output(): void
    {
        Http::fake(['*' => Http::response(['candidates' => []], 200)]);

        $provider = new GeminiProvider('test-key', 'gemini-2.5-flash', 'https://generativelanguage.googleapis.com/v1beta', 2000);

        $this->expectCode('INVALID_OUTPUT', fn () => $provider->generate($this->input()));
    }

    public function test_gemini_missing_key_never_calls_http(): void
    {
        Http::fake();
        $provider = new GeminiProvider('', 'gemini-2.5-flash', 'https://generativelanguage.googleapis.com/v1beta', 2000);

        $this->expectCode('NOT_CONFIGURED', fn () => $provider->generate($this->input()));
        Http::assertNothingSent();
    }

    public function test_openai_sends_bearer_request_and_parses_usage(): void
    {
        Http::fake(['*' => Http::response([
            'choices' => [[
                'finish_reason' => 'stop',
                'message' => ['content' => $this->variantsJson()],
            ]],
            'usage' => ['prompt_tokens' => 31, 'completion_tokens' => 12],
        ], 200)]);

        $provider = new OpenAiProvider('test-key', 'gpt-4o-mini', 'https://api.openai.com/v1', 1500);
        $result = $provider->generate($this->input());

        $this->assertSame('gpt-4o-mini', $result['model']);
        $this->assertSame(31, $result['prompt_tokens']);
        $this->assertSame(12, $result['completion_tokens']);
        $this->assertSame('ar', $result['variants'][0]['locale']);

        Http::assertSent(function (Request $request) {
            $data = $request->data();

            return str_contains($request->url(), 'api.openai.com/v1/chat/completions')
                && $request->hasHeader('Authorization', 'Bearer test-key')
                && ($data['model'] ?? null) === 'gpt-4o-mini'
                && (($data['response_format']['type'] ?? null) === 'json_object');
        });
    }

    public function test_openai_maps_content_filter_to_refused(): void
    {
        Http::fake(['*' => Http::response([
            'choices' => [[
                'finish_reason' => 'content_filter',
                'message' => ['content' => ''],
            ]],
        ], 200)]);

        $provider = new OpenAiProvider('test-key', 'gpt-4o-mini', 'https://api.openai.com/v1', 1500);

        $this->expectCode('REFUSED', fn () => $provider->generate($this->input()));
    }

    public function test_openrouter_binding_uses_openai_compatible_endpoint(): void
    {
        config([
            'qasah.ai.provider' => 'openrouter',
            'qasah.ai.api_key' => 'or-test-key',
            'qasah.ai.model' => '',
            'qasah.ai.openrouter_base_url' => 'https://openrouter.ai/api/v1',
            'qasah.ai.openrouter_default_model' => 'openai/gpt-4o-mini',
            'qasah.ai.max_output_tokens' => 2000,
        ]);

        Http::fake(['*' => Http::response([
            'choices' => [[
                'finish_reason' => 'stop',
                'message' => ['content' => $this->variantsJson()],
            ]],
            'usage' => ['prompt_tokens' => 28, 'completion_tokens' => 9],
        ], 200)]);

        $provider = app(AiProviderInterface::class);
        $this->assertInstanceOf(OpenAiProvider::class, $provider);

        $result = $provider->generate($this->input());

        $this->assertSame('openai/gpt-4o-mini', $result['model']);
        $this->assertSame(28, $result['prompt_tokens']);

        Http::assertSent(function (Request $request) {
            $data = $request->data();

            return str_contains($request->url(), 'openrouter.ai/api/v1/chat/completions')
                && $request->hasHeader('Authorization', 'Bearer or-test-key')
                && ($data['model'] ?? null) === 'openai/gpt-4o-mini';
        });
    }
}
