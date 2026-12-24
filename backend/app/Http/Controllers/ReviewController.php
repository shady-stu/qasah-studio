<?php

namespace App\Http\Controllers;

use App\Models\Barber;
use App\Models\Review;
use App\Support\ApiPresenter;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ReviewController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'service_id' => ['nullable', 'integer', 'exists:services,id'],
            'barber_id' => ['nullable', 'integer', 'exists:barbers,id'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $query = Review::query()
            ->approved()
            ->with(['service', 'barber'])
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if (! empty($filters['service_id'])) {
            $query->where('service_id', $filters['service_id']);
        }
        if (! empty($filters['barber_id'])) {
            $query->where('barber_id', $filters['barber_id']);
        }

        $paginator = $query->paginate((int) ($filters['per_page'] ?? 10))->withQueryString();
        $items = collect($paginator->items())->map(fn (Review $r) => ApiPresenter::reviewPublic($r))->values()->all();

        return ApiResponse::paginated($paginator, $items);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'service_id' => ['required', 'integer', Rule::exists('services', 'id')->where('status', 'published')->whereNull('deleted_at')],
            'barber_id' => ['nullable', 'integer', Rule::exists('barbers', 'id')->where('is_active', true)],
            'customer_name' => ['required', 'string', 'min:2', 'max:100'],
            'rating' => ['required', 'integer', 'between:1,5'],
            'title' => ['nullable', 'string', 'max:120'],
            'comment' => ['required', 'string', 'min:10', 'max:1000'],
            'locale' => ['sometimes', 'in:ar,en'],
            'website' => ['nullable', 'string', 'max:255'],
        ]);

        $validator->after(function ($v) use ($request) {
            $barberId = $request->input('barber_id');
            $serviceId = $request->input('service_id');
            if ($barberId && $serviceId) {
                $offers = Barber::query()
                    ->whereKey($barberId)
                    ->whereHas('services', fn ($q) => $q->where('services.id', $serviceId))
                    ->exists();
                if (! $offers) {
                    $v->errors()->add('barber_id', 'The selected barber does not offer this service.');
                }
            }
        });

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $data = $validator->validated();

        // Honeypot: silently discard obvious bots with the same generic response.
        if (! empty($data['website'])) {
            return ApiResponse::success(['received' => true], __('api.reviews.received'), 201);
        }

        Review::query()->create([
            'service_id' => $data['service_id'],
            'barber_id' => $data['barber_id'] ?? null,
            'customer_name' => trim($data['customer_name']),
            'rating' => (int) $data['rating'],
            'title' => isset($data['title']) ? trim($data['title']) : null,
            'comment' => trim($data['comment']),
            'locale' => $data['locale'] ?? 'ar',
            'status' => 'pending',
        ]);

        return ApiResponse::success(['received' => true], __('api.reviews.received'), 201);
    }
}
