<?php

namespace App\Http\Controllers\Admin;

use App\Enums\InquiryStatus;
use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Models\ContactInquiry;
use App\Support\ApiPresenter;
use App\Support\ApiResponse;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminInquiryController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:80'],
            'status' => ['nullable', Rule::in(['new', 'in_progress', 'resolved'])],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d'],
            'sort' => ['nullable', Rule::in(['newest', 'oldest'])],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        if (! empty($filters['date_from']) && ! empty($filters['date_to'])) {
            $from = CarbonImmutable::createFromFormat('Y-m-d', $filters['date_from']);
            $to = CarbonImmutable::createFromFormat('Y-m-d', $filters['date_to']);
            if ($to->lessThan($from)) {
                throw ValidationException::withMessages(['date_to' => ['The end date must be on or after the start date.']]);
            }
        }

        $query = ContactInquiry::query()->with(['branch', 'handler']);

        if (! empty($filters['q'])) {
            $q = trim($filters['q']);
            $term = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q).'%';
            $digits = preg_replace('/\D+/', '', $q);
            $query->where(function ($w) use ($term, $digits) {
                $w->where('name', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('subject', 'like', $term)
                    ->orWhere('message', 'like', $term)
                    ->orWhere('phone', 'like', $term);
                if ($digits !== null && $digits !== '') {
                    $w->orWhere('phone', 'like', '%'.$digits.'%');
                }
            });
        }
        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (! empty($filters['branch_id'])) {
            $query->where('branch_id', $filters['branch_id']);
        }
        if (! empty($filters['date_from'])) {
            $query->where('created_at', '>=', $filters['date_from'].' 00:00:00');
        }
        if (! empty($filters['date_to'])) {
            $query->where('created_at', '<=', $filters['date_to'].' 23:59:59');
        }

        match ($filters['sort'] ?? 'newest') {
            'oldest' => $query->orderBy('created_at')->orderBy('id'),
            default => $query->orderByDesc('created_at')->orderByDesc('id'),
        };

        $paginator = $query->paginate((int) ($filters['per_page'] ?? 15))->withQueryString();
        $items = collect($paginator->items())->map(fn (ContactInquiry $i) => ApiPresenter::inquiry($i))->values()->all();

        return ApiResponse::paginated($paginator, $items);
    }

    public function show(ContactInquiry $inquiry)
    {
        return ApiResponse::success(['inquiry' => ApiPresenter::inquiry($inquiry)]);
    }

    public function update(Request $request, ContactInquiry $inquiry)
    {
        $data = $request->validate([
            'status' => ['sometimes', Rule::in(['new', 'in_progress', 'resolved'])],
            'admin_notes' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ]);

        if (! $request->exists('status') && ! $request->exists('admin_notes')) {
            throw ValidationException::withMessages(['status' => ['Provide a status or admin_notes value to update.']]);
        }

        $hasStatus = $request->exists('status');
        $target = $hasStatus ? InquiryStatus::from($data['status']) : null;

        if ($target !== null && ! in_array($target, $inquiry->status->allowedTransitions(), true)) {
            throw new ApiException(
                422,
                'INVALID_STATUS_TRANSITION',
                __('api.errors.invalid_status_transition'),
                [
                    'from' => $inquiry->status->value,
                    'to' => $target->value,
                    'allowed' => $inquiry->status->allowedValues(),
                ]
            );
        }

        $changed = false;
        if ($request->exists('admin_notes') && $request->input('admin_notes') !== $inquiry->admin_notes) {
            $inquiry->admin_notes = $data['admin_notes'] ?? null;
            $changed = true;
        }

        if ($target !== null && $target !== $inquiry->status) {
            $inquiry->status = $target;
            if ($target === InquiryStatus::Resolved) {
                $inquiry->resolved_at = now()->utc();
            } else {
                $inquiry->resolved_at = null;
            }
            $changed = true;
        }

        if ($changed || $hasStatus) {
            $inquiry->handled_by = $request->user()->id;
        }

        if ($changed) {
            $inquiry->save();
        } elseif ($inquiry->isDirty()) {
            // Same-status no-op: only the handler changed, keep timestamps untouched.
            $inquiry->timestamps = false;
            $inquiry->save();
        }

        return ApiResponse::success(
            ['inquiry' => ApiPresenter::inquiry($inquiry->fresh(['branch', 'handler']))],
            __('api.inquiry.updated')
        );
    }
}
