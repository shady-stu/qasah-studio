<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\BranchHour;
use App\Services\ScheduleResolver;
use App\Support\ApiPresenter;
use App\Support\ApiResponse;
use App\Support\PhoneNumber;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminBranchController extends Controller
{
    public function __construct(private ScheduleResolver $resolver) {}

    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:80'],
            'is_active' => ['nullable', Rule::in(['0', '1', 0, 1])],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Branch::query()->with('photo')->withCount(['barbers', 'bookings'])->orderBy('sort_order')->orderBy('id');
        if (! empty($filters['q'])) {
            $term = '%'.trim($filters['q']).'%';
            $query->where(fn ($w) => $w->where('name_ar', 'like', $term)->orWhere('name_en', 'like', $term)->orWhere('slug', 'like', $term)->orWhere('city_ar', 'like', $term));
        }
        if (isset($filters['is_active']) && $filters['is_active'] !== '') {
            $query->where('is_active', (bool) $filters['is_active']);
        }

        $paginator = $query->paginate((int) ($filters['per_page'] ?? 15))->withQueryString();
        $items = collect($paginator->items())->map(fn (Branch $b) => ApiPresenter::branchAdmin($b))->values()->all();

        return ApiResponse::paginated($paginator, $items);
    }

    public function store(Request $request)
    {
        $data = $this->validatePayload($request);

        $branch = DB::transaction(function () use ($data, $request) {
            $branch = Branch::query()->create([
                'slug' => $data['slug'],
                'name_ar' => $data['name_ar'],
                'name_en' => $data['name_en'] ?? null,
                'city_ar' => $data['city_ar'],
                'city_en' => $data['city_en'] ?? null,
                'address_ar' => $data['address_ar'],
                'address_en' => $data['address_en'] ?? null,
                'phone' => PhoneNumber::normalize($data['phone']),
                'whatsapp' => isset($data['whatsapp']) ? PhoneNumber::normalize($data['whatsapp']) : null,
                'email' => $data['email'] ?? null,
                'map_url' => $data['map_url'] ?? null,
                'photo_media_id' => $data['photo_media_id'] ?? null,
                'slot_interval_minutes' => (int) ($data['slot_interval_minutes'] ?? 30),
                'is_active' => (bool) ($data['is_active'] ?? true),
                'sort_order' => (int) ($data['sort_order'] ?? 0),
            ]);

            $default = $this->resolver->defaultPeriod();
            $template = [
                0 => ['10:00:00', '22:00:00'],
                1 => ['10:00:00', '22:00:00'],
                2 => ['10:00:00', '22:00:00'],
                3 => ['10:00:00', '22:00:00'],
                4 => ['10:00:00', '22:00:00'],
                5 => ['14:00:00', '22:00:00'],
                6 => ['10:00:00', '22:00:00'],
            ];
            foreach ($template as $dow => [$open, $close]) {
                BranchHour::query()->create([
                    'branch_id' => $branch->id,
                    'schedule_period_id' => $default->id,
                    'day_of_week' => $dow,
                    'is_closed' => false,
                    'opens_at' => $open,
                    'closes_at' => $close,
                    'spans_next_day' => false,
                ]);
            }

            return $branch;
        });

        return ApiResponse::success(['branch' => ApiPresenter::branchAdmin($branch->fresh('photo'))], __('api.common.created'), 201);
    }

    public function show(Branch $branch)
    {
        return ApiResponse::success(['branch' => ApiPresenter::branchAdmin($branch)]);
    }

    public function update(Request $request, Branch $branch)
    {
        $data = $this->validatePayload($request, $branch);
        $fill = array_intersect_key($data, array_flip([
            'slug', 'name_ar', 'name_en', 'city_ar', 'city_en', 'address_ar', 'address_en', 'email',
            'map_url', 'photo_media_id', 'slot_interval_minutes', 'is_active', 'sort_order',
        ]));

        if (array_key_exists('phone', $data)) {
            $fill['phone'] = PhoneNumber::normalize($data['phone']);
        }
        if (array_key_exists('whatsapp', $data)) {
            $fill['whatsapp'] = $data['whatsapp'] !== null ? PhoneNumber::normalize($data['whatsapp']) : null;
        }

        $branch->fill($fill)->save();

        return ApiResponse::success(['branch' => ApiPresenter::branchAdmin($branch->fresh('photo'))], __('api.common.updated'));
    }

    public function destroy(Branch $branch)
    {
        $barbersCount = $branch->barbers()->count();
        $bookingsCount = $branch->bookings()->count();

        if ($barbersCount + $bookingsCount > 0) {
            throw new ApiException(409, 'DEPENDENCY_CONFLICT', __('api.errors.dependency_conflict'), [
                'reason' => 'BRANCH_IN_USE',
                'barbers_count' => $barbersCount,
                'bookings_count' => $bookingsCount,
            ]);
        }

        $branch->delete();

        return ApiResponse::noContent();
    }

    /** @return array<string, mixed> */
    private function validatePayload(Request $request, ?Branch $branch = null): array
    {
        $required = $branch ? 'sometimes' : 'required';

        $validator = Validator::make($request->all(), [
            'slug' => [$required, 'string', 'min:3', 'max:120', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('branches', 'slug')->ignore($branch?->id)],
            'name_ar' => [$required, 'string', 'max:120'],
            'name_en' => ['sometimes', 'nullable', 'string', 'max:120'],
            'city_ar' => [$required, 'string', 'max:100'],
            'city_en' => ['sometimes', 'nullable', 'string', 'max:100'],
            'address_ar' => [$required, 'string', 'max:255'],
            'address_en' => ['sometimes', 'nullable', 'string', 'max:255'],
            'phone' => [$required, 'string', 'max:25'],
            'whatsapp' => ['sometimes', 'nullable', 'string', 'max:25'],
            'email' => ['sometimes', 'nullable', 'email', 'max:190'],
            'map_url' => ['sometimes', 'nullable', 'url:https', 'max:500'],
            'photo_media_id' => ['sometimes', 'nullable', 'integer', Rule::exists('media', 'id')],
            'slot_interval_minutes' => ['sometimes', Rule::in([15, 30, 60])],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:9999'],
        ], [
            'slug.regex' => 'Slug may only contain lowercase letters, numbers and single hyphens.',
        ]);

        $validator->after(function ($v) use ($request) {
            $phone = $request->input('phone');
            if ($phone !== null && $phone !== '' && ! PhoneNumber::isValid((string) $phone)) {
                $v->errors()->add('phone', __('validation.phone_palestinian', ['attribute' => __('validation.attributes.phone')]));
            }
            $whatsapp = $request->input('whatsapp');
            if ($whatsapp !== null && $whatsapp !== '' && ! PhoneNumber::isValid((string) $whatsapp)) {
                $v->errors()->add('whatsapp', __('validation.phone_palestinian', ['attribute' => __('validation.attributes.whatsapp')]));
            }
        });

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $data = $validator->validated();
        if (array_key_exists('whatsapp', $data) && $data['whatsapp'] === null) {
            $data['whatsapp'] = null;
        }

        return $data;
    }
}
