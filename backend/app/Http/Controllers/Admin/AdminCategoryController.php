<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Support\ApiPresenter;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminCategoryController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'type' => ['nullable', Rule::in(['service', 'post'])],
            'q' => ['nullable', 'string', 'max:80'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Category::query()->withCount(['posts', 'services'])->orderBy('sort_order')->orderBy('id');
        if (! empty($filters['type'])) {
            $query->where('type', $filters['type']);
        }
        if (! empty($filters['q'])) {
            $term = '%'.trim($filters['q']).'%';
            $query->where(fn ($w) => $w->where('name_ar', 'like', $term)->orWhere('name_en', 'like', $term)->orWhere('slug', 'like', $term));
        }

        $paginator = $query->paginate((int) ($filters['per_page'] ?? 50))->withQueryString();
        $items = collect($paginator->items())->map(function (Category $c) {
            $count = $c->type === 'post' ? (int) $c->posts_count : (int) $c->services_count;

            return ApiPresenter::categoryAdmin($c, $count);
        })->values()->all();

        return ApiResponse::paginated($paginator, $items);
    }

    public function store(Request $request)
    {
        $data = $this->validatePayload($request);
        $category = Category::query()->create([
            'type' => $data['type'],
            'name_ar' => $data['name_ar'],
            'name_en' => $data['name_en'] ?? null,
            'slug' => $data['slug'],
            'description_ar' => $data['description_ar'] ?? null,
            'description_en' => $data['description_en'] ?? null,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ]);

        return ApiResponse::success(['category' => ApiPresenter::categoryAdmin($category, 0)], __('api.common.created'), 201);
    }

    public function update(Request $request, Category $category)
    {
        $data = $this->validatePayload($request, $category);

        if (array_key_exists('type', $data) && $data['type'] !== $category->type) {
            $counts = [
                'posts_count' => $category->posts()->count(),
                'services_count' => $category->services()->count(),
            ];
            if ($counts['posts_count'] + $counts['services_count'] > 0) {
                throw ValidationException::withMessages(['type' => ['The category type cannot be changed while items are assigned to it.']]);
            }
        }

        $category->fill(array_intersect_key($data, array_flip([
            'type', 'name_ar', 'name_en', 'slug', 'description_ar', 'description_en', 'sort_order',
        ])))->save();

        $count = $category->type === 'post' ? $category->posts()->count() : $category->services()->count();

        return ApiResponse::success(['category' => ApiPresenter::categoryAdmin($category->fresh(), $count)], __('api.common.updated'));
    }

    public function destroy(Category $category)
    {
        $postsCount = $category->posts()->count();
        $servicesCount = $category->services()->count();

        if ($postsCount + $servicesCount > 0) {
            throw new ApiException(409, 'DEPENDENCY_CONFLICT', __('api.errors.dependency_conflict'), [
                'reason' => 'CATEGORY_IN_USE',
                'posts_count' => $postsCount,
                'services_count' => $servicesCount,
            ]);
        }

        $category->delete();

        return ApiResponse::noContent();
    }

    /** @return array<string, mixed> */
    private function validatePayload(Request $request, ?Category $category = null): array
    {
        $required = $category ? 'sometimes' : 'required';
        $validator = Validator::make($request->all(), [
            'type' => [$required, Rule::in(['service', 'post'])],
            'name_ar' => [$required, 'string', 'max:100'],
            'name_en' => ['sometimes', 'nullable', 'string', 'max:100'],
            'slug' => [$required, 'string', 'min:3', 'max:120', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('categories', 'slug')->ignore($category?->id)],
            'description_ar' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'description_en' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:9999'],
        ], [
            'slug.regex' => 'Slug may only contain lowercase letters, numbers and single hyphens.',
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        return $validator->validated();
    }
}
