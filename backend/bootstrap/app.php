<?php

use App\Exceptions\ApiException;
use App\Http\Middleware\AssignRequestId;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\ForceJsonResponse;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetApiLocale;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->append(SecurityHeaders::class);
        $middleware->statefulApi();

        $middleware->api(
            prepend: [
                AssignRequestId::class,
                ForceJsonResponse::class,
                SetApiLocale::class,
            ]
        );

        $middleware->alias([
            'active' => EnsureUserIsActive::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->shouldRenderJsonWhen(function (Request $request, Throwable $e) {
            return $request->is('api/*') || $request->expectsJson();
        });

        $exceptions->render(function (ApiException $e, Request $request) {
            return ApiResponse::error(
                $e->status,
                $e->errorCode,
                $e->getMessage(),
                $e->errors,
                $e->details,
                $e->meta,
                $e->headers
            );
        });

        $exceptions->render(function (ValidationException $e, Request $request) {
            $errors = $e->errors();
            $first = collect($errors)->flatten()->first() ?: __('api.errors.validation');

            return ApiResponse::error(422, 'VALIDATION_ERROR', (string) $first, $errors);
        });

        $exceptions->render(function (AuthenticationException $e, Request $request) {
            return ApiResponse::error(401, 'UNAUTHENTICATED', __('api.auth.unauthenticated'));
        });

        $exceptions->render(function (AuthorizationException $e, Request $request) {
            return ApiResponse::error(403, 'FORBIDDEN', __('api.errors.forbidden'));
        });

        $exceptions->render(function (AccessDeniedHttpException $e, Request $request) {
            return ApiResponse::error(403, 'FORBIDDEN', __('api.errors.forbidden'));
        });

        $exceptions->render(function (ModelNotFoundException $e, Request $request) {
            return ApiResponse::error(404, 'NOT_FOUND', __('api.errors.not_found'));
        });

        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            return ApiResponse::error(404, 'NOT_FOUND', __('api.errors.not_found'));
        });

        $exceptions->render(function (MethodNotAllowedHttpException $e, Request $request) {
            return ApiResponse::error(405, 'METHOD_NOT_ALLOWED', __('api.errors.method_not_allowed'));
        });

        $exceptions->render(function (HttpResponseException $e, Request $request) {
            return $e->getResponse();
        });

        $exceptions->render(function (ThrottleRequestsException $e, Request $request) {
            $headers = $e->getHeaders();
            $retryAfter = isset($headers['Retry-After']) ? (int) $headers['Retry-After'] : null;

            return ApiResponse::error(
                429,
                'RATE_LIMITED',
                __('api.errors.rate_limited'),
                null,
                null,
                $retryAfter ? ['retry_after_seconds' => $retryAfter] : null,
                $headers
            );
        });

        $exceptions->render(function (HttpExceptionInterface $e, Request $request) {
            $status = $e->getStatusCode();

            return match ($status) {
                403 => ApiResponse::error(403, 'FORBIDDEN', __('api.errors.forbidden')),
                404 => ApiResponse::error(404, 'NOT_FOUND', __('api.errors.not_found')),
                419 => ApiResponse::error(419, 'CSRF_TOKEN_MISMATCH', __('api.errors.csrf_mismatch')),
                415 => ApiResponse::error(415, 'UNSUPPORTED_MEDIA_TYPE', __('api.errors.unsupported_media_type')),
                429 => ApiResponse::error(429, 'RATE_LIMITED', __('api.errors.rate_limited')),
                default => ApiResponse::error(
                    $status >= 400 && $status < 600 ? $status : 400,
                    $status === 400 ? 'BAD_REQUEST' : 'SERVER_ERROR',
                    $status === 400 ? __('api.errors.bad_request') : __('api.errors.server_error')
                ),
            };
        });

        $exceptions->render(function (Throwable $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            $requestId = $request->attributes->get('request_id');
            logger()->error('Unhandled API exception', [
                'request_id' => $requestId,
                'exception' => $e::class,
                'message' => $e->getMessage(),
                'file' => $e->getFile().':'.$e->getLine(),
            ]);

            return ApiResponse::error(500, 'SERVER_ERROR', __('api.errors.server_error'));
        });
    })->create();
