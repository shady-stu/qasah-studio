<?php

namespace App\Services\Ai;

use App\Enums\AiFeature;
use App\Enums\AiStatus;
use App\Exceptions\AiProviderException;
use App\Exceptions\ApiException;
use App\Models\AiGeneration;
use App\Models\User;
use Carbon\CarbonImmutable;
use Throwable;

class AiContentAssistantService
{
    public function __construct(
        private AiProviderInterface $provider,
        private AiOutputValidator $validator,
    ) {}

    /**
     * Generate editable suggestions. Never creates or updates pages/posts/services.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function generate(array $data, User $user): array
    {
        $feature = (string) $data['feature'];
        $locale = (string) ($data['locale'] ?? 'ar');
        $contentType = $data['content_type'] ?? ($feature === AiFeature::ServiceDescription->value ? 'service' : 'post');
        $providerName = (string) config('qasah.ai.provider', 'gemini');
        $defaultModel = match ($providerName) {
            'openai' => (string) config('qasah.ai.openai_default_model', 'gpt-4o-mini'),
            'openrouter' => (string) config('qasah.ai.openrouter_default_model', 'openai/gpt-4o-mini'),
            'fake' => 'fake-qasah-v1',
            default => (string) config('qasah.ai.gemini_default_model', 'gemini-2.5-flash'),
        };
        $modelName = (string) (config('qasah.ai.model') ?: $defaultModel);

        $snapshot = array_filter([
            'feature' => $feature,
            'content_type' => $contentType,
            'subject' => $data['subject'] ?? null,
            'category_id' => isset($data['category_id']) ? (int) $data['category_id'] : null,
            'branch_id' => isset($data['branch_id']) ? (int) $data['branch_id'] : null,
            'tone' => $data['tone'] ?? null,
            'audience' => $data['audience'] ?? null,
            'keywords' => $data['keywords'] ?? [],
            'locale' => $locale,
            'length' => $data['length'] ?? 'medium',
            'existing_text' => $data['existing_text'] ?? null,
            'instructions' => $data['instructions'] ?? null,
        ], fn ($value) => $value !== null && $value !== []);

        $inputHash = hash('sha256', json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        $this->enforceDailyLimit($user);

        $generationInput = array_merge($snapshot, ['content_type' => $contentType]);
        $started = hrtime(true);

        try {
            $raw = $this->provider->generate($generationInput);
            $variants = $this->validator->validateAndNormalize($raw, $generationInput);
            $latency = (int) round((hrtime(true) - $started) / 1_000_000);
            $model = (string) ($raw['model'] ?? $modelName);

            $generation = AiGeneration::query()->create([
                'user_id' => $user->id,
                'feature' => $feature,
                'provider' => $providerName,
                'model' => $model,
                'tone' => $data['tone'] ?? null,
                'locale' => $locale,
                'content_type' => $contentType,
                'input_hash' => $inputHash,
                'input_snapshot' => $snapshot,
                'output' => ['variants' => $variants],
                'status' => AiStatus::Success->value,
                'prompt_tokens' => $raw['prompt_tokens'] ?? null,
                'completion_tokens' => $raw['completion_tokens'] ?? null,
                'latency_ms' => $latency,
            ]);

            return [
                'generation_id' => $generation->id,
                'feature' => $feature,
                'content_type' => $contentType,
                'provider' => $providerName,
                'model' => $model,
                'variants' => $variants,
                'usage' => [
                    'prompt_tokens' => $generation->prompt_tokens,
                    'completion_tokens' => $generation->completion_tokens,
                    'latency_ms' => $latency,
                ],
                'created_at' => now()->utc()->format('Y-m-d\TH:i:s\Z'),
            ];
        } catch (AiProviderException $e) {
            $latency = (int) round((hrtime(true) - $started) / 1_000_000);
            $refused = $e->errorCode === 'REFUSED';

            $this->logFailure($user, $feature, $providerName, $modelName, $snapshot, $inputHash, $e->errorCode, $latency);

            if ($refused) {
                throw new ApiException(422, 'AI_REFUSED', __('api.ai.refused'));
            }

            $message = $e->errorCode === 'NOT_CONFIGURED' ? __('api.ai.not_configured') : __('api.ai.generation_failed');
            throw new ApiException(503, 'AI_GENERATION_FAILED', $message);
        } catch (Throwable $e) {
            $latency = (int) round((hrtime(true) - $started) / 1_000_000);
            $this->logFailure($user, $feature, $providerName, $modelName, $snapshot, $inputHash, 'INTERNAL_ERROR', $latency);
            report($e);

            throw new ApiException(503, 'AI_GENERATION_FAILED', __('api.ai.generation_failed'));
        }
    }

    private function enforceDailyLimit(User $user): void
    {
        $limit = (int) config('qasah.ai.daily_limit', 60);
        if ($limit <= 0) {
            return;
        }

        $tz = (string) config('qasah.business_timezone', 'Asia/Hebron');
        $now = CarbonImmutable::now($tz);
        $startOfDayUtc = $now->startOfDay()->utc();
        $nextDayUtc = $now->startOfDay()->addDay()->utc();

        $used = AiGeneration::query()
            ->where('user_id', $user->id)
            ->where('created_at', '>=', $startOfDayUtc)
            ->where('created_at', '<', $nextDayUtc)
            ->count();

        if ($used >= $limit) {
            $retryAfter = max(1, (int) ceil(now()->diffInSeconds($nextDayUtc, false)));
            throw new ApiException(
                429,
                'AI_LIMIT_EXCEEDED',
                __('api.ai.limit_exceeded'),
                ['scope' => 'daily', 'limit' => $limit, 'retry_after_seconds' => $retryAfter],
                null,
                null,
                ['Retry-After' => (string) $retryAfter]
            );
        }
    }

    /** @param array<string, mixed> $snapshot */
    private function logFailure(
        User $user,
        string $feature,
        string $provider,
        string $model,
        array $snapshot,
        string $inputHash,
        string $errorCode,
        int $latency,
    ): void {
        try {
            AiGeneration::query()->create([
                'user_id' => $user->id,
                'feature' => $feature,
                'provider' => $provider,
                'model' => $model,
                'tone' => $snapshot['tone'] ?? null,
                'locale' => $snapshot['locale'] ?? 'ar',
                'content_type' => $snapshot['content_type'] ?? null,
                'input_hash' => $inputHash,
                'input_snapshot' => $snapshot,
                'output' => null,
                'status' => $errorCode === 'REFUSED' ? AiStatus::Rejected->value : AiStatus::Failed->value,
                'error_code' => $errorCode,
                'latency_ms' => $latency,
            ]);
        } catch (Throwable $e) {
            logger()->warning('Failed to write ai_generations audit row', ['error' => $e->getMessage()]);
        }
    }
}
