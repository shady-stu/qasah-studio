<?php

namespace App\Support;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class ApiResponse
{
    public static function success(
        mixed $data,
        ?string $message = null,
        int $status = 200,
        ?array $meta = null,
        ?array $links = null,
        array $headers = []
    ): JsonResponse {
        $payload = ['success' => true];

        if ($message !== null && $message !== '') {
            $payload['message'] = $message;
        }

        $payload['data'] = $data;

        if ($meta !== null) {
            $payload['meta'] = $meta;
        }

        if ($links !== null) {
            $payload['links'] = $links;
        }

        return response()->json($payload, $status, $headers);
    }

    public static function paginated(
        LengthAwarePaginator $paginator,
        array $items,
        ?string $message = null,
        ?array $meta = null,
        array $headers = []
    ): JsonResponse {
        $meta = array_merge([
            'current_page' => $paginator->currentPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
            'last_page' => $paginator->lastPage(),
            'from' => $paginator->firstItem(),
            'to' => $paginator->lastItem(),
        ], $meta ?? []);

        $links = [
            'first' => $paginator->url(1),
            'last' => $paginator->url($paginator->lastPage()),
            'prev' => $paginator->previousPageUrl(),
            'next' => $paginator->nextPageUrl(),
        ];

        return self::success($items, $message, 200, $meta, $links, $headers);
    }

    public static function error(
        int $status,
        string $code,
        string $message,
        ?array $errors = null,
        ?array $details = null,
        ?array $meta = null,
        array $headers = []
    ): JsonResponse {
        $requestId = request()?->attributes->get('request_id');
        if ($requestId === null && ($req = request()) !== null) {
            $candidate = $req->header('X-Request-Id');
            $requestId = (is_string($candidate) && preg_match('/^[A-Za-z0-9_\-]{8,64}$/', $candidate))
                ? $candidate
                : 'req_'.Str::ulid();
            $req->attributes->set('request_id', $requestId);
        }

        $payload = [
            'success' => false,
            'message' => $message,
            'error' => array_filter([
                'code' => $code,
                'details' => $details,
            ], fn ($value) => $value !== null),
        ];

        if ($errors !== null && $errors !== []) {
            $payload['errors'] = $errors;
        }

        $payload['meta'] = array_merge(
            $requestId ? ['request_id' => $requestId] : [],
            $meta ?? []
        );

        if ($requestId) {
            $headers['X-Request-Id'] = $headers['X-Request-Id'] ?? $requestId;
        }

        return response()->json($payload, $status, $headers);
    }

    public static function noContent(array $headers = []): Response
    {
        return response()->noContent(204, $headers);
    }
}
