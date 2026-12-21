<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Barber;
use App\Models\Service;
use App\Services\MediaService;
use App\Services\PublishingService;
use App\Support\ApiPresenter;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminServiceController extends Controller
{
    public function __construct(
        private PublishingService $publishing,
        private MediaService $media,
    ) {}

    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:80'],
            'status' => ['nullable', Rule::in(['draft', 'published'])],
            'type' => ['nullable', Rule::in(['service', 'package', 'product'])],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'is_featured' => ['nullable', Rule::in(['0', '1', 0, 1])],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'sort' => ['nullable', Rule::in(['newest', 'oldest', 'price_asc', 'price_desc', 'sort_order'])],
        ]);

        $query = Service::query()->with(['category', 'featuredMedia', 'gallery', 'barbers.branch', 'barbers.photo']);
        if (! empty($filters['q'])) {
            $term = '%'.trim($filters['q']).'%';
            $query->where(fn ($w) => $w->where('name_ar', 'like', $term)->orWhere('name_en', 'like', $term)->orWhere('slug', 'like', $term));
        }
        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (! empty($filters['type'])) {
            $query->where('type', $filters['type']);
        }
        if (! empty($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }
        if (isset($filters['is_featured']) && $filters['is_featured'] !== '') {
            $query->where('is_featured', (bool) $filters['is_featured']);
        }

        match ($filters['sort'] ?? 'newest') {
            'oldest' => $query->orderBy('created_at')->orderBy('id'),
            'price_asc' => $query->orderBy('price_ils')->orderBy('id'),
            'price_desc' => $query->orderByDesc('price_ils')->orderBy('id'),
            'sort_order' => $query->orderBy('sort_order')->orderBy('id'),
            default => $query->orderByDesc('created_at')->orderByDesc('id'),
        };

        $paginator = $query->paginate((int) ($filters['per_page'] ?? 15))->withQueryString();
        $items = collect($paginator->items())->map(fn (Service $s) => ApiPresenter::serviceAdmin($s))->values()->all();

        return ApiResponse::paginated($paginator, $items);
    }

    public function store(Request $request)
    {
        $data = $this->validatePayload($request);
        $type = $data['type'] ?? 'service';
        $status = $data['status'] ?? 'draft';
        [$statusEnum, $publishedAt] = $this->publishing->applyPublishedAt(null, null, $status);

        $service = Service::query()->create([
            'category_id' => $data['category_id'],
            'type' => $type,
            'name_ar' => $data['name_ar'],
            'name_en' => $data['name_en'] ?? null,
            'slug' => $data['slug'],
            'short_description_ar' => $data['short_description_ar'] ?? null,
            'short_description_en' => $data['short_description_en'] ?? null,
            'description_ar' => $data['description_ar'] ?? null,
            'description_en' => $data['description_en'] ?? null,
            'price_ils' => $data['price_ils'],
            'duration_minutes' => $type === 'product' ? null : (int) $data['duration_minutes'],
            'featured_media_id' => $data['featured_media_id'] ?? null,
            'status' => $statusEnum->value,
            'published_at' => $publishedAt,
            'is_featured' => (bool) ($data['is_featured'] ?? false),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'seo_title_ar' => $data['seo_title_ar'] ?? null,
            'seo_title_en' => $data['seo_title_en'] ?? null,
            'seo_description_ar' => $data['seo_description_ar'] ?? null,
            'seo_description_en' => $data['seo_description_en'] ?? null,
            'created_by' => $request->user()->id,
            'updated_by' => $request->user()->id,
        ]);

        if ($service->isBookable() && array_key_exists('barber_ids', $data) && is_array($data['barber_ids'])) {
            $service->barbers()->sync($data['barber_ids']);
        }
        if (array_key_exists('gallery_media_ids', $data) && is_array($data['gallery_media_ids'])) {
            $this->media->syncGallery('service', $service->id, $data['gallery_media_ids']);
        }

        return ApiResponse::success(
            ['service' => ApiPresenter::serviceAdmin($service->fresh())],
            $status === 'published' ? __('api.common.published') : __('api.common.draft_saved'),
            201
        );
    }

    public function show(Service $service)
    {
        return ApiResponse::success(['service' => ApiPresenter::serviceAdmin($service)]);
    }

    public function update(Request $request, Service $service)
    {
        $data = $this->validatePayload($request, $service);

        $fill = array_intersect_key($data, array_flip([
            'category_id', 'type', 'name_ar', 'name_en', 'slug', 'short_description_ar', 'short_description_en',
            'description_ar', 'description_en', 'price_ils', 'featured_media_id', 'is_featured', 'sort_order',
            'seo_title_ar', 'seo_title_en', 'seo_description_ar', 'seo_description_en',
        ]));

        $effectiveType = $data['type'] ?? $service->type->value;
        if ($effectiveType === 'product') {
            $fill['duration_minutes'] = null;
        } elseif (array_key_exists('duration_minutes', $data)) {
            $fill['duration_minutes'] = (int) $data['duration_minutes'];
        }

        if (array_key_exists('status', $data)) {
            [$statusEnum, $publishedAt] = $this->publishing->applyPublishedAt($service->published_at, $service->status->value, $data['status']);
            $fill['status'] = $statusEnum->value;
            $fill['published_at'] = $publishedAt;
        }
        $fill['updated_by'] = $request->user()->id;

        $service->fill($fill)->save();

        if ($effectiveType === 'product') {
            $service->barbers()->detach();
        } elseif (array_key_exists('barber_ids', $data) && is_array($data['barber_ids'])) {
            $service->barbers()->sync($data['barber_ids']);
        }

        if (array_key_exists('gallery_media_ids', $data) && is_array($data['gallery_media_ids'])) {
            $this->media->syncGallery('service', $service->id, $data['gallery_media_ids']);
        }

        return ApiResponse::success(['service' => ApiPresenter::serviceAdmin($service->fresh())], __('api.common.updated'));
    }

    public function destroy(Service $service)
    {
        $service->delete();

        return ApiResponse::noContent();
    }

    /** @return array<string, mixed> */
    private function validatePayload(Request $request, ?Service $service = null): array
    {
        $required = $service ? 'sometimes' : 'required';

        $validator = Validator::make($request->all(), [
            'category_id' => [$required, 'integer', Rule::exists('categories', 'id')->where('type', 'service')],
            'type' => ['sometimes', Rule::in(['service', 'package', 'product'])],
            'name_ar' => [$required, 'string', 'max:200'],
            'name_en' => ['sometimes', 'nullable', 'string', 'max:200'],
            'slug' => [$required, 'string', 'min:3', 'max:120', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('services', 'slug')->ignore($service?->id)],
            'short_description_ar' => ['sometimes', 'nullable', 'string', 'max:500'],
            'short_description_en' => ['sometimes', 'nullable', 'string', 'max:500'],
            'description_ar' => ['sometimes', 'nullable', 'string', 'max:100000'],
            'description_en' => ['sometimes', 'nullable', 'string', 'max:100000'],
            'price_ils' => [$required, 'numeric', 'min:0', 'max:999999.99', 'decimal:0,2'],
            'duration_minutes' => ['sometimes', 'nullable', 'integer', 'min:5', 'max:600'],
            'featured_media_id' => ['sometimes', 'nullable', 'integer', Rule::exists('media', 'id')],
            'gallery_media_ids' => ['sometimes', 'nullable', 'array', 'max:10'],
            'gallery_media_ids.*' => ['integer', 'distinct', Rule::exists('media', 'id')],
            'barber_ids' => ['sometimes', 'nullable', 'array'],
            'barber_ids.*' => ['integer', 'distinct', Rule::exists('barbers', 'id')->where('is_active', true)],
            'status' => ['sometimes', Rule::in(['draft', 'published'])],
            'is_featured' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:9999'],
            'seo_title_ar' => ['sometimes', 'nullable', 'string', 'max:255'],
            'seo_title_en' => ['sometimes', 'nullable', 'string', 'max:255'],
            'seo_description_ar' => ['sometimes', 'nullable', 'string', 'max:320'],
            'seo_description_en' => ['sometimes', 'nullable', 'string', 'max:320'],
        ], [
            'slug.regex' => 'Slug may only contain lowercase letters, numbers and single hyphens.',
            'category_id.exists' => 'The selected category must be a service category.',
        ]);

        $validator->after(function ($v) use ($request, $service) {
            $type = (string) $request->input('type', $service?->type?->value ?? 'service');
            $status = (string) $request->input('status', $service?->status?->value ?? 'draft');
            $durationProvided = $request->exists('duration_minutes');
            $duration = $request->input('duration_minutes');

            if ($type === 'product') {
                if ($durationProvided && $duration !== null && $duration !== '') {
                    $v->errors()->add('duration_minutes', 'Products must not have a duration.');
                }
                if (! empty($request->input('barber_ids', []))) {
                    $v->errors()->add('barber_ids', 'Products cannot be assigned to barbers.');
                }

                return;
            }

            $effectiveDuration = $durationProvided ? $duration : $service?->duration_minutes;
            if ($effectiveDuration === null || $effectiveDuration === '') {
                $v->errors()->add('duration_minutes', 'Duration is required for services and packages.');
            } elseif (is_numeric($effectiveDuration)) {
                $minutes = (int) $effectiveDuration;
                if ($minutes < 5 || $minutes > 600) {
                    $v->errors()->add('duration_minutes', 'Duration must be between 5 and 600 minutes.');
                } elseif ($minutes % 5 !== 0) {
                    $v->errors()->add('duration_minutes', 'Duration must be a multiple of 5 minutes.');
                }
            }

            if ($status === 'published') {
                $ids = $request->exists('barber_ids')
                    ? array_map('intval', (array) $request->input('barber_ids', []))
                    : ($service ? $service->barbers()->pluck('barbers.id')->all() : []);

                $activeCount = $ids === [] ? 0 : Barber::query()->whereIn('id', $ids)->where('is_active', true)->count();
                if ($activeCount === 0) {
                    $v->errors()->add('barber_ids', 'At least one active barber is required to publish a service or package.');
                }
            }
        });

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        return $validator->validated();
    }
}
