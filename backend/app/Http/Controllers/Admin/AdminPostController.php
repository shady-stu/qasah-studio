<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Services\MediaService;
use App\Services\PublishingService;
use App\Support\ApiPresenter;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminPostController extends Controller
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
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'is_featured' => ['nullable', Rule::in(['0', '1', 0, 1])],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'sort' => ['nullable', Rule::in(['newest', 'oldest', 'title'])],
        ]);

        $query = Post::query()->with(['category', 'author', 'featuredMedia', 'gallery']);
        if (! empty($filters['q'])) {
            $term = '%'.trim($filters['q']).'%';
            $query->where(fn ($w) => $w->where('title_ar', 'like', $term)->orWhere('title_en', 'like', $term)->orWhere('slug', 'like', $term));
        }
        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (! empty($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }
        if (isset($filters['is_featured']) && $filters['is_featured'] !== '') {
            $query->where('is_featured', (bool) $filters['is_featured']);
        }

        match ($filters['sort'] ?? 'newest') {
            'oldest' => $query->orderBy('created_at')->orderBy('id'),
            'title' => $query->orderBy('title_ar'),
            default => $query->orderByDesc('created_at')->orderByDesc('id'),
        };

        $paginator = $query->paginate((int) ($filters['per_page'] ?? 15))->withQueryString();
        $items = collect($paginator->items())->map(fn (Post $p) => ApiPresenter::postAdmin($p))->values()->all();

        return ApiResponse::paginated($paginator, $items);
    }

    public function store(Request $request)
    {
        $data = $this->validatePayload($request);
        $status = $data['status'] ?? 'draft';
        [$statusEnum, $publishedAt] = $this->publishing->applyPublishedAt(null, null, $status);
        $bodyAr = $data['body_ar'] ?? '';
        $bodyEn = $data['body_en'] ?? null;

        $post = Post::query()->create([
            'category_id' => $data['category_id'],
            'author_id' => $request->user()->id,
            'title_ar' => $data['title_ar'],
            'title_en' => $data['title_en'] ?? null,
            'slug' => $data['slug'],
            'excerpt_ar' => $data['excerpt_ar'] ?? null,
            'excerpt_en' => $data['excerpt_en'] ?? null,
            'body_ar' => $bodyAr,
            'body_en' => $bodyEn,
            'featured_media_id' => $data['featured_media_id'] ?? null,
            'status' => $statusEnum->value,
            'published_at' => $publishedAt,
            'is_featured' => (bool) ($data['is_featured'] ?? false),
            'reading_minutes' => $this->publishing->readingMinutes($bodyAr !== '' ? $bodyAr : $bodyEn),
            'seo_title_ar' => $data['seo_title_ar'] ?? null,
            'seo_title_en' => $data['seo_title_en'] ?? null,
            'seo_description_ar' => $data['seo_description_ar'] ?? null,
            'seo_description_en' => $data['seo_description_en'] ?? null,
        ]);

        if (array_key_exists('gallery_media_ids', $data) && is_array($data['gallery_media_ids'])) {
            $this->media->syncGallery('post', $post->id, $data['gallery_media_ids']);
        }

        return ApiResponse::success(
            ['post' => ApiPresenter::postAdmin($post->fresh(['category', 'author', 'featuredMedia', 'gallery']))],
            $status === 'published' ? __('api.common.published') : __('api.common.draft_saved'),
            201
        );
    }

    public function show(Post $post)
    {
        return ApiResponse::success(['post' => ApiPresenter::postAdmin($post)]);
    }

    public function update(Request $request, Post $post)
    {
        $data = $this->validatePayload($request, $post);

        $fill = array_intersect_key($data, array_flip([
            'category_id', 'title_ar', 'title_en', 'slug', 'excerpt_ar', 'excerpt_en', 'body_ar', 'body_en',
            'featured_media_id', 'is_featured', 'seo_title_ar', 'seo_title_en', 'seo_description_ar', 'seo_description_en',
        ]));

        if (array_key_exists('body_ar', $data) || array_key_exists('body_en', $data)) {
            $bodyAr = $data['body_ar'] ?? $post->body_ar;
            $bodyEn = $data['body_en'] ?? $post->body_en;
            $fill['reading_minutes'] = $this->publishing->readingMinutes(($bodyAr !== null && $bodyAr !== '') ? $bodyAr : $bodyEn);
        }

        if (array_key_exists('status', $data)) {
            [$statusEnum, $publishedAt] = $this->publishing->applyPublishedAt($post->published_at, $post->status->value, $data['status']);
            $fill['status'] = $statusEnum->value;
            $fill['published_at'] = $publishedAt;
        }

        $post->fill($fill)->save();

        if (array_key_exists('gallery_media_ids', $data) && is_array($data['gallery_media_ids'])) {
            $this->media->syncGallery('post', $post->id, $data['gallery_media_ids']);
        }

        return ApiResponse::success(
            ['post' => ApiPresenter::postAdmin($post->fresh(['category', 'author', 'featuredMedia', 'gallery']))],
            __('api.common.updated')
        );
    }

    public function destroy(Post $post)
    {
        $post->delete();

        return ApiResponse::noContent();
    }

    /** @return array<string, mixed> */
    private function validatePayload(Request $request, ?Post $post = null): array
    {
        $required = $post ? 'sometimes' : 'required';

        $validator = Validator::make($request->all(), [
            'category_id' => [$required, 'integer', Rule::exists('categories', 'id')->where('type', 'post')],
            'title_ar' => [$required, 'string', 'max:200'],
            'title_en' => ['sometimes', 'nullable', 'string', 'max:200'],
            'slug' => [$required, 'string', 'min:3', 'max:120', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('posts', 'slug')->ignore($post?->id)],
            'excerpt_ar' => ['sometimes', 'nullable', 'string', 'max:600'],
            'excerpt_en' => ['sometimes', 'nullable', 'string', 'max:600'],
            'body_ar' => [$required, 'string', 'max:100000'],
            'body_en' => ['sometimes', 'nullable', 'string', 'max:100000'],
            'featured_media_id' => ['sometimes', 'nullable', 'integer', Rule::exists('media', 'id')],
            'gallery_media_ids' => ['sometimes', 'nullable', 'array', 'max:8'],
            'gallery_media_ids.*' => ['integer', 'distinct', Rule::exists('media', 'id')],
            'status' => ['sometimes', Rule::in(['draft', 'published'])],
            'is_featured' => ['sometimes', 'boolean'],
            'seo_title_ar' => ['sometimes', 'nullable', 'string', 'max:255'],
            'seo_title_en' => ['sometimes', 'nullable', 'string', 'max:255'],
            'seo_description_ar' => ['sometimes', 'nullable', 'string', 'max:320'],
            'seo_description_en' => ['sometimes', 'nullable', 'string', 'max:320'],
        ], [
            'slug.regex' => 'Slug may only contain lowercase letters, numbers and single hyphens.',
            'category_id.exists' => 'The selected category must be a post category.',
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        return $validator->validated();
    }
}
