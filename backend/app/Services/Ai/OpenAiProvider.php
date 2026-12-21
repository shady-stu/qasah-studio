<?php

namespace App\Services\Ai;

use App\Exceptions\AiProviderException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Throwable;

class OpenAiProvider implements AiProviderInterface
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
        $url = rtrim($this->baseUrl, '/').'/chat/completions';

        try {
            $response = Http::timeout((int) config('qasah.ai.timeout', 25))
                ->acceptJson()
                ->withToken($this->apiKey)
                ->post($url, [
                    'model' => $this->model,
                    'messages' => [
                        ['role' => 'system', 'content' => $prompt->system()],
                        ['role' => 'user', 'content' => $prompt->user($input)],
                    ],
                    'temperature' => 0.7,
                    'max_tokens' => $this->maxTokens,
                    'response_format' => ['type' => 'json_object'],
                ]);
        } catch (ConnectionException $e) {
            $message = $e->getMessage();
            throw new AiProviderException(str_contains(strtolower($message), 'timed out') || str_contains($message, 'cURL error 28') ? 'TIMEOUT' : 'UPSTREAM_ERROR', 'OpenAI connection failure.');
        } catch (Throwable $e) {
            throw new AiProviderException('UPSTREAM_ERROR', 'OpenAI request failed.');
        }

        if (in_array($response->status(), [401, 403], true)) {
            throw new AiProviderException('NOT_CONFIGURED', 'OpenAI rejected the configured API key.');
        }
        if ($response->status() === 429) {
            throw new AiProviderException('RATE_LIMITED', 'OpenAI rate limit reached.');
        }
        if (! $response->successful()) {
            throw new AiProviderException('UPSTREAM_ERROR', 'OpenAI returned HTTP '.$response->status().'.');
        }

        $data = $response->json();
        if (! is_array($data)) {
            throw new AiProviderException('INVALID_OUTPUT', 'OpenAI returned a non-JSON response.');
        }

        $choice = $data['choices'][0] ?? null;
        if (! is_array($choice)) {
            throw new AiProviderException('INVALID_OUTPUT', 'OpenAI returned no choices.');
        }

        if (strtolower((string) ($choice['finish_reason'] ?? '')) === 'content_filter' || ! empty($choice['message']['refusal'])) {
            throw new AiProviderException('REFUSED', 'OpenAI refused to answer.');
        }

        $text = $choice['message']['content'] ?? '';
        if (! is_string($text) || trim($text) === '') {
            throw new AiProviderException('INVALID_OUTPUT', 'OpenAI returned empty text.');
        }

        $decoded = AiJson::decode($text);
        $usage = is_array($data['usage'] ?? null) ? $data['usage'] : [];

        return [
            'variants' => $decoded['variants'] ?? [],
            'prompt_tokens' => isset($usage['prompt_tokens']) ? (int) $usage['prompt_tokens'] : null,
            'completion_tokens' => isset($usage['completion_tokens']) ? (int) $usage['completion_tokens'] : null,
            'model' => $this->model,
        ];
    }
}
