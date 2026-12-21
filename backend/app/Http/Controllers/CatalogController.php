<?php

namespace App\Http\Controllers;

use App\Models\Barber;
use App\Models\Branch;
use App\Models\Category;
use App\Models\Post;
use App\Models\Service;
use App\Services\ScheduleResolver;
use App\Support\ApiPresenter;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CatalogController extends Controller
{
    public function __construct(private ScheduleResolver $resolver) {}

    public function categories(Request $request)
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(['service', 'post'])],
        ]);

        $categories = Category::query()
            ->where('type', $data['type'])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        if ($data['type'] === 'post') {
            $counts = Post::query()->published()
                ->selectRaw('category_id, COUNT(*) as aggregate')
                ->groupBy('category_id')
                ->pluck('aggregate', 'category_id');
        } else {
            $counts = Service::query()->published()
                ->selectRaw('category_id, COUNT(*) as aggregate')
                ->groupBy('category_id')
                ->pluck('aggregate', 'category_id');
        }

        return ApiResponse::success($categories->map(
            fn (Category $category) => ApiPresenter::categoryPublic($category, (int) ($counts[$category->id] ?? 0))
        )->values()->all());
    }

    public function services(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:80'],
            'category' => ['nullable', 'string', Rule::exists('categories', 'slug')->where('type', 'service')],
            'type' => ['nullable', Rule::in(['service', 'package', 'product'])],
            'featured' => ['nullable', Rule::in(['0', '1', 0, 1])],
            'sort' => ['nullable', Rule::in(['featured', 'newest', 'price_asc', 'price_desc'])],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $query = Service::query()->published()->with(['category', 'featuredMedia']);

        if (! empty($filters['q'])) {
            $term = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], trim($filters['q'])).'%';
            $query->where(function ($w) use ($term) {
                $w->where('name_ar', 'like', $term)
                    ->orWhere('name_en', 'like', $term)
                    ->orWhere('short_description_ar', 'like', $term)
                    ->orWhere('short_description_en', 'like', $term)
                    ->orWhere('slug', 'like', $term);
            });
        }

        if (! empty($filters['category'])) {
            $query->whereHas('category', fn ($q) => $q->where('slug', $filters['category'])->where('type', 'service'));
        }

        if (! empty($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        if (isset($filters['featured']) && $filters['featured'] !== '') {
            $query->where('is_featured', (bool) $filters['featured']);
        }

        $sort = $filters['sort'] ?? 'featured';
        match ($sort) {
            'newest' => $query->orderByDesc('published_at')->orderByDesc('id'),
            'price_asc' => $query->orderBy('price_ils')->orderBy('id'),
            'price_desc' => $query->orderByDesc('price_ils')->orderBy('id'),
            default => $query->orderByDesc('is_featured')->orderBy('sort_order')->orderBy('id'),
        };

        $paginator = $query->paginate((int) ($filters['per_page'] ?? 12))->withQueryString();
        $items = collect($paginator->items())->map(fn (Service $s) => ApiPresenter::serviceList($s))->values()->all();

        return ApiResponse::paginated($paginator, $items);
    }

    public function serviceShow(string $slug)
    {
        $service = Service::query()->published()
            ->where('slug', $slug)
            ->with(['category', 'featuredMedia', 'gallery', 'barbers.branch', 'barbers.photo', 'barbers.services'])
            ->firstOrFail();

        $barbers = $service->barbers
            ->filter(fn (Barber $b) => $b->is_active && $b->branch && $b->branch->is_active)
            ->sortBy(fn (Barber $b) => sprintf('%06d-%06d-%06d', $b->branch->sort_order, $b->sort_order, $b->id))
            ->values()
            ->map(fn (Barber $b) => ApiPresenter::barberPublic($b))
            ->all();

        $related = Service::query()->published()
            ->where('category_id', $service->category_id)
            ->where('id', '!=', $service->id)
            ->with(['category', 'featuredMedia'])
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->limit(4)
            ->get()
            ->map(fn (Service $s) => ApiPresenter::serviceList($s))
            ->values()
            ->all();

        return ApiResponse::success(ApiPresenter::servicePublicDetail($service, $barbers, $related));
    }

    public function branches()
    {
        $branches = Branch::query()
            ->where('is_active', true)
            ->with('photo')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (Branch $b) => ApiPresenter::branchPublic($b, $this->resolver->weeklyHours($b)))
            ->values()
            ->all();

        return ApiResponse::success($branches);
    }

    public function barbers(Request $request)
    {
        $filters = $request->validate([
            'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')],
            'service_id' => ['nullable', 'integer', Rule::exists('services', 'id')->where('status', 'published')->whereIn('type', ['service', 'package'])->whereNull('deleted_at')],
            'featured' => ['nullable', Rule::in(['0', '1', 0, 1])],
        ]);

        $query = Barber::query()
            ->where('barbers.is_active', true)
            ->whereHas('branch', fn ($q) => $q->where('is_active', true))
            ->join('branches', 'branches.id', '=', 'barbers.branch_id')
            ->with([
                'branch',
                'photo',
                'services' => fn ($q) => $q->where('services.status', 'published')->whereIn('services.type', ['service', 'package'])->orderBy('services.sort_order'),
            ])
            ->orderBy('branches.sort_order')
            ->orderBy('barbers.sort_order')
            ->orderBy('barbers.id')
            ->select('barbers.*');

        if (! empty($filters['branch_id'])) {
            $query->where('barbers.branch_id', $filters['branch_id']);
        }
        if (! empty($filters['service_id'])) {
            $query->whereHas('services', fn ($q) => $q->where('services.id', $filters['service_id']));
        }
        if (isset($filters['featured']) && $filters['featured'] !== '') {
            $query->where('barbers.is_featured', (bool) $filters['featured']);
        }

        $barbers = $query->get()->map(fn (Barber $b) => ApiPresenter::barberPublic($b))->values()->all();

        return ApiResponse::success($barbers);
    }

    public function posts(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:80'],
            'category' => ['nullable', 'string', Rule::exists('categories', 'slug')->where('type', 'post')],
            'featured' => ['nullable', Rule::in(['0', '1', 0, 1])],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $query = Post::query()->published()->with(['category', 'featuredMedia']);

        if (! empty($filters['q'])) {
            $term = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], trim($filters['q'])).'%';
            $query->where(function ($w) use ($term) {
                $w->where('title_ar', 'like', $term)
                    ->orWhere('title_en', 'like', $term)
                    ->orWhere('excerpt_ar', 'like', $term)
                    ->orWhere('excerpt_en', 'like', $term)
                    ->orWhere('slug', 'like', $term);
            });
        }
        if (! empty($filters['category'])) {
            $query->whereHas('category', fn ($q) => $q->where('slug', $filters['category'])->where('type', 'post'));
        }
        if (isset($filters['featured']) && $filters['featured'] !== '') {
            $query->where('is_featured', (bool) $filters['featured']);
        }

        $paginator = $query->orderByDesc('published_at')->orderByDesc('id')
            ->paginate((int) ($filters['per_page'] ?? 9))->withQueryString();
        $items = collect($paginator->items())->map(fn (Post $p) => ApiPresenter::postList($p))->values()->all();

        return ApiResponse::paginated($paginator, $items);
    }

    public function postShow(string $slug)
    {
        $post = Post::query()->published()
            ->where('slug', $slug)
            ->with(['category', 'featuredMedia'])
            ->firstOrFail();

        $related = Post::query()->published()
            ->where('category_id', $post->category_id)
            ->where('id', '!=', $post->id)
            ->with(['category', 'featuredMedia'])
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit(3)
            ->get()
            ->map(fn (Post $p) => ApiPresenter::postList($p))
            ->values()
            ->all();

        return ApiResponse::success(ApiPresenter::postPublicDetail($post, $related));
    }
}
