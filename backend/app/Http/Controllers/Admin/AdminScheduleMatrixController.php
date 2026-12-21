<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Barber;
use App\Models\BarberSchedule;
use App\Models\Branch;
use App\Models\BranchHour;
use App\Models\SchedulePeriod;
use App\Services\ScheduleResolver;
use App\Support\ApiPresenter;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class AdminScheduleMatrixController extends Controller
{
    private const TIME_REGEX = '/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/';

    public function __construct(private ScheduleResolver $resolver) {}

    public function getBranchHours(Request $request, SchedulePeriod $period)
    {
        $data = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
        ]);
        $branch = Branch::query()->findOrFail($data['branch_id']);

        return ApiResponse::success([
            'branch' => ApiPresenter::branchBrief($branch),
            'period' => $this->periodBrief($period),
            'days' => $this->resolver->adminBranchDays($branch, $period),
        ]);
    }

    public function putBranchHours(Request $request, SchedulePeriod $period, Branch $branch)
    {
        $validator = Validator::make($request->all(), [
            'days' => ['required', 'array', 'size:7'],
            'days.*.day_of_week' => ['required', 'integer', 'between:0,6', 'distinct'],
            'days.*.is_closed' => ['required', 'boolean'],
            'days.*.opens_at' => ['nullable', 'string', 'regex:'.self::TIME_REGEX],
            'days.*.closes_at' => ['nullable', 'string', 'regex:'.self::TIME_REGEX],
            'days.*.spans_next_day' => ['sometimes', 'boolean'],
        ]);

        $validator->after(function ($v) use ($request) {
            $days = $request->input('days');
            if (! is_array($days)) {
                return;
            }

            foreach ($days as $index => $day) {
                if (! is_array($day)) {
                    continue;
                }
                $closed = filter_var($day['is_closed'] ?? false, FILTER_VALIDATE_BOOLEAN);
                $open = $day['opens_at'] ?? null;
                $close = $day['closes_at'] ?? null;
                $spans = filter_var($day['spans_next_day'] ?? false, FILTER_VALIDATE_BOOLEAN);

                if ($closed) {
                    if (! empty($open) || ! empty($close)) {
                        $v->errors()->add("days.{$index}.opens_at", 'Closed days must not have opening or closing times.');
                    }
                    if ($spans) {
                        $v->errors()->add("days.{$index}.spans_next_day", 'Closed days cannot span to the next day.');
                    }

                    continue;
                }

                if (empty($open)) {
                    $v->errors()->add("days.{$index}.opens_at", 'Opening time is required for open days.');
                }
                if (empty($close)) {
                    $v->errors()->add("days.{$index}.closes_at", 'Closing time is required for open days.');
                }
                if (! empty($open) && ! empty($close)) {
                    $o = substr((string) $open, 0, 5);
                    $c = substr((string) $close, 0, 5);
                    if (! $spans && $c <= $o) {
                        $v->errors()->add("days.{$index}.closes_at", 'Closing time must be after opening time unless the shift spans to the next day.');
                    }
                    if ($spans && $c > $o) {
                        $v->errors()->add("days.{$index}.spans_next_day", 'Overnight spans require a closing time on or before the opening time.');
                    }
                }
            }
        });

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $days = collect($request->input('days'))->keyBy('day_of_week');

        DB::transaction(function () use ($branch, $period, $days) {
            BranchHour::query()
                ->where('branch_id', $branch->id)
                ->where('schedule_period_id', $period->id)
                ->delete();

            for ($dow = 0; $dow < 7; $dow++) {
                $day = $days[$dow];
                $closed = filter_var($day['is_closed'], FILTER_VALIDATE_BOOLEAN);
                BranchHour::query()->create([
                    'branch_id' => $branch->id,
                    'schedule_period_id' => $period->id,
                    'day_of_week' => $dow,
                    'is_closed' => $closed,
                    'opens_at' => $closed ? null : $this->normalizeTime($day['opens_at']),
                    'closes_at' => $closed ? null : $this->normalizeTime($day['closes_at']),
                    'spans_next_day' => $closed ? false : filter_var($day['spans_next_day'] ?? false, FILTER_VALIDATE_BOOLEAN),
                ]);
            }
        });

        return ApiResponse::success([
            'branch' => ApiPresenter::branchBrief($branch),
            'period' => $this->periodBrief($period),
            'days' => $this->resolver->adminBranchDays($branch, $period->fresh()),
        ], __('api.common.saved'));
    }

    public function getBarberSchedule(SchedulePeriod $period, Barber $barber)
    {
        $barber->loadMissing('branch');

        return ApiResponse::success([
            'barber' => ['id' => $barber->id, 'slug' => $barber->slug, 'name_ar' => $barber->name_ar, 'name_en' => $barber->name_en],
            'branch' => ApiPresenter::branchBrief($barber->branch),
            'period' => $this->periodBrief($period),
            'days' => $this->resolver->adminBarberDays($barber, $period),
        ]);
    }

    public function putBarberSchedule(Request $request, SchedulePeriod $period, Barber $barber)
    {
        $barber->loadMissing('branch');

        $validator = Validator::make($request->all(), [
            'days' => ['required', 'array', 'size:7'],
            'days.*.day_of_week' => ['required', 'integer', 'between:0,6', 'distinct'],
            'days.*.inherit' => ['required', 'boolean'],
            'days.*.is_day_off' => ['sometimes', 'boolean'],
            'days.*.starts_at' => ['nullable', 'string', 'regex:'.self::TIME_REGEX],
            'days.*.ends_at' => ['nullable', 'string', 'regex:'.self::TIME_REGEX],
            'days.*.spans_next_day' => ['sometimes', 'boolean'],
            'days.*.break_start' => ['nullable', 'string', 'regex:'.self::TIME_REGEX],
            'days.*.break_end' => ['nullable', 'string', 'regex:'.self::TIME_REGEX],
        ]);

        $validator->after(function ($v) use ($request, $barber, $period) {
            $days = $request->input('days');
            if (! is_array($days)) {
                return;
            }

            foreach ($days as $index => $day) {
                if (! is_array($day) || ! isset($day['day_of_week'])) {
                    continue;
                }
                $error = $this->resolver->validateBarberOverride($barber, $period, (int) $day['day_of_week'], $day);
                if ($error !== null) {
                    $key = str_contains(strtolower($error), 'break') ? "days.{$index}.break_start" : "days.{$index}.starts_at";
                    $v->errors()->add($key, $error);
                }
            }
        });

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $days = collect($request->input('days'))->keyBy('day_of_week');

        DB::transaction(function () use ($barber, $period, $days) {
            for ($dow = 0; $dow < 7; $dow++) {
                $day = $days[$dow];
                $inherit = filter_var($day['inherit'], FILTER_VALIDATE_BOOLEAN);

                if ($inherit) {
                    BarberSchedule::query()
                        ->where('barber_id', $barber->id)
                        ->where('schedule_period_id', $period->id)
                        ->where('day_of_week', $dow)
                        ->delete();

                    continue;
                }

                $isDayOff = filter_var($day['is_day_off'] ?? false, FILTER_VALIDATE_BOOLEAN);

                BarberSchedule::query()->updateOrCreate(
                    [
                        'barber_id' => $barber->id,
                        'schedule_period_id' => $period->id,
                        'day_of_week' => $dow,
                    ],
                    [
                        'is_day_off' => $isDayOff,
                        'starts_at' => $isDayOff ? null : $this->normalizeTime($day['starts_at']),
                        'ends_at' => $isDayOff ? null : $this->normalizeTime($day['ends_at']),
                        'spans_next_day' => $isDayOff ? false : filter_var($day['spans_next_day'] ?? false, FILTER_VALIDATE_BOOLEAN),
                        'break_start' => $isDayOff || empty($day['break_start']) ? null : $this->normalizeTime($day['break_start']),
                        'break_end' => $isDayOff || empty($day['break_end']) ? null : $this->normalizeTime($day['break_end']),
                    ]
                );
            }
        });

        return ApiResponse::success([
            'barber' => ['id' => $barber->id, 'slug' => $barber->slug, 'name_ar' => $barber->name_ar, 'name_en' => $barber->name_en],
            'branch' => ApiPresenter::branchBrief($barber->branch),
            'period' => $this->periodBrief($period),
            'days' => $this->resolver->adminBarberDays($barber, $period),
        ], __('api.common.saved'));
    }

    private function normalizeTime(?string $time): ?string
    {
        if ($time === null) {
            return null;
        }

        $time = substr($time, 0, 5);

        return $time.':00';
    }

    private function periodBrief(SchedulePeriod $period): array
    {
        return [
            'id' => $period->id,
            'slug' => $period->slug,
            'name_ar' => $period->name_ar,
            'name_en' => $period->name_en,
            'is_default' => (bool) $period->is_default,
        ];
    }
}
