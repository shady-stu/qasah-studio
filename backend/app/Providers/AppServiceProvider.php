<?php

namespace App\Providers;

use App\Enums\UserRole;
use App\Exceptions\AiProviderException;
use App\Models\Page;
use App\Models\Post;
use App\Models\Service;
use App\Services\Ai\AiProviderInterface;
use App\Services\Ai\FakeAiProvider;
use App\Services\Ai\GeminiProvider;
use App\Services\Ai\OpenAiProvider;
use App\Support\ApiResponse;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(AiProviderInterface::class, function ($app) {
            $config = config('qasah.ai');
            $provider = strtolower((string) $config['provider']);

            if ($provider === 'fake') {
                if (! $app->environment(['local', 'testing'])) {
                    throw new \RuntimeException('The fake AI provider is only allowed in local/testing environments.');
                }

                return new FakeAiProvider;
            }

            if ($provider === 'openai') {
                $model = $config['model'] ?: $config['openai_default_model'];

                return new OpenAiProvider(
                    apiKey: (string) $config['api_key'],
                    model: (string) $model,
                    baseUrl: rtrim((string) $config['openai_base_url'], '/'),
                    maxTokens: (int) $config['max_output_tokens'],
                );
            }

            if ($provider === 'openrouter') {
                // OpenRouter exposes an OpenAI-compatible Chat Completions API,
                // so the same transport (Bearer auth, JSON mode, error mapping)
                // applies with its own base URL and namespaced model ids.
                $model = $config['model'] ?: $config['openrouter_default_model'];

                return new OpenAiProvider(
                    apiKey: (string) $config['api_key'],
                    model: (string) $model,
                    baseUrl: rtrim((string) $config['openrouter_base_url'], '/'),
                    maxTokens: (int) $config['max_output_tokens'],
                );
            }

            if ($provider === 'gemini') {
                $model = $config['model'] ?: $config['gemini_default_model'];

                return new GeminiProvider(
                    apiKey: (string) $config['api_key'],
                    model: (string) $model,
                    baseUrl: rtrim((string) $config['gemini_base_url'], '/'),
                    maxTokens: (int) $config['max_output_tokens'],
                );
            }

            throw new \RuntimeException("Unsupported AI_PROVIDER [{$provider}].");
        });
    }

    public function boot(): void
    {
        Relation::morphMap([
            'service' => Service::class,
            'post' => Post::class,
        ]);

        $abilities = [
            'dashboard.view',
            'content.manage',
            'media.manage',
            'inquiries.manage',
            'reviews.manage',
            'ai.use',
            'bookings.manage',
            'schedule.manage',
            'navigation.manage',
            'settings.manage',
            'users.manage',
        ];

        foreach ($abilities as $ability) {
            Gate::define($ability, function ($user) use ($ability) {
                return (bool) ($user->is_active ?? false) && in_array($ability, $user->permissions(), true);
            });
        }

        $this->configureRateLimiting();
    }

    private function configureRateLimiting(): void
    {
        RateLimiter::for('public-read', fn (Request $request) => Limit::perMinute((int) config('qasah.rate_limits.public_read', 120))->by($request->ip()));

        RateLimiter::for('availability', fn (Request $request) => Limit::perMinute(60)->by($request->ip()));

        RateLimiter::for('booking-create', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));

        RateLimiter::for('booking-lookup', fn (Request $request) => Limit::perMinute(20)->by($request->ip()));

        RateLimiter::for('contact-submit', fn (Request $request) => Limit::perMinute(5)->by($request->ip()));

        RateLimiter::for('review-create', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));

        RateLimiter::for('login', function (Request $request) {
            $email = strtolower((string) $request->input('email', ''));

            return Limit::perMinute(5)->by($email.'|'.$request->ip());
        });

        RateLimiter::for('admin', fn (Request $request) => Limit::perMinute(120)->by($request->user()?->id ?: $request->ip()));

        RateLimiter::for('ai', function (Request $request) {
            $limit = (int) config('qasah.ai.hourly_limit', 20);

            return Limit::perHour($limit)
                ->by('ai:'.($request->user()?->id ?: $request->ip()))
                ->response(function (Request $request, array $headers) use ($limit) {
                    $retryAfter = isset($headers['Retry-After']) ? (int) $headers['Retry-After'] : 3600;

                    return ApiResponse::error(
                        429,
                        'AI_LIMIT_EXCEEDED',
                        __('api.ai.limit_exceeded'),
                        null,
                        ['scope' => 'hourly', 'limit' => $limit, 'retry_after_seconds' => $retryAfter],
                        null,
                        $headers
                    );
                });
        });
    }
}
