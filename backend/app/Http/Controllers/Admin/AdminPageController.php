<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Services\PublishingService;
use App\Support\ApiPresenter;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminPageController extends Controller
{
    private const RESERVED_SLUGS = ['admin', 'api', 'new', 'edit', 'book', 'services', 'blog', 'contact'];

    public function __construct(private PublishingService $publishing) {}

    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:80'],
            'status' => ['nullable', Rule::in(['draft', 'published'])],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'sort' => ['nullable', Rule::in(['newest', 'oldest', 'title'])],
        ]);

        $query = Page::query()->with('featuredMedia');
        if (! empty($filters['q'])) {
            $term = '%'.trim($filters['q']).'%';
            $query->where(fn ($w) => $w->where('title_ar', 'like', $term)->orWhere('title_en', 'like', $term)->orWhere('slug', 'like', $term));
        }
        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        match ($filters['sort'] ?? 'newest') {
            'oldest' => $query->orderBy('created_at')->orderBy('id'),
            'title' => $query->orderBy('title_ar'),
            default => $query->orderByDesc('created_at')->orderByDesc('id'),
        };

        $paginator = $query->paginate((int) ($filters['per_page'] ?? 15))->withQueryString();
        $items = collect($paginator->items())->map(fn (Page $p) => ApiPresenter::pageAdmin($p))->values()->all();

        return ApiResponse::paginated($paginator, $items);
    }

    public function store(Request $request)
    {
        $data = $this->validatePayload($request);
        $status = $data['status'] ?? 'draft';
        [$statusEnum, $publishedAt] = $this->publishing->applyPublishedAt(null, null, $status);

        $page = Page::query()->create(array_merge($this->fillableData($data), [
            'status' => $statusEnum->value,
            'published_at' => $publishedAt,
            'is_system' => false,
            'created_by' => $request->user()->id,
            'updated_by' => $request->user()->id,
        ]));

        $page->load('featuredMedia');

        return ApiResponse::success(
            ['page' => ApiPresenter::pageAdmin($page)],
            $status === 'published' ? __('api.common.published') : __('api.common.draft_saved'),
            201
        );
    }

    public function show(Page $page)
    {
        return ApiResponse::success(['page' => ApiPresenter::pageAdmin($page)]);
    }

    public function update(Request $request, Page $page)
    {
        $data = $this->validatePayload($request, $page);

        $fill = $this->fillableData($data);
        if (array_key_exists('status', $data)) {
            [$statusEnum, $publishedAt] = $this->publishing->applyPublishedAt($page->published_at, $page->status->value, $data['status']);
            $fill['status'] = $statusEnum->value;
            $fill['published_at'] = $publishedAt;
        }
        $fill['updated_by'] = $request->user()->id;

        $page->fill($fill)->save();
        $page->load('featuredMedia');

        $message = __('api.common.updated');
        if (array_key_exists('status', $data) && $data['status'] !== $page->getOriginal('status')) {
            $message = $data['status'] === 'published' ? __('api.common.published') : __('api.common.draft_saved');
        }

        return ApiResponse::success(['page' => ApiPresenter::pageAdmin($page->fresh('featuredMedia'))], $message);
    }

    public function destroy(Page $page)
    {
        if ($page->is_system) {
            throw new ApiException(409, 'SYSTEM_PAGE_PROTECTED', __('api.errors.system_page_protected'));
        }

        $page->delete();

        return ApiResponse::noContent();
    }

    /** @return array<string, mixed> */
    private function validatePayload(Request $request, ?Page $page = null): array
    {
        $isUpdate = $page !== null;
        $required = $isUpdate ? 'sometimes' : 'required';

        $validator = Validator::make($request->all(), [
            'slug' => [$required, 'string', 'min:3', 'max:120', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::notIn(self::RESERVED_SLUGS), Rule::unique('pages', 'slug')->ignore($page?->id)],
            'title_ar' => [$required, 'string', 'max:200'],
            'title_en' => ['sometimes', 'nullable', 'string', 'max:200'],
            'excerpt_ar' => ['sometimes', 'nullable', 'string', 'max:600'],
            'excerpt_en' => ['sometimes', 'nullable', 'string', 'max:600'],
            'body_ar' => ['sometimes', 'nullable', 'string', 'max:100000'],
            'body_en' => ['sometimes', 'nullable', 'string', 'max:100000'],
            'featured_media_id' => ['sometimes', 'nullable', 'integer', Rule::exists('media', 'id')],
            'status' => ['sometimes', Rule::in(['draft', 'published'])],
            'seo_title_ar' => ['sometimes', 'nullable', 'string', 'max:255'],
            'seo_title_en' => ['sometimes', 'nullable', 'string', 'max:255'],
            'seo_description_ar' => ['sometimes', 'nullable', 'string', 'max:320'],
            'seo_description_en' => ['sometimes', 'nullable', 'string', 'max:320'],
        ], [
            'slug.regex' => 'Slug may only contain lowercase letters, numbers and single hyphens.',
            'slug.not_in' => 'This slug is reserved by the application.',
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        return $validator->validated();
    }

    /** @param array<string, mixed> $data
     *  @return array<string, mixed>
     */
    private function fillableData(array $data): array
    {
        $allowed = [
            'slug', 'title_ar', 'title_en', 'excerpt_ar', 'excerpt_en', 'body_ar', 'body_en',
            'featured_media_id', 'seo_title_ar', 'seo_title_en', 'seo_description_ar', 'seo_description_en',
        ];

        return array_intersect_key($data, array_flip($allowed));
    }
}
