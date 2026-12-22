<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NavigationItem;
use App\Support\ApiPresenter;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminNavigationController extends Controller
{
    private const LOCATIONS = ['header', 'footer_quick', 'footer_legal'];

    public function index(Request $request)
    {
        $data = $request->validate([
            'location' => ['nullable', Rule::in(self::LOCATIONS)],
        ]);

        return ApiResponse::success($this->locationTree($data['location'] ?? null));
    }

    public function store(Request $request)
    {
        $this->normalizeUrl($request);

        $validator = Validator::make($request->all(), [
            'location' => ['required', Rule::in(self::LOCATIONS)],
            'parent_id' => ['nullable', 'integer', 'exists:navigation_items,id'],
            'label_ar' => ['required', 'string', 'max:80'],
            'label_en' => ['sometimes', 'nullable', 'string', 'max:80'],
            'url' => ['required', 'string', 'max:500', $this->urlRule()],
            'target' => ['sometimes', Rule::in(['self', 'blank'])],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $validator->after(function ($v) use ($request) {
            $location = (string) $request->input('location');
            $parentId = $request->input('parent_id');

            if ($parentId !== null && $parentId !== '') {
                if ($location !== 'header') {
                    $v->errors()->add('parent_id', 'Sub-items are only allowed in the header navigation.');

                    return;
                }
                $parent = NavigationItem::query()->find($parentId);
                if ($parent && ($parent->location !== 'header' || $parent->parent_id !== null)) {
                    $v->errors()->add('parent_id', 'The parent must be a top-level header item.');
                }
            } elseif ($request->exists('parent_id') && $location !== 'header' && $parentId !== null && $parentId !== '') {
                $v->errors()->add('parent_id', 'Sub-items are only allowed in the header navigation.');
            }
        });

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $data = $validator->validated();
        $location = $data['location'];
        $parentId = $data['parent_id'] ?? null;

        if (! array_key_exists('sort_order', $data)) {
            $max = NavigationItem::query()
                ->where('location', $location)
                ->where('parent_id', $parentId)
                ->max('sort_order');
            $data['sort_order'] = $max === null ? 0 : ((int) $max + 1);
        }

        $item = NavigationItem::query()->create([
            'location' => $location,
            'parent_id' => $location === 'header' ? $parentId : null,
            'label_ar' => $data['label_ar'],
            'label_en' => $data['label_en'] ?? null,
            'url' => $data['url'],
            'target' => $data['target'] ?? 'self',
            'sort_order' => (int) $data['sort_order'],
            'is_active' => (bool) ($data['is_active'] ?? true),
        ]);

        $item = NavigationItem::query()->with('children')->findOrFail($item->id);

        return ApiResponse::success(['item' => ApiPresenter::navigationItem($item, true)], __('api.common.created'), 201);
    }

    public function update(Request $request, NavigationItem $item)
    {
        $this->normalizeUrl($request);

        $validator = Validator::make($request->all(), [
            'location' => ['sometimes', Rule::in(self::LOCATIONS)],
            'parent_id' => ['sometimes', 'nullable', 'integer', 'exists:navigation_items,id'],
            'label_ar' => ['sometimes', 'required', 'string', 'max:80'],
            'label_en' => ['sometimes', 'nullable', 'string', 'max:80'],
            'url' => ['sometimes', 'required', 'string', 'max:500', $this->urlRule()],
            'target' => ['sometimes', Rule::in(['self', 'blank'])],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $validator->after(function ($v) use ($request, $item) {
            $location = (string) $request->input('location', $item->location);
            $parentId = $request->exists('parent_id') ? $request->input('parent_id') : $item->parent_id;

            if ($location !== 'header' && $item->children()->exists()) {
                $v->errors()->add('location', 'Move or delete this item\'s children before moving it out of the header.');

                return;
            }

            if ($parentId !== null && $parentId !== '') {
                if ($location !== 'header') {
                    $v->errors()->add('parent_id', 'Sub-items are only allowed in the header navigation.');

                    return;
                }
                if ((int) $parentId === $item->id) {
                    $v->errors()->add('parent_id', 'An item cannot be its own parent.');

                    return;
                }
                if ($item->children()->exists()) {
                    $v->errors()->add('parent_id', 'An item with children cannot be moved under another item.');

                    return;
                }
                $parent = NavigationItem::query()->find($parentId);
                if ($parent && ($parent->location !== 'header' || $parent->parent_id !== null)) {
                    $v->errors()->add('parent_id', 'The parent must be a top-level header item.');
                }
            }
        });

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $data = $validator->validated();
        $effectiveLocation = $data['location'] ?? $item->location;
        $effectiveParent = array_key_exists('parent_id', $data) ? $data['parent_id'] : $item->parent_id;

        if ($effectiveLocation !== 'header') {
            $effectiveParent = null;
            $data['parent_id'] = null;
        }

        $item->fill(array_intersect_key($data, array_flip([
            'location', 'parent_id', 'label_ar', 'label_en', 'url', 'target', 'sort_order', 'is_active',
        ])));
        $item->parent_id = $effectiveParent;
        $item->save();

        $item = NavigationItem::query()->with('children')->findOrFail($item->id);

        return ApiResponse::success(['item' => ApiPresenter::navigationItem($item, true)], __('api.common.updated'));
    }

    public function destroy(NavigationItem $item)
    {
        $item->delete();

        return ApiResponse::noContent();
    }

    public function reorder(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'location' => ['required', Rule::in(self::LOCATIONS)],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['required', 'integer', 'distinct'],
            'items.*.parent_id' => ['nullable', 'integer'],
            'items.*.sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
        ]);

        $validator->after(function ($v) use ($request) {
            if ($v->errors()->isNotEmpty()) {
                return;
            }

            $location = (string) $request->input('location');
            $payload = collect($request->input('items', []));
            $existing = NavigationItem::query()->where('location', $location)->pluck('id')->map(fn ($id) => (int) $id)->all();
            $submittedIds = $payload->pluck('id')->map(fn ($id) => (int) $id)->all();

            sort($existing);
            $sortedSubmitted = $submittedIds;
            sort($sortedSubmitted);
            if ($existing !== $sortedSubmitted) {
                $v->errors()->add('items', 'The reorder payload must include every item of this location exactly once.');

                return;
            }

            $byId = $payload->keyBy(fn ($row) => (int) $row['id']);

            foreach ($payload as $index => $row) {
                $id = (int) $row['id'];
                $parentId = isset($row['parent_id']) && $row['parent_id'] !== '' ? (int) $row['parent_id'] : null;

                if ($parentId === null) {
                    continue;
                }
                if ($location !== 'header') {
                    $v->errors()->add("items.{$index}.parent_id", 'Sub-items are only allowed in the header navigation.');

                    return;
                }
                if ($parentId === $id) {
                    $v->errors()->add("items.{$index}.parent_id", 'An item cannot be its own parent.');

                    return;
                }
                $parentRow = $byId->get($parentId);
                if (! $parentRow) {
                    $v->errors()->add("items.{$index}.parent_id", 'The parent must belong to the same location.');

                    return;
                }
                if (! empty($parentRow['parent_id'])) {
                    $v->errors()->add("items.{$index}.parent_id", 'Only one level of nesting is allowed.');

                    return;
                }
            }
        });

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $location = (string) $request->input('location');
        $rows = collect($request->input('items'));

        DB::transaction(function () use ($location, $rows) {
            foreach ($rows as $row) {
                $parentId = isset($row['parent_id']) && $row['parent_id'] !== '' ? (int) $row['parent_id'] : null;
                NavigationItem::query()
                    ->where('id', (int) $row['id'])
                    ->where('location', $location)
                    ->update([
                        'parent_id' => $location === 'header' ? $parentId : null,
                        'sort_order' => (int) $row['sort_order'],
                    ]);
            }
        });

        return ApiResponse::success($this->locationTree($location), __('api.common.saved'));
    }

    private function normalizeUrl(Request $request): void
    {
        if (! $request->exists('url')) {
            return;
        }

        $url = $request->input('url');
        if (is_string($url)) {
            $request->merge(['url' => trim($url)]);
        }
    }

    private function urlRule(): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) {
            if (! is_string($value) || $value === '') {
                $fail('The URL is required.');

                return;
            }

            if (preg_match('/[\s\x00-\x1F]/', $value)) {
                $fail('The URL contains invalid characters.');

                return;
            }

            if (str_starts_with($value, 'https://')) {
                if (filter_var($value, FILTER_VALIDATE_URL) === false) {
                    $fail('Enter a valid https:// URL or an internal path starting with /.');
                }

                return;
            }

            if (str_starts_with($value, '/') && ! str_starts_with($value, '//')) {
                return;
            }

            $fail('Enter a valid https:// URL or an internal path starting with /.');
        };
    }

    /** @return list<array<string, mixed>> */
    private function locationTree(?string $location = null): array
    {
        $items = NavigationItem::query()
            ->when($location !== null, fn ($q) => $q->where('location', $location))
            ->orderByRaw("FIELD(location, 'header', 'footer_quick', 'footer_legal')")
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $children = $items->whereNotNull('parent_id')->groupBy('parent_id');
        $top = $items->whereNull('parent_id')->values();

        return $top->map(function (NavigationItem $item) use ($children) {
            $kids = $children->get($item->id, collect())->values();
            $item->setRelation('children', $kids);

            return ApiPresenter::navigationItem($item, true);
        })->values()->all();
    }
}
