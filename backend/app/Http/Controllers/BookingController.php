<?php

namespace App\Http\Controllers;

use App\Exceptions\ApiException;
use App\Models\Booking;
use App\Services\BookingAvailabilityService;
use App\Services\BookingService;
use App\Support\ApiPresenter;
use App\Support\ApiResponse;
use App\Support\PhoneNumber;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class BookingController extends Controller
{
    public function __construct(
        private BookingAvailabilityService $availability,
        private BookingService $bookingService,
    ) {}

    public function availability(Request $request)
    {
        $data = $request->validate([
            'branch_id' => ['required', 'integer', 'min:1'],
            'service_id' => ['required', 'integer', 'min:1'],
            'date' => ['required', 'date_format:Y-m-d'],
            'barber_id' => ['nullable', 'integer', 'min:1'],
        ]);

        $barberId = isset($data['barber_id']) ? (int) $data['barber_id'] : null;
        [$payload, $meta] = $this->availability->availability(
            (int) $data['branch_id'],
            (int) $data['service_id'],
            (string) $data['date'],
            $barberId
        );

        return ApiResponse::success($payload, null, 200, $meta);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'service_id' => ['required', 'integer', 'exists:services,id'],
            'barber_id' => ['nullable', 'integer', 'exists:barbers,id'],
            'starts_at' => ['required', 'string', 'max:40'],
            'customer_name' => ['required', 'string', 'min:2', 'max:100'],
            'customer_phone' => ['required', 'string', 'max:25'],
            'customer_email' => ['nullable', 'email', 'max:190'],
            'notes' => ['nullable', 'string', 'max:500'],
            'locale' => ['sometimes', 'in:ar,en'],
        ]);

        $validator->after(function ($v) use ($request) {
            $startsAt = $request->input('starts_at');
            if (is_string($startsAt) && $startsAt !== '') {
                $pattern = '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}(?::\d{2})?(?:\.\d{1,6})?(?:Z|[+-]\d{2}:?\d{2})$/';
                if (! preg_match($pattern, $startsAt)) {
                    $v->errors()->add('starts_at', __('validation.iso8601_timezone', ['attribute' => __('validation.attributes.starts_at')]));
                } else {
                    try {
                        CarbonImmutable::parse($startsAt);
                    } catch (\Throwable) {
                        $v->errors()->add('starts_at', __('validation.iso8601_timezone', ['attribute' => __('validation.attributes.starts_at')]));
                    }
                }
            }

            $phone = $request->input('customer_phone');
            if (is_string($phone) && $phone !== '' && ! PhoneNumber::isValid($phone)) {
                $v->errors()->add('customer_phone', __('validation.phone_palestinian', ['attribute' => __('validation.attributes.customer_phone')]));
            }
        });

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $data = $validator->validated();
        $booking = $this->bookingService->create($data, 'web');
        $reference = $booking->reference;

        return ApiResponse::success(
            ['booking' => ApiPresenter::bookingCreated($booking)],
            __('api.booking.created'),
            201,
            null,
            null,
            ['Location' => '/api/v1/bookings/'.$reference]
        );
    }

    public function show(string $reference)
    {
        $normalized = ApiPresenter::parseReference($reference);
        if ($normalized === '') {
            throw new ApiException(404, 'NOT_FOUND', __('api.booking.not_found'));
        }

        $booking = Booking::query()
            ->where('reference', $normalized)
            ->with(['branch', 'service', 'barber'])
            ->first();

        if (! $booking) {
            throw new ApiException(404, 'NOT_FOUND', __('api.booking.not_found'));
        }

        return ApiResponse::success(ApiPresenter::bookingLookup($booking));
    }
}
