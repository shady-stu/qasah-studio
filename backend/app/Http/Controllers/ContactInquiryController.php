<?php

namespace App\Http\Controllers;

use App\Models\ContactInquiry;
use App\Support\ApiResponse;
use App\Support\PhoneNumber;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ContactInquiryController extends Controller
{
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'phone' => ['required', 'string', 'max:25'],
            'email' => ['nullable', 'email', 'max:190'],
            'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where('is_active', true)],
            'subject' => ['required', 'string', 'min:3', 'max:150'],
            'message' => ['required', 'string', 'min:10', 'max:2000'],
            'locale' => ['sometimes', 'in:ar,en'],
            'website' => ['nullable', 'string', 'max:255'],
        ]);

        $validator->after(function ($v) use ($request) {
            $phone = $request->input('phone');
            if (is_string($phone) && $phone !== '' && ! PhoneNumber::isValid($phone)) {
                $v->errors()->add('phone', __('validation.phone_palestinian', ['attribute' => __('validation.attributes.phone')]));
            }
        });

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $data = $validator->validated();

        // Honeypot: silently discard obvious bots with the same generic response.
        if (! empty($data['website'])) {
            return ApiResponse::success(['received' => true], __('api.contact.received'), 201);
        }

        ContactInquiry::query()->create([
            'branch_id' => $data['branch_id'] ?? null,
            'name' => trim($data['name']),
            'phone' => PhoneNumber::normalize($data['phone']),
            'email' => $data['email'] ?? null,
            'subject' => trim($data['subject']),
            'message' => trim($data['message']),
            'locale' => $data['locale'] ?? 'ar',
            'status' => 'new',
        ]);

        return ApiResponse::success(['received' => true], __('api.contact.received'), 201);
    }
}
