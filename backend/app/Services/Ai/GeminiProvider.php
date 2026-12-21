<?php

namespace App\Services\Ai;

use App\Exceptions\AiProviderException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Throwable;

class GeminiProvider implements AiProviderInterface
{
    public function __construct(
        private string $apiKey,
        private string $model,
        private string $baseUrl,
        private int $maxTokens,
    ) {}

    /** @param array<string, mixed> $input */
    public function generate(array $input): array
    {
        if (trim($this->apiKey) === '') {
            throw new AiProviderException('NOT_CONFIGURED', 'AI provider API key is missing.');
        }

        $prompt = new AiPromptBuilder;
        $url = rtrim($this->baseUrl, '/').'/models/'.rawurlencode($this->model).':generateContent';

        try {
            $response = Http::timeout((int) config('qasah.ai.timeout', 25))
                ->acceptJson()
                ->withHeaders(['x-goog-api-key' => $this->apiKey])
                ->post($url, [
                    'system_instruction' => ['parts' => [['text' => $prompt->system()]]],
                    'contents' => [[
                        'role' => 'user',
                        'parts' => [['text' => $prompt->user($input)]],
                    ]],
                    'generationConfig' => [
                        'temperature' => 0.7,
                        'maxOutputTokens' => $this->maxTokens,
                        'responseMimeType' => 'application/json',
                    ],
                ]);
        } catch (ConnectionException $e) {
            $message = $e->getMessage();
            throw new AiProviderException(str_contains(strtolower($message), 'timed out') || str_contains($message, 'cURL error 28') ? 'TIMEOUT' : 'UPSTREAM_ERROR', 'Gemini connection failure.');
        } catch (Throwable $e) {
            throw new AiProviderException('UPSTREAM_ERROR', 'Gemini request failed.');
        }

        if (in_array($response->status(), [401, 403], true)) {
            throw new AiProviderException('NOT_CONFIGURED', 'Gemini rejected the configured API key.');
        }
        if ($response->status() === 429) {
            throw new AiProviderException('RATE_LIMITED', 'Gemini rate limit reached.');
        }
        if (! $response->successful()) {
            throw new AiProviderException('UPSTREAM_ERROR', 'Gemini returned HTTP '.$response->status().'.');
        }

        $data = $response->json();
        if (! is_array($data)) {
            throw new AiProviderException('INVALID_OUTPUT', 'Gemini returned a non-JSON response.');
        }

        if (! empty($data['promptFeedback']['blockReason'])) {
            throw new AiProviderException('REFUSED', 'Gemini blocked the prompt.');
        }

        $candidate = $data['candidates'][0] ?? null;
        if (! is_array($candidate)) {
            throw new AiProviderException('INVALID_OUTPUT', 'Gemini returned no candidates.');
        }

        $finishReason = strtoupper((string) ($candidate['finishReason'] ?? ''));
        if (in_array($finishReason, ['SAFETY', 'PROHIBITED_CONTENT', 'BLOCKLIST', 'SPII', 'RECITATION'], true)) {
            throw new AiProviderException('REFUSED', 'Gemini refused to answer.');
        }

        $text = '';
        foreach (($candidate['content']['parts'] ?? []) as $part) {
            if (is_array($part) && isset($part['text']) && is_string($part['text'])) {
                $text .= $part['text'];
            }
        }
        if (trim($text) === '') {
            throw new AiProviderException('INVALID_OUTPUT', 'Gemini returned empty text.');
        }

        $decoded = AiJson::decode($text);
        $usage = is_array($data['usageMetadata'] ?? null) ? $data['usageMetadata'] : [];

        return [
            'variants' => $decoded['variants'] ?? [],
            'prompt_tokens' => isset($usage['promptTokenCount']) ? (int) $usage['promptTokenCount'] : null,
            'completion_tokens' => isset($usage['candidatesTokenCount']) ? (int) $usage['candidatesTokenCount'] : null,
            'model' => $this->model,
        ];
    }
}
