<?php

namespace App\Services;

use App\Models\Barber;
use App\Models\BarberSchedule;
use App\Models\Branch;
use App\Models\BranchHour;
use App\Models\SchedulePeriod;
use Carbon\CarbonImmutable;
use InvalidArgumentException;
use RuntimeException;

class ScheduleResolver
{
    public function timezone(): string
    {
        return (string) config('qasah.business_timezone', 'Asia/Hebron');
    }

    public function now(): CarbonImmutable
    {
        return CarbonImmutable::now($this->timezone());
    }

    public function today(): CarbonImmutable
    {
        return $this->now()->startOfDay();
    }

    public function parseDate(string $date): CarbonImmutable
    {
        $parsed = CarbonImmutable::createFromFormat('!Y-m-d', $date, $this->timezone());
        if (! $parsed || $parsed->format('Y-m-d') !== $date) {
            throw new InvalidArgumentException('Invalid date, expected YYYY-MM-DD.');
        }

        return $parsed;
    }

    public function defaultPeriod(): SchedulePeriod
    {
        $period = SchedulePeriod::query()->where('is_default', true)->first();
        if (! $period) {
            throw new RuntimeException('Default schedule period is missing. Run the seeder.');
        }

        return $period;
    }

    public function periodForDate(CarbonImmutable $date): SchedulePeriod
    {
        $day = $date->format('Y-m-d');

        $seasonal = SchedulePeriod::query()
            ->where('is_active', true)
            ->where('is_default', false)
            ->whereDate('starts_on', '<=', $day)
            ->whereDate('ends_on', '>=', $day)
            ->orderByDesc('priority')
            ->orderByDesc('id')
            ->first();

        return $seasonal ?? $this->defaultPeriod();
    }

    public function timeString(?string $value): ?string
    {
        return $value === null ? null : substr($value, 0, 5);
    }

    /**
     * Effective stored row for a branch/period/day, with default-period fallback.
     *
     * @return array{row: ?BranchHour, is_inherited: bool, source_period_id: ?int}
     */
    public function effectiveBranchRow(Branch $branch, SchedulePeriod $period, int $dayOfWeek): array
    {
        $row = BranchHour::query()
            ->where('branch_id', $branch->id)
            ->where('schedule_period_id', $period->id)
            ->where('day_of_week', $dayOfWeek)
            ->first();

        if ($row) {
            return ['row' => $row, 'is_inherited' => false, 'source_period_id' => $period->id];
        }

        if ($period->is_default) {
            return ['row' => null, 'is_inherited' => false, 'source_period_id' => $period->id];
        }

        $default = $this->defaultPeriod();
        $fallback = BranchHour::query()
            ->where('branch_id', $branch->id)
            ->where('schedule_period_id', $default->id)
            ->where('day_of_week', $dayOfWeek)
            ->first();

        return ['row' => $fallback, 'is_inherited' => $fallback !== null, 'source_period_id' => $fallback ? $default->id : null];
    }

    /** @return list<array<string, mixed>> */
    public function adminBranchDays(Branch $branch, SchedulePeriod $period): array
    {
        $days = [];
        for ($dow = 0; $dow < 7; $dow++) {
            $effective = $this->effectiveBranchRow($branch, $period, $dow);
            $row = $effective['row'];
            $days[] = [
                'day_of_week' => $dow,
                'is_inherited' => $effective['is_inherited'],
                'source_period_id' => $effective['source_period_id'],
                'is_closed' => $row ? (bool) $row->is_closed : true,
                'opens_at' => $row && ! $row->is_closed ? $this->timeString($row->opens_at) : null,
                'closes_at' => $row && ! $row->is_closed ? $this->timeString($row->closes_at) : null,
                'spans_next_day' => $row && ! $row->is_closed ? (bool) $row->spans_next_day : false,
            ];
        }

        return $days;
    }

    public function localDateTime(CarbonImmutable $date, string $time, bool $nextDay = false): CarbonImmutable
    {
        [$hour, $minute] = array_map('intval', explode(':', substr($time, 0, 5)));
        $dt = $date->setTime($hour, $minute, 0);
        if ($nextDay) {
            $dt = $dt->addDay();
        }

        return $dt;
    }

