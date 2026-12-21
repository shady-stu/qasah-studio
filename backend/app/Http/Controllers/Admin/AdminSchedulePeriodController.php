<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Models\SchedulePeriod;
use App\Services\ScheduleResolver;
use App\Support\ApiPresenter;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminSchedulePeriodController extends Controller
{
    public function __construct(private ScheduleResolver $resolver) {}

    public function index()
    {
        $periods = SchedulePeriod::query()
            ->withCount(['branchHours', 'barberSchedules'])
            ->orderByDesc('is_default')
            ->orderBy('starts_on')
            ->orderByDesc('priority')
            ->orderBy('id')
            ->get()
            ->map(fn (SchedulePeriod $p) => $this->present($p))
            ->values()
            ->all();

        return ApiResponse::success($periods);
    }

    public function store(Request $request)
    {
        $data = $this->validatePayload($request);
        $period = SchedulePeriod::query()->create([
            'slug' => $data['slug'],
            'name_ar' => $data['name_ar'],
            'name_en' => $data['name_en'] ?? null,
            'starts_on' => $data['starts_on'],
            'ends_on' => $data['ends_on'],
            'priority' => (int) ($data['priority'] ?? 0),
            'is_default' => false,
            'is_active' => (bool) ($data['is_active'] ?? true),
        ]);
        $period->loadCount(['branchHours', 'barberSchedules']);

        return ApiResponse::success(['period' => $this->present($period)], __('api.common.created'), 201);
    }

    public function show(SchedulePeriod $period)
    {
        $period->loadCount(['branchHours', 'barberSchedules']);

        return ApiResponse::success(['period' => $this->present($period)]);
    }

    public function update(Request $request, SchedulePeriod $period)
    {
        $data = $this->validatePayload($request, $period);

        if ($period->is_default) {
            $period->fill(array_intersect_key($data, array_flip(['name_ar', 'name_en', 'priority'])))->save();
        } else {
            $fill = array_intersect_key($data, array_flip(['slug', 'name_ar', 'name_en', 'starts_on', 'ends_on', 'priority', 'is_active']));
            $period->fill($fill)->save();
        }

        $period = $period->fresh();
        $period->loadCount(['branchHours', 'barberSchedules']);

        return ApiResponse::success(['period' => $this->present($period)], __('api.common.updated'));
    }

    public function destroy(SchedulePeriod $period)
    {
        if ($period->is_default) {
            throw new ApiException(409, 'DEFAULT_PERIOD_PROTECTED', __('api.errors.default_period_protected'));
        }

        $period->delete();

        return ApiResponse::noContent();
    }

    private function present(SchedulePeriod $period): array
    {
        $today = $this->resolver->today()->format('Y-m-d');
        if (! $period->is_active) {
            $status = 'inactive';
        } elseif ($period->is_default) {
            $status = 'default';
        } elseif ($period->starts_on && $today < $period->starts_on->format('Y-m-d')) {
            $status = 'upcoming';
        } elseif ($period->ends_on && $today > $period->ends_on->format('Y-m-d')) {
            $status = 'past';
        } else {
            $status = 'active';
        }

        return [
            'id' => $period->id,
            'slug' => $period->slug,
            'name_ar' => $period->name_ar,
            'name_en' => $period->name_en,
            'starts_on' => $period->starts_on?->format('Y-m-d'),
            'ends_on' => $period->ends_on?->format('Y-m-d'),
            'priority' => $period->priority,
            'is_default' => (bool) $period->is_default,
            'is_active' => (bool) $period->is_active,
            'status' => $status,
            'branch_hours_count' => (int) ($period->branch_hours_count ?? $period->branchHours()->count()),
            'barber_schedule_rows_count' => (int) ($period->barber_schedules_count ?? $period->barberSchedules()->count()),
            'created_at' => ApiPresenter::iso($period->created_at),
            'updated_at' => ApiPresenter::iso($period->updated_at),
        ];
    }

    /** @return array<string, mixed> */
    private function validatePayload(Request $request, ?SchedulePeriod $period = null): array
    {
        if ($period?->is_default) {
            return $this->validateDefaultUpdate($request, $period);
        }

        $isUpdate = $period !== null;
        $required = $isUpdate ? 'sometimes' : 'required';

        $validator = Validator::make($request->all(), [
            'slug' => [$required, 'string', 'min:3', 'max:120', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('schedule_periods', 'slug')->ignore($period?->id)],
            'name_ar' => [$required, 'string', 'max:100'],
            'name_en' => ['sometimes', 'nullable', 'string', 'max:100'],
            'starts_on' => [$required, 'date_format:Y-m-d'],
            'ends_on' => [$required, 'date_format:Y-m-d'],
            'priority' => ['sometimes', 'integer', 'min:0', 'max:65535'],
            'is_active' => ['sometimes', 'boolean'],
            'is_default' => ['prohibited'],
        ], [
            'slug.regex' => 'Slug may only contain lowercase letters, numbers and single hyphens.',
        ]);

        $validator->after(function ($v) use ($request, $period) {
            $startsOn = (string) $request->input('starts_on', $period?->starts_on?->format('Y-m-d') ?? '');
            $endsOn = (string) $request->input('ends_on', $period?->ends_on?->format('Y-m-d') ?? '');
            $isActive = (bool) $request->input('is_active', $period?->is_active ?? true);

            if ($startsOn !== '' && $endsOn !== '' && $endsOn < $startsOn) {
                $v->errors()->add('ends_on', 'The end date must be on or after the start date.');

                return;
            }

            if (! $isActive || $startsOn === '' || $endsOn === '') {
                return;
            }

            $conflict = SchedulePeriod::query()
                ->where('is_default', false)
                ->where('is_active', true)
                ->when($period, fn ($q) => $q->where('id', '!=', $period->id))
                ->whereDate('starts_on', '<=', $endsOn)
                ->whereDate('ends_on', '>=', $startsOn)
                ->orderByDesc('priority')
                ->first();

            if ($conflict) {
                $v->errors()->add('starts_on', "This period overlaps with {$conflict->name_ar} ({$conflict->starts_on?->format('Y-m-d')} – {$conflict->ends_on?->format('Y-m-d')}).");
            }
        });

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        return $validator->validated();
    }

    /** @return array<string, mixed> */
    private function validateDefaultUpdate(Request $request, SchedulePeriod $period): array
    {
        $validator = Validator::make($request->all(), [
            'name_ar' => ['sometimes', 'required', 'string', 'max:100'],
            'name_en' => ['sometimes', 'nullable', 'string', 'max:100'],
            'priority' => ['sometimes', 'integer', 'min:0', 'max:65535'],
            'is_default' => ['prohibited'],
        ]);

        $validator->after(function ($v) use ($request, $period) {
            if ($request->exists('slug') && $request->input('slug') !== $period->slug) {
                $v->errors()->add('slug', 'The default period slug cannot be changed.');
            }
            if ($request->exists('starts_on') && $request->input('starts_on') !== null) {
                $v->errors()->add('starts_on', 'The default period has no start date and cannot be changed.');
            }
            if ($request->exists('ends_on') && $request->input('ends_on') !== null) {
                $v->errors()->add('ends_on', 'The default period has no end date and cannot be changed.');
            }
            if ($request->exists('is_active') && ! filter_var($request->input('is_active'), FILTER_VALIDATE_BOOLEAN)) {
                $v->errors()->add('is_active', 'The default period cannot be deactivated.');
            }
        });

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        return $validator->validated();
    }
}
