<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Models\Barber;
use App\Models\Service;
use App\Support\ApiPresenter;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminBarberController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:80'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'service_id' => ['nullable', 'integer', 'exists:services,id'],
            'is_active' => ['nullable', Rule::in(['0', '1', 0, 1])],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Barber::query()
            ->join('branches', 'branches.id', '=', 'barbers.branch_id')
            ->with(['branch', 'photo', 'services.category'])
            ->withCount('bookings')
            ->orderBy('branches.sort_order')
            ->orderBy('barbers.sort_order')
            ->orderBy('barbers.id')
            ->select('barbers.*');

        if (! empty($filters['q'])) {
            $term = '%'.trim($filters['q']).'%';
            $query->where(fn ($w) => $w->where('barbers.name_ar', 'like', $term)->orWhere('barbers.name_en', 'like', $term)->orWhere('barbers.slug', 'like', $term));
        }
        if (! empty($filters['branch_id'])) {
            $query->where('barbers.branch_id', $filters['branch_id']);
        }
        if (! empty($filters['service_id'])) {
            $query->whereHas('services', fn ($q) => $q->where('services.id', $filters['service_id']));
        }
        if (isset($filters['is_active']) && $filters['is_active'] !== '') {
            $query->where('barbers.is_active', (bool) $filters['is_active']);
        }

        $paginator = $query->paginate((int) ($filters['per_page'] ?? 15))->withQueryString();
        $items = collect($paginator->items())->map(fn (Barber $b) => ApiPresenter::barberAdmin($b))->values()->all();

        return ApiResponse::paginated($paginator, $items);
    }

    public function store(Request $request)
    {
        $data = $this->validatePayload($request);

        $barber = Barber::query()->create([
            'branch_id' => $data['branch_id'],
            'name_ar' => $data['name_ar'],
            'name_en' => $data['name_en'] ?? null,
            'slug' => $data['slug'],
            'title_ar' => $data['title_ar'] ?? null,
            'title_en' => $data['title_en'] ?? null,
            'bio_ar' => $data['bio_ar'] ?? null,
            'bio_en' => $data['bio_en'] ?? null,
            'photo_media_id' => $data['photo_media_id'] ?? null,
            'is_featured' => (bool) ($data['is_featured'] ?? false),
            'is_active' => (bool) ($data['is_active'] ?? true),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ]);

        if (array_key_exists('service_ids', $data) && is_array($data['service_ids'])) {
            $barber->services()->sync($data['service_ids']);
        }

        return ApiResponse::success(['barber' => ApiPresenter::barberAdmin($barber->fresh())], __('api.common.created'), 201);
    }

    public function show(Barber $barber)
    {
        return ApiResponse::success(['barber' => ApiPresenter::barberAdmin($barber)]);
    }

    public function update(Request $request, Barber $barber)
    {
        $data = $this->validatePayload($request, $barber);

        $barber->fill(array_intersect_key($data, array_flip([
            'branch_id', 'name_ar', 'name_en', 'slug', 'title_ar', 'title_en', 'bio_ar', 'bio_en',
            'photo_media_id', 'is_featured', 'is_active', 'sort_order',
        ])))->save();

        if (array_key_exists('service_ids', $data) && is_array($data['service_ids'])) {
            $barber->services()->sync($data['service_ids']);
        }

        return ApiResponse::success(['barber' => ApiPresenter::barberAdmin($barber->fresh())], __('api.common.updated'));
    }

    public function destroy(Barber $barber)
    {
        $bookingsCount = $barber->bookings()->count();
        if ($bookingsCount > 0) {
            throw new ApiException(409, 'DEPENDENCY_CONFLICT', __('api.errors.dependency_conflict'), [
                'reason' => 'BARBER_IN_USE',
                'bookings_count' => $bookingsCount,
            ]);
        }

        $barber->delete();

        return ApiResponse::noContent();
    }

    /** @return array<string, mixed> */
    private function validatePayload(Request $request, ?Barber $barber = null): array
    {
        $required = $barber ? 'sometimes' : 'required';

        $validator = Validator::make($request->all(), [
            'branch_id' => [$required, 'integer', Rule::exists('branches', 'id')],
            'name_ar' => [$required, 'string', 'max:120'],
            'name_en' => ['sometimes', 'nullable', 'string', 'max:120'],
            'slug' => [$required, 'string', 'min:3', 'max:120', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('barbers', 'slug')->ignore($barber?->id)],
            'title_ar' => ['sometimes', 'nullable', 'string', 'max:160'],
            'title_en' => ['sometimes', 'nullable', 'string', 'max:160'],
            'bio_ar' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'bio_en' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'photo_media_id' => ['sometimes', 'nullable', 'integer', Rule::exists('media', 'id')],
            'is_featured' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:9999'],
            'service_ids' => ['sometimes', 'nullable', 'array'],
            'service_ids.*' => ['integer', 'distinct', Rule::exists('services', 'id')->whereIn('type', ['service', 'package'])->whereNull('deleted_at')],
        ], [
            'slug.regex' => 'Slug may only contain lowercase letters, numbers and single hyphens.',
            'service_ids.*.exists' => 'Only existing services and packages can be assigned to a barber (products are not allowed).',
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        return $validator->validated();
    }
}