    /**
     * Branch opening window for a specific business date in the business timezone.
     *
     * @return array<string, mixed>
     */
    public function branchShift(Branch $branch, CarbonImmutable $businessDate): array
    {
        $date = $businessDate->startOfDay();
        $period = $this->periodForDate($date);
        $dow = $date->dayOfWeek;
        $effective = $this->effectiveBranchRow($branch, $period, $dow);
        $row = $effective['row'];

        $base = [
            'date' => $date->format('Y-m-d'),
            'day_of_week' => $dow,
            'period' => $period,
            'period_slug' => $period->slug,
            'period_name_ar' => $period->name_ar,
            'period_name_en' => $period->name_en,
            'source_period_id' => $effective['source_period_id'],
            'is_inherited' => $effective['is_inherited'],
        ];

        if (! $row || $row->is_closed) {
            return array_merge($base, [
                'is_closed' => true,
                'opens_at' => null,
                'closes_at' => null,
                'spans_next_day' => false,
                'start' => null,
                'end' => null,
            ]);
        }

        $opensAt = $this->timeString($row->opens_at);
        $closesAt = $this->timeString($row->closes_at);
        $spans = (bool) $row->spans_next_day;
        $start = $this->localDateTime($date, $opensAt, false);
        $end = $this->localDateTime($date, $closesAt, $spans);

        return array_merge($base, [
            'is_closed' => false,
            'opens_at' => $opensAt,
            'closes_at' => $closesAt,
            'spans_next_day' => $spans,
            'start' => $start,
            'end' => $end,
        ]);
    }

    /** @return list<array<string, mixed>> */
    public function weeklyHours(Branch $branch): array
    {
        $today = $this->today();
        $hours = [];
        for ($i = 0; $i < 7; $i++) {
            $date = $today->addDays($i);
            $shift = $this->branchShift($branch, $date);
            $hours[] = [
                'date' => $date->format('Y-m-d'),
                'day_of_week' => $date->dayOfWeek,
                'is_closed' => $shift['is_closed'],
                'opens_at' => $shift['opens_at'],
                'closes_at' => $shift['closes_at'],
                'spans_next_day' => $shift['spans_next_day'],
                'period_slug' => $shift['period_slug'],
                'period_name_ar' => $shift['period_name_ar'],
                'period_name_en' => $shift['period_name_en'],
            ];
        }

        return $hours;
    }

    /**
     * Effective working window for a barber on a business date, including branch intersection and break.
     * A barber_schedules row for the active period overrides the inherited branch hours for that weekday.
     *
     * @return array<string, mixed>
     */
    public function barberDay(Barber $barber, CarbonImmutable $businessDate, ?array $branchShift = null): array
    {
        $date = $businessDate->startOfDay();
        $branchShift ??= $this->branchShift($barber->branch, $date);
        /** @var SchedulePeriod $period */
        $period = $branchShift['period'];
        $dow = $date->dayOfWeek;

        $override = BarberSchedule::query()
            ->where('barber_id', $barber->id)
            ->where('schedule_period_id', $period->id)
            ->where('day_of_week', $dow)
            ->first();

        $result = [
            'date' => $date->format('Y-m-d'),
            'day_of_week' => $dow,
            'period' => $period,
            'branch_shift' => $branchShift,
            'inherited' => $override === null,
            'override' => $override,
            'working' => false,
            'reason' => null,
            'starts_at' => null,
            'ends_at' => null,
            'break_start' => null,
            'break_end' => null,
        ];

        if (! $override) {
            if ($branchShift['is_closed']) {
                return array_merge($result, ['reason' => 'BRANCH_CLOSED']);
            }

            return array_merge($result, [
                'working' => true,
                'starts_at' => $branchShift['start'],
                'ends_at' => $branchShift['end'],
            ]);
        }

        if ($override->is_day_off) {
            return array_merge($result, ['reason' => 'BARBER_DAY_OFF']);
        }

        if ($branchShift['is_closed']) {
            return array_merge($result, ['reason' => 'BRANCH_CLOSED']);
        }

        $startsAt = $this->timeString($override->starts_at);
        $endsAt = $this->timeString($override->ends_at);
        $shiftStart = $this->localDateTime($date, $startsAt, false);
        $shiftEnd = $this->localDateTime($date, $endsAt, (bool) $override->spans_next_day);

        $effectiveStart = $shiftStart->greaterThan($branchShift['start']) ? $shiftStart : $branchShift['start'];
        $effectiveEnd = $shiftEnd->lessThan($branchShift['end']) ? $shiftEnd : $branchShift['end'];

        if ($effectiveStart->greaterThanOrEqualTo($effectiveEnd)) {
            return array_merge($result, ['reason' => 'OUTSIDE_SHIFT']);
        }

        $breakStart = null;
        $breakEnd = null;
        if ($override->break_start && $override->break_end) {
            $breakStartClock = $this->timeString($override->break_start);
            $breakEndClock = $this->timeString($override->break_end);
            $breakNextDay = (bool) $override->spans_next_day && $breakStartClock < $startsAt;
            $breakStart = $this->localDateTime($date, $breakStartClock, $breakNextDay);
            $breakMinutes = $this->clockMinutes($breakEndClock) - $this->clockMinutes($breakStartClock);
            $breakEnd = $breakStart->addMinutes(max(1, $breakMinutes));
        }

        return array_merge($result, [
            'working' => true,
            'starts_at' => $effectiveStart,
            'ends_at' => $effectiveEnd,
            'shift_starts_at' => $shiftStart,
            'shift_ends_at' => $shiftEnd,
            'break_start' => $breakStart,
            'break_end' => $breakEnd,
        ]);
    }

