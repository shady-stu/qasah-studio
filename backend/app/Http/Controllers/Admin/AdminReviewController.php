<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ReviewStatus;
use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Models\Review;
use App\Support\ApiPresenter;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminReviewController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:80'],
            'status' => ['nullable', Rule::in(['pending', 'approved', 'rejected'])],
            'service_id' => ['nullable', 'integer', 'exists:services,id'],
            'barber_id' => ['nullable', 'integer', 'exists:barbers,id'],
            'sort' => ['nullable', Rule::in(['newest', 'oldest'])],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Review::query()->with(['service', 'barber', 'moderator']);

        if (! empty($filters['q'])) {
            $term = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], trim($filters['q'])).'%';
            $query->where(fn ($w) => $w
                ->where('customer_name', 'like', $term)
                ->orWhere('title', 'like', $term)
                ->orWhere('comment', 'like', $term));
        }
        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (! empty($filters['service_id'])) {
            $query->where('service_id', $filters['service_id']);
        }
        if (! empty($filters['barber_id'])) {
            $query->where('barber_id', $filters['barber_id']);
        }

        match ($filters['sort'] ?? 'newest') {
            'oldest' => $query->orderBy('created_at')->orderBy('id'),
            default => $query->orderByDesc('created_at')->orderByDesc('id'),
        };

        $paginator = $query->paginate((int) ($filters['per_page'] ?? 15))->withQueryString();
        $items = collect($paginator->items())->map(fn (Review $r) => ApiPresenter::reviewAdmin($r))->values()->all();

        return ApiResponse::paginated($paginator, $items);
    }

    public function show(Review $review)
    {
        return ApiResponse::success(['review' => ApiPresenter::reviewAdmin($review)]);
    }

    public function updateStatus(Request $request, Review $review)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['pending', 'approved', 'rejected'])],
        ]);

        $target = ReviewStatus::from($data['status']);

        if (! in_array($target, $review->status->allowedTransitions(), true)) {
            throw new ApiException(
                422,
                'INVALID_STATUS_TRANSITION',
                __('api.errors.invalid_status_transition'),
                [
                    'from' => $review->status->value,
                    'to' => $target->value,
                    'allowed' => $review->status->allowedValues(),
                ]
            );
        }

        $review->update([
            'status' => $target->value,
            'moderated_by' => $request->user()->id,
            'moderated_at' => now()->utc(),
        ]);

        return ApiResponse::success(
            ['review' => ApiPresenter::reviewAdmin($review->fresh(['service', 'barber', 'moderator']))],
            __('api.reviews.moderated')
        );
    }

    public function destroy(Review $review)
    {
        $review->delete();

        return ApiResponse::noContent();
    }
}
