<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingSource;
use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\BookingService;
use App\Support\ApiPresenter;
use App\Support\ApiResponse;
use App\Support\PhoneNumber;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminBookingController extends Controller
{
    public function __construct(private BookingService $bookingService) {}

    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:80'],
            'status' => ['nullable', Rule::in(['pending', 'confirmed', 'completed', 'cancelled'])],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'barber_id' => ['nullable', 'integer', 'exists:barbers,id'],
            'service_id' => ['nullable', 'integer', 'exists:services,id'],
            'booking_date' => ['nullable', 'date_format:Y-m-d'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d'],
            'sort' => ['nullable', Rule::in(['newest', 'appointment_asc', 'appointment_desc'])],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $validator = Validator::make($filters, []);
        if (! empty($filters['date_from']) && ! empty($filters['date_to'])) {
            $from = CarbonImmutable::createFromFormat('Y-m-d', $filters['date_from']);
            $to = CarbonImmutable::createFromFormat('Y-m-d', $filters['date_to']);
            if ($to->lessThan($from)) {
                throw ValidationException::withMessages(['date_to' => ['The end date must be on or after the start date.']]);
            }
            if ($from->diffInDays($to) > 366) {
                throw ValidationException::withMessages(['date_to' => ['The date range may not exceed 366 days.']]);
            }
        }

        $query = Booking::query()->with(['service', 'branch', 'barber']);

        if (! empty($filters['q'])) {
            $q = trim($filters['q']);
            $term = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q).'%';
            $digits = preg_replace('/\D+/', '', $q);
            $query->where(function ($w) use ($term, $digits) {
                $w->where('reference', 'like', $term)
                    ->orWhere('customer_name', 'like', $term);
                if ($digits !== null && $digits !== '') {
                    $w->orWhere('customer_phone', 'like', '%'.$digits.'%');
                }
            });
        }
        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (! empty($filters['branch_id'])) {
            $query->where('branch_id', $filters['branch_id']);
        }
        if (! empty($filters['barber_id'])) {
            $query->where('barber_id', $filters['barber_id']);
        }
        if (! empty($filters['service_id'])) {
            $query->where('service_id', $filters['service_id']);
        }
        if (! empty($filters['booking_date'])) {
            $query->whereDate('booking_date', $filters['booking_date']);
        }
        if (! empty($filters['date_from'])) {
            $query->whereDate('booking_date', '>=', $filters['date_from']);
        }
        if (! empty($filters['date_to'])) {
            $query->whereDate('booking_date', '<=', $filters['date_to']);
        }

        match ($filters['sort'] ?? 'newest') {
            'appointment_asc' => $query->orderBy('starts_at')->orderBy('id'),
            'appointment_desc' => $query->orderByDesc('starts_at')->orderByDesc('id'),
            default => $query->orderByDesc('created_at')->orderByDesc('id'),
        };

        $paginator = $query->paginate((int) ($filters['per_page'] ?? 15))->withQueryString();
        $items = collect($paginator->items())->map(fn (Booking $b) => ApiPresenter::bookingAdminListItem($b))->values()->all();

        return ApiResponse::paginated($paginator, $items);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'service_id' => ['required', 'integer', 'exists:services,id'],
            'barber_id' => ['required', 'integer', 'exists:barbers,id'],
            'starts_at' => ['required', 'string', 'max:40'],
            'customer_name' => ['required', 'string', 'min:2', 'max:100'],
            'customer_phone' => ['required', 'string', 'max:25'],
            'customer_email' => ['nullable', 'email', 'max:190'],
            'notes' => ['nullable', 'string', 'max:500'],
            'locale' => ['sometimes', 'in:ar,en'],
            'status' => ['sometimes', Rule::in(['pending', 'confirmed'])],
            'admin_notes' => ['nullable', 'string', 'max:2000'],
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
        $booking = $this->bookingService->create(
            $data,
            BookingSource::Admin->value,
            $request->user(),
            $data['status'] ?? 'confirmed',
            $data['admin_notes'] ?? null
        );

        $booking = $booking->fresh(['service', 'branch', 'barber', 'creator', 'statusChanger']);

        return ApiResponse::success(
            ['booking' => ApiPresenter::bookingAdminDetail($booking)],
            __('api.common.created'),
            201
        );
    }

    public function show(Booking $booking)
    {
        return ApiResponse::success(['booking' => ApiPresenter::bookingAdminDetail($booking)]);
    }

    public function updateStatus(Request $request, Booking $booking)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['pending', 'confirmed', 'completed', 'cancelled'])],
            'admin_notes' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ]);

        $updated = $this->bookingService->transition(
            $booking,
            $data['status'],
            $data['admin_notes'] ?? null,
            $request->exists('admin_notes'),
            $request->user()
        );

        $message = match ($updated->status->value) {
            'confirmed' => __('api.booking.confirmed'),
            'completed' => __('api.booking.completed'),
            'cancelled' => __('api.booking.cancelled'),
            default => __('api.booking.status_updated'),
        };

        return ApiResponse::success(['booking' => ApiPresenter::bookingAdminDetail($updated)], $message);
    }
}
