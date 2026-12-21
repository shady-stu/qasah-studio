<?php

namespace App\Services;

use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Exceptions\ApiException;
use App\Models\Barber;
use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Branch;
use App\Models\Service;
use App\Models\User;
use App\Support\PhoneNumber;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookingService
{
    public function __construct(
        private ScheduleResolver $resolver,
        private BookingAvailabilityService $availability,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(
        array $data,
        string $source = 'web',
        ?User $actor = null,
        ?string $status = null,
        ?string $adminNotes = null,
    ): Booking {
        $phone = PhoneNumber::normalize($data['customer_phone'] ?? null);
        if ($phone === null) {
            throw ValidationException::withMessages([
                'customer_phone' => [__('validation.phone_palestinian', ['attribute' => __('validation.attributes.customer_phone')])],
            ]);
        }

        $startsAtUtc = CarbonImmutable::parse($data['starts_at'])->utc();
        $tz = $this->resolver->timezone();

        if ($source === BookingSource::Web->value) {
            $statusValue = BookingStatus::Pending->value;
        } else {
            $statusValue = $status ?: BookingStatus::Confirmed->value;
            if (! in_array($statusValue, [BookingStatus::Pending->value, BookingStatus::Confirmed->value], true)) {
                throw ValidationException::withMessages(['status' => ['Status must be pending or confirmed.']]);
            }
        }

        $initialStatus = BookingStatus::from($statusValue);

        try {
            return DB::transaction(function () use ($data, $source, $actor, $initialStatus, $startsAtUtc, $tz, $phone, $adminNotes) {
                $branch = Branch::query()->find($data['branch_id'] ?? null);
                if (! $branch || ! $branch->is_active) {
                    $this->notBookable('BRANCH_INACTIVE');
                }

                $service = Service::query()->published()->bookable()->find($data['service_id'] ?? null);
                if (! $service) {
                    $this->notBookable('SERVICE_NOT_BOOKABLE');
                }

                $duration = (int) $service->duration_minutes;
                $endsAtUtc = $startsAtUtc->addMinutes($duration);

                $localDay = $startsAtUtc->setTimezone($tz)->startOfDay();
                $previousShift = $this->resolver->branchShift($branch, $localDay->subDay());
                if (! $previousShift['is_closed']
                    && $startsAtUtc->greaterThanOrEqualTo($previousShift['start']->utc())
                    && $startsAtUtc->lessThan($previousShift['end']->utc())) {
                    $businessDate = $localDay->subDay();
                } else {
                    $businessDate = $localDay;
                }

                $today = $this->resolver->today();
                $maxAdvance = (int) config('qasah.booking.max_advance_days', 30);
                if ($businessDate->lessThan($today) || $businessDate->greaterThan($today->addDays($maxAdvance))) {
                    $this->notBookable('OUTSIDE_BOOKING_WINDOW');
                }

                $branchShift = $this->resolver->branchShift($branch, $businessDate);
                if ($branchShift['is_closed']) {
                    $this->notBookable('BRANCH_CLOSED');
                }

                $shiftStartUtc = $branchShift['start']->utc();
                $shiftEndUtc = $branchShift['end']->utc();
                if ($startsAtUtc->lessThan($shiftStartUtc) || $startsAtUtc->greaterThanOrEqualTo($shiftEndUtc) || $endsAtUtc->greaterThan($shiftEndUtc)) {
                    $this->notBookable('OUTSIDE_SHIFT');
                }

                $interval = (int) $branch->slot_interval_minutes;
                $offsetSeconds = $startsAtUtc->getTimestamp() - $shiftStartUtc->getTimestamp();
                if ($offsetSeconds % ($interval * 60) !== 0) {
                    $this->notBookable('OFF_GRID');
                }

                $minNotice = (int) config('qasah.booking.min_notice_minutes', 60);
                if ($startsAtUtc->lessThan(CarbonImmutable::now('UTC')->addMinutes($minNotice))) {
                    $this->notBookable('TOO_SOON');
                }

                $requestedBarberId = isset($data['barber_id']) && $data['barber_id'] !== null ? (int) $data['barber_id'] : null;
                $eligible = $this->availability->eligibleBarbers($branch, $service, $requestedBarberId);
                if ($eligible->isEmpty()) {
                    $this->notBookable($requestedBarberId !== null ? 'BARBER_NOT_ELIGIBLE' : 'BARBER_NOT_ELIGIBLE');
                }

                $barberIds = $eligible->pluck('id')->all();
                $locked = Barber::query()
                    ->whereIn('id', $barberIds)
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                $reasonCounts = [];
                $chosen = null;

                foreach ($locked as $barber) {
                    $barber->setRelation('branch', $branch);
                    $day = $this->resolver->barberDay($barber, $businessDate, $branchShift);

                    if (! $day['working']) {
                        $reasonCounts[$day['reason'] ?? 'OUTSIDE_SHIFT'] = ($reasonCounts[$day['reason'] ?? 'OUTSIDE_SHIFT'] ?? 0) + 1;
                        continue;
                    }

                    $barberStartUtc = $day['starts_at']->utc();
                    $barberEndUtc = $day['ends_at']->utc();
                    if ($startsAtUtc->lessThan($barberStartUtc) || $endsAtUtc->greaterThan($barberEndUtc)) {
                        $reasonCounts['OUTSIDE_SHIFT'] = ($reasonCounts['OUTSIDE_SHIFT'] ?? 0) + 1;
                        continue;
                    }

                    if ($day['break_start'] && $day['break_end']) {
                        $breakStartUtc = $day['break_start']->utc();
                        $breakEndUtc = $day['break_end']->utc();
                        if ($startsAtUtc->lessThan($breakEndUtc) && $endsAtUtc->greaterThan($breakStartUtc)) {
                            $reasonCounts['INSIDE_BREAK'] = ($reasonCounts['INSIDE_BREAK'] ?? 0) + 1;
                            continue;
                        }
                    }

                    if ($this->availability->isSlotFree($barber->id, $startsAtUtc, $duration)) {
                        $chosen = $barber;
                        break;
                    }

                    $reasonCounts['SLOT_TAKEN'] = ($reasonCounts['SLOT_TAKEN'] ?? 0) + 1;
                }

                if (! $chosen) {
                    if ($requestedBarberId !== null && isset($reasonCounts['SLOT_TAKEN'])) {
                        throw new ApiException(409, 'SLOT_UNAVAILABLE', __('api.errors.slot_unavailable'));
                    }

                    if ($requestedBarberId !== null) {
                        $reason = $this->dispatchReason($reasonCounts);
                        $this->notBookable($reason);
                    }

                    if (isset($reasonCounts['INSIDE_BREAK']) || isset($reasonCounts['OUTSIDE_SHIFT'])) {
                        $reason = isset($reasonCounts['INSIDE_BREAK']) && ! isset($reasonCounts['OUTSIDE_SHIFT']) ? 'INSIDE_BREAK' : 'OUTSIDE_SHIFT';
                        $this->notBookable($reason);
                    }
                    if (isset($reasonCounts['BARBER_DAY_OFF'])) {
                        $this->notBookable('BARBER_DAY_OFF');
                    }
                    if (isset($reasonCounts['SLOT_TAKEN'])) {
                        $this->notBookable('SLOT_TAKEN');
                    }

                    $this->notBookable('OUTSIDE_SHIFT');
                }

                $reference = $this->generateReference();
                $now = now()->utc();
                $confirmed = $initialStatus === BookingStatus::Confirmed;

                $booking = Booking::query()->create([
                    'reference' => $reference,
                    'branch_id' => $branch->id,
                    'service_id' => $service->id,
                    'barber_id' => $chosen->id,
                    'customer_name' => trim((string) $data['customer_name']),
                    'customer_phone' => $phone,
                    'customer_email' => $data['customer_email'] ?? null,
                    'notes' => $data['notes'] ?? null,
                    'locale' => $data['locale'] ?? 'ar',
                    'booking_date' => $businessDate->format('Y-m-d'),
                    'starts_at' => $startsAtUtc->format('Y-m-d H:i:s'),
                    'ends_at' => $endsAtUtc->format('Y-m-d H:i:s'),
                    'duration_minutes' => $duration,
                    'price_ils' => $service->price_ils,
                    'service_name_ar' => $service->name_ar,
                    'service_name_en' => $service->name_en,
                    'branch_name_ar' => $branch->name_ar,
                    'branch_name_en' => $branch->name_en,
                    'barber_name_ar' => $chosen->name_ar,
                    'barber_name_en' => $chosen->name_en,
                    'status' => $initialStatus->value,
                    'source' => $source,
                    'admin_notes' => $adminNotes,
                    'created_by' => $actor?->id,
                    'status_changed_by' => $actor?->id,
                    'confirmed_at' => $confirmed ? $now : null,
                ]);

                $createdAt = $now->format('Y-m-d H:i:s');
                foreach ($this->availability->coveredBlocks($startsAtUtc, $duration) as $block) {
                    BookingSlot::query()->create([
                        'booking_id' => $booking->id,
                        'barber_id' => $chosen->id,
                        'slot_at' => $block,
                        'created_at' => $createdAt,
                    ]);
                }

                return $booking->fresh(['branch', 'service', 'barber']);
            });
        } catch (QueryException $e) {
            if ($this->isDuplicateKey($e)) {
                throw new ApiException(409, 'SLOT_UNAVAILABLE', __('api.errors.slot_unavailable'));
            }

            throw $e;
        }
    }

    public function transition(Booking $booking, string $to, ?string $adminNotes, bool $notesProvided, User $actor): Booking
    {
        return DB::transaction(function () use ($booking, $to, $adminNotes, $notesProvided, $actor) {
            $current = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();
            $from = $current->status;
            $target = BookingStatus::tryFrom($to);

            if (! $target || ! $from->canTransitionTo($target)) {
                throw new ApiException(
                    422,
                    'INVALID_STATUS_TRANSITION',
                    __('api.errors.invalid_status_transition'),
                    [
                        'from' => $from->value,
                        'to' => $to,
                        'allowed' => $from->allowedValues(),
                    ]
                );
            }

            $now = now()->utc();
            $current->status = $target;
            $current->status_changed_by = $actor->id;

            if ($notesProvided) {
                $current->admin_notes = $adminNotes;
            }

            if ($target === BookingStatus::Confirmed) {
                $current->confirmed_at = $now;
            } elseif ($target === BookingStatus::Completed) {
                $current->completed_at = $now;
            } elseif ($target === BookingStatus::Cancelled) {
                $current->cancelled_at = $now;
                BookingSlot::query()->where('booking_id', $current->id)->delete();
            }

            $current->save();

            return $current->fresh(['branch', 'service', 'barber', 'creator', 'statusChanger']);
        });
    }

    private function notBookable(string $reason): never
    {
        throw new ApiException(
            422,
            'SLOT_NOT_BOOKABLE',
            __('api.errors.slot_not_bookable'),
            ['reason' => $reason]
        );
    }

    /** @param array<string, int> $reasonCounts */
    private function dispatchReason(array $reasonCounts): string
    {
        foreach (['BARBER_DAY_OFF', 'INSIDE_BREAK', 'OUTSIDE_SHIFT', 'SLOT_TAKEN'] as $reason) {
            if (isset($reasonCounts[$reason])) {
                return $reason;
            }
        }

        return 'OUTSIDE_SHIFT';
    }

    private function generateReference(): string
    {
        $alphabet = (string) config('qasah.booking.reference_alphabet', 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789');

        for ($attempt = 0; $attempt < 20; $attempt++) {
            $block = function () use ($alphabet) {
                $out = '';
                for ($i = 0; $i < 4; $i++) {
                    $out .= $alphabet[random_int(0, strlen($alphabet) - 1)];
                }

                return $out;
            };

            $reference = 'QS-'.$block().'-'.$block();
            if (! Booking::query()->where('reference', $reference)->exists()) {
                return $reference;
            }
        }

        throw new \RuntimeException('Unable to generate a unique booking reference.');
    }

    private function isDuplicateKey(QueryException $e): bool
    {
        $sqlState = $e->errorInfo[0] ?? null;
        $driverCode = $e->errorInfo[1] ?? null;

        return $sqlState === '23000' || $driverCode === 1062;
    }
}
