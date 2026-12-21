<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Media;
use App\Services\MediaService;
use App\Support\ApiPresenter;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminMediaController extends Controller
{
    public function __construct(private MediaService $mediaService) {}

    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:80'],
            'mime_type' => ['nullable', 'string', Rule::in(['image/jpeg', 'image/png', 'image/webp'])],
            'sort' => ['nullable', Rule::in(['newest', 'oldest'])],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Media::query()->with('uploadedBy');
        if (! empty($filters['q'])) {
            $term = '%'.trim($filters['q']).'%';
            $query->where(fn ($w) => $w
                ->where('file_name', 'like', $term)
                ->orWhere('original_name', 'like', $term)
                ->orWhere('title', 'like', $term)
                ->orWhere('alt_ar', 'like', $term)
                ->orWhere('alt_en', 'like', $term));
        }
        if (! empty($filters['mime_type'])) {
            $query->where('mime_type', $filters['mime_type']);
        }

        match ($filters['sort'] ?? 'newest') {
            'oldest' => $query->orderBy('created_at')->orderBy('id'),
            default => $query->orderByDesc('created_at')->orderByDesc('id'),
        };

        $paginator = $query->paginate((int) ($filters['per_page'] ?? 24))->withQueryString();
        $items = collect($paginator->items())->map(function (Media $m) {
            return ApiPresenter::mediaAdmin($m, $this->mediaService->usageCount($m));
        })->values()->all();

        return ApiResponse::paginated($paginator, $items);
    }

    public function store(Request $request)
    {
        $maxKb = (int) config('qasah.media.max_kb', 5120);

        $data = $request->validate([
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp', 'max:'.$maxKb],
            'alt_ar' => ['nullable', 'string', 'max:255'],
            'alt_en' => ['nullable', 'string', 'max:255'],
            'title' => ['nullable', 'string', 'max:255'],
        ]);

        $media = $this->mediaService->store(
            $request->file('file'),
            array_intersect_key($data, array_flip(['alt_ar', 'alt_en', 'title'])),
            $request->user()
        );

        $media->load('uploadedBy');

        return ApiResponse::success(['media' => ApiPresenter::mediaAdmin($media, 0)], __('api.media.uploaded'), 201);
    }

    public function show(Media $media)
    {
        $media->load('uploadedBy');
        $usages = $this->mediaService->usage($media);

        return ApiResponse::success([
            'media' => array_merge(ApiPresenter::mediaAdmin($media, count($usages)), ['usages' => $usages]),
        ]);
    }

    public function update(Request $request, Media $media)
    {
        $data = $request->validate([
            'alt_ar' => ['sometimes', 'nullable', 'string', 'max:255'],
            'alt_en' => ['sometimes', 'nullable', 'string', 'max:255'],
            'title' => ['sometimes', 'nullable', 'string', 'max:255'],
        ]);

        $media = $this->mediaService->updateMetadata($media, $data);
        $media->load('uploadedBy');

        return ApiResponse::success(['media' => ApiPresenter::mediaAdmin($media, $this->mediaService->usageCount($media))], __('api.common.updated'));
    }

    public function destroy(Media $media)
    {
        $this->mediaService->delete($media);

        return ApiResponse::noContent();
    }
}
