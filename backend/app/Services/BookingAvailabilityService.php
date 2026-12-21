<?php

namespace App\Services;

use App\Enums\ServiceType;
use App\Models\Barber;
use App\Models\BookingSlot;
use App\Models\Branch;
use App\Models\Service;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class BookingAvailabilityService
{
    public function __construct(private ScheduleResolver $resolver) {}

    /**
     * Active barbers at the branch offering the service, ordered by sort_order, id.
     *
     * @return Collection<int, Barber>
     */
    public function eligibleBarbers(Branch $branch, Service $service, ?int $barberId = null): Collection
    {
        $query = Barber::query()
            ->where('is_active', true)
            ->where('branch_id', $branch->id)
            ->whereHas('services', fn ($q) => $q->where('services.id', $service->id))
            ->with(['branch', 'photo', 'services' => fn ($q) => $q->where('status', 'published')->where('type', '!=', ServiceType::Product->value)])
            ->orderBy('sort_order')
            ->orderBy('id');

        if ($barberId !== null) {
            $query->where('id', $barberId);
        }

        return $query->get();
    }

    /** @return list<string> */
    public function coveredBlocks(CarbonImmutable $startUtc, int $durationMinutes): array
    {
        $blocks = [];
        $cursor = $startUtc->utc()->startOfMinute();
        $rounded = $cursor->minute - ($cursor->minute % 5);
        $cursor = $cursor->setTime($cursor->hour, $rounded, 0);

        for ($offset = 0; $offset < $durationMinutes; $offset += 5) {
            $blocks[] = $cursor->addMinutes($offset)->format('Y-m-d H:i:s');
        }

        return $blocks;
    }

    public function isSlotFree(int $barberId, CarbonImmutable $startUtc, int $durationMinutes): bool
    {
        $blocks = $this->coveredBlocks($startUtc, $durationMinutes);

        return ! BookingSlot::query()
            ->where('barber_id', $barberId)
            ->whereIn('slot_at', $blocks)
            ->exists();
    }

    /**
     * @return array{0: array<string, mixed>, 1: array<string, mixed>}
     */
    public function availability(int $branchId, int $serviceId, string $dateString, ?int $barberId): array
    {
        $branch = Branch::query()->where('is_active', true)->find($branchId);
        if (! $branch) {
            throw ValidationException::withMessages(['branch_id' => ['The selected branch is invalid or inactive.']]);
        }

        $service = Service::query()->published()->bookable()->find($serviceId);
        if (! $service) {
            throw ValidationException::withMessages(['service_id' => ['The selected service is invalid or not bookable online.']]);
        }

        try {
            $date = $this->resolver->parseDate($dateString);
        } catch (\Throwable) {
            throw ValidationException::withMessages(['date' => ['The date must be a valid YYYY-MM-DD date.']]);
        }

        $eligible = $this->eligibleBarbers($branch, $service, $barberId);
        if ($barberId !== null && $eligible->isEmpty()) {
            throw ValidationException::withMessages(['barber_id' => ['The selected barber is not available for this service at this branch.']]);
        }

        $today = $this->resolver->today();
        $todayString = $today->format('Y-m-d');
        $maxAdvanceDays = (int) config('qasah.booking.max_advance_days', 30);
        $minNoticeMinutes = (int) config('qasah.booking.min_notice_minutes', 60);
        $maxDate = $today->addDays($maxAdvanceDays);

        $window = [
            'min_date' => $todayString,
            'max_date' => $maxDate->format('Y-m-d'),
            'min_notice_minutes' => $minNoticeMinutes,
            'slot_interval_minutes' => $branch->slot_interval_minutes,
        ];

        $meta = [
            'previous_date' => $date->subDay()->format('Y-m-d'),
            'next_date' => $date->addDay()->format('Y-m-d'),
            'window' => $window,
        ];

        $data = [
            'branch' => [
                'id' => $branch->id,
                'slug' => $branch->slug,
                'name_ar' => $branch->name_ar,
                'name_en' => $branch->name_en,
            ],
            'service' => [
                'id' => $service->id,
                'slug' => $service->slug,
                'name_ar' => $service->name_ar,
                'name_en' => $service->name_en,
                'type' => $service->type->value,
                'duration_minutes' => $service->duration_minutes,
                'price_ils' => (string) $service->price_ils,
            ],
            'requested_barber_id' => $barberId,
            'business_date' => $date->format('Y-m-d'),
            'timezone' => $this->resolver->timezone(),
            'day_status' => 'open',
            'message_code' => 'OK',
            'slots' => [],
        ];

        $dateStringLocal = $date->format('Y-m-d');
        if ($dateStringLocal < $todayString || $dateStringLocal > $maxDate->format('Y-m-d')) {
            $data['day_status'] = 'outside_window';
            $data['message_code'] = 'OUTSIDE_BOOKING_WINDOW';

            return [$data, $meta];
        }

        $branchShift = $this->resolver->branchShift($branch, $date);
        if ($branchShift['is_closed']) {
            $data['day_status'] = 'closed';
            $data['message_code'] = 'BRANCH_CLOSED';

            return [$data, $meta];
        }

        if ($eligible->isEmpty()) {
            $data['day_status'] = 'no_barbers';
            $data['message_code'] = 'NO_ELIGIBLE_BARBERS';

            return [$data, $meta];
        }

        $barberDays = [];
        $workingBarbers = [];
        foreach ($eligible as $barber) {
            $barber->setRelation('branch', $branch);
            $day = $this->resolver->barberDay($barber, $date, $branchShift);
            $barberDays[$barber->id] = $day;
            if ($day['working']) {
                $workingBarbers[] = $barber;
            }
        }

        if ($workingBarbers === []) {
            $data['day_status'] = 'no_barbers';
            $data['message_code'] = 'BARBER_DAY_OFF';

            return [$data, $meta];
        }

        $duration = (int) $service->duration_minutes;
        $interval = (int) $branch->slot_interval_minutes;
        $tz = $this->resolver->timezone();

        $shiftStartLocal = $branchShift['start'];
        $shiftEndLocal = $branchShift['end'];
        $nowUtc = CarbonImmutable::now('UTC');
        $earliestUtc = $nowUtc->addMinutes($minNoticeMinutes);

        $lookupStart = $shiftStartLocal->utc()->format('Y-m-d H:i:s');
        $lookupEnd = $shiftEndLocal->utc()->format('Y-m-d H:i:s');
        $workingIds = array_map(fn (Barber $b) => $b->id, $workingBarbers);

        $taken = [];
        BookingSlot::query()
            ->whereIn('barber_id', $workingIds)
            ->where('slot_at', '>=', $lookupStart)
            ->where('slot_at', '<', $lookupEnd)
            ->get(['barber_id', 'slot_at'])
            ->each(function (BookingSlot $slot) use (&$taken) {
                $taken[$slot->barber_id.'|'.$slot->slot_at->utc()->format('Y-m-d H:i:s')] = true;
            });

        $slots = [];
        $cursor = $shiftStartLocal->copy();
        $guard = 0;

        while ($cursor->lessThan($shiftEndLocal) && $guard < 1000) {
            $guard++;
            $slotStartLocal = $cursor->copy();
            $slotStartUtc = $slotStartLocal->utc();
            $slotEndLocal = $slotStartLocal->addMinutes($duration);
            $slotEndUtc = $slotStartUtc->addMinutes($duration);

            if ($slotStartUtc->lessThan($earliestUtc) || $slotEndUtc->greaterThan($shiftEndLocal->utc())) {
                $cursor = $cursor->addMinutes($interval);
                continue;
            }

            $availableIds = [];
            foreach ($workingBarbers as $barber) {
                $day = $barberDays[$barber->id];
                if ($slotStartUtc->lessThan($day['starts_at']->utc()) || $slotEndUtc->greaterThan($day['ends_at']->utc())) {
                    continue;
                }
                if ($day['break_start'] && $day['break_end']) {
                    $breakStartUtc = $day['break_start']->utc();
                    $breakEndUtc = $day['break_end']->utc();
                    if ($slotStartUtc->lessThan($breakEndUtc) && $slotEndUtc->greaterThan($breakStartUtc)) {
                        continue;
                    }
                }

                $free = true;
                $blocks = $this->coveredBlocks($slotStartUtc, $duration);
                foreach ($blocks as $block) {
                    if (isset($taken[$barber->id.'|'.$block])) {
                        $free = false;
                        break;
                    }
                }
                if ($free) {
                    $availableIds[] = $barber->id;
                }
            }

            if ($availableIds !== []) {
                $slots[] = [
                    'starts_at' => $slotStartUtc->format('Y-m-d\TH:i:s\Z'),
                    'starts_at_local' => $slotStartLocal->toIso8601String(),
                    'ends_at_local' => $slotEndLocal->toIso8601String(),
                    'barber_ids' => $availableIds,
                    'first_available_barber_id' => $availableIds[0],
                ];
            }

            $cursor = $cursor->addMinutes($interval);
        }

        if ($slots === []) {
            $data['day_status'] = 'fully_booked';
            $data['message_code'] = 'FULLY_BOOKED';
        } else {
            $data['slots'] = $slots;
        }

        return [$data, $meta];
    }
}