    public function clockMinutes(string $time): int
    {
        [$hour, $minute] = array_map('intval', explode(':', substr($time, 0, 5)));

        return $hour * 60 + $minute;
    }

    /**
     * 7-day matrix for editing a barber's schedule for a schedule period.
     *
     * @return list<array<string, mixed>>
     */
    public function adminBarberDays(Barber $barber, SchedulePeriod $period): array
    {
        $days = [];
        for ($dow = 0; $dow < 7; $dow++) {
            $branchEffective = $this->effectiveBranchRow($barber->branch, $period, $dow);
            $branchRow = $branchEffective['row'];

            $override = BarberSchedule::query()
                ->where('barber_id', $barber->id)
                ->where('schedule_period_id', $period->id)
                ->where('day_of_week', $dow)
                ->first();

            if ($override) {
                $days[] = [
                    'day_of_week' => $dow,
                    'inherit' => false,
                    'is_day_off' => (bool) $override->is_day_off,
                    'starts_at' => $override->is_day_off ? null : $this->timeString($override->starts_at),
                    'ends_at' => $override->is_day_off ? null : $this->timeString($override->ends_at),
                    'spans_next_day' => $override->is_day_off ? false : (bool) $override->spans_next_day,
                    'break_start' => $override->is_day_off ? null : $this->timeString($override->break_start),
                    'break_end' => $override->is_day_off ? null : $this->timeString($override->break_end),
                ];
            } else {
                $days[] = [
                    'day_of_week' => $dow,
                    'inherit' => true,
                    'is_day_off' => false,
                    'starts_at' => $branchRow && ! $branchRow->is_closed ? $this->timeString($branchRow->opens_at) : null,
                    'ends_at' => $branchRow && ! $branchRow->is_closed ? $this->timeString($branchRow->closes_at) : null,
                    'spans_next_day' => $branchRow && ! $branchRow->is_closed ? (bool) $branchRow->spans_next_day : false,
                    'break_start' => null,
                    'break_end' => null,
                ];
            }
        }

        return $days;
    }

    /**
     * Validate a barber override for a weekday against the effective branch window for that period.
     * Returns an error message keyed for validation, or null when valid.
     */
    public function validateBarberOverride(Barber $barber, SchedulePeriod $period, int $dow, array $day): ?string
    {
        if (! empty($day['inherit'])) {
            return null;
        }

        if (! empty($day['is_day_off'])) {
            return null;
        }

        $startsAt = $this->timeString($day['starts_at'] ?? null);
        $endsAt = $this->timeString($day['ends_at'] ?? null);
        if (! $startsAt || ! $endsAt) {
            return 'starts_at and ends_at are required when the day is not inherited or a day off.';
        }

        $spans = (bool) ($day['spans_next_day'] ?? false);
        $startsMinutes = $this->clockMinutes($startsAt);
        $endsMinutes = $this->clockMinutes($endsAt);
        if ((! $spans && $endsMinutes <= $startsMinutes) || ($spans && $endsMinutes > $startsMinutes)) {
            return 'spans_next_day does not match the shift start and end times.';
        }

        $branchDay = $this->adminBranchDays($barber->branch, $period)[$dow];
        if ($branchDay['is_closed']) {
            return 'The branch is closed on this day in the selected schedule period.';
        }

        $shiftStart = $startsMinutes;
        $shiftEnd = $spans ? $endsMinutes + 1440 : $endsMinutes;
        $branchStart = $this->clockMinutes($branchDay['opens_at']);
        $branchEnd = $branchDay['spans_next_day'] ? $this->clockMinutes($branchDay['closes_at']) + 1440 : $this->clockMinutes($branchDay['closes_at']);

        $effStart = max($shiftStart, $branchStart);
        $effEnd = min($shiftEnd, $branchEnd);
        if ($effStart >= $effEnd) {
            return 'The barber shift must overlap the branch opening hours.';
        }

        if (($day['break_start'] ?? null) || ($day['break_end'] ?? null)) {
            if (! ($day['break_start'] ?? null) || ! ($day['break_end'] ?? null)) {
                return 'Both break_start and break_end are required when a break is set.';
            }
            $breakStartClock = $this->clockMinutes($this->timeString($day['break_start']));
            $breakEndClock = $this->clockMinutes($this->timeString($day['break_end']));
            if ($breakEndClock <= $breakStartClock) {
                return 'break_end must be after break_start.';
            }
            $breakOffset = $breakStartClock;
            if ($spans && $breakStartClock < $startsMinutes) {
                $breakOffset += 1440;
            }
            $breakEndOffset = $breakOffset + ($breakEndClock - $breakStartClock);
            if ($breakOffset < $effStart || $breakEndOffset > $effEnd) {
                return 'The break must lie within the effective shift and branch opening hours.';
            }
        }

        return null;
    }
}
