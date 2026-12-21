<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Services\SettingsService;
use App\Support\ApiResponse;
use App\Support\PhoneNumber;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class AdminSettingController extends Controller
{
    public function __construct(private SettingsService $settings) {}

    public function index()
    {
        return ApiResponse::success(['groups' => $this->settings->allForAdmin()]);
    }

    public function update(Request $request, string $group)
    {
        $schema = $this->settings->groupSchema($group);
        if ($schema === null) {
            throw new ApiException(404, 'NOT_FOUND', __('api.errors.not_found'));
        }

        $raw = $request->input('settings');
        if (! is_array($raw)) {
            throw ValidationException::withMessages(['settings' => ['The settings field must be an object of key/value pairs.']]);
        }

        $unknown = array_diff(array_keys($raw), array_keys($schema));
        if ($unknown !== []) {
            $errors = [];
            foreach ($unknown as $key) {
                $errors['settings.'.$key] = ["Unknown setting key: {$key}"];
            }
            throw ValidationException::withMessages($errors);
        }

        $rules = [];
        foreach ($raw as $key => $value) {
            $definition = $schema[$key];
            $fieldRules = $definition['rules'] ?? ['nullable'];

            if (($definition['type'] ?? null) === 'media') {
                $fieldRules = array_values(array_filter($fieldRules, fn ($rule) => $rule !== 'integer'));
                $fieldRules[] = 'integer';
                $fieldRules[] = 'exists:media,id';
            }

            $rules['settings.'.$key] = $fieldRules;
        }

        $validator = Validator::make($request->all(), $rules);

        $validator->after(function ($v) use ($raw, $schema) {
            foreach ($raw as $key => $value) {
                $type = $schema[$key]['type'] ?? null;
                $path = 'settings.'.$key;

                if ($type === 'phone' && is_string($value) && trim($value) !== '' && ! PhoneNumber::isValid($value)) {
                    $v->errors()->add($path, __('validation.phone_palestinian', ['attribute' => __('validation.attributes.phone')]));
                }

                if ($type === 'url' && is_string($value) && trim($value) !== '' && ! str_starts_with($value, 'https://')) {
                    $v->errors()->add($path, 'URLs must begin with https://.');
                }

                if ($type === 'path' && is_string($value) && trim($value) !== '') {
                    $ok = (str_starts_with($value, '/') && ! str_starts_with($value, '//'))
                        || str_starts_with($value, 'https://');
                    if (! $ok) {
                        $v->errors()->add($path, 'Enter an internal path starting with / or an https:// URL.');
                    }
                }
            }
        });

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $values = [];
        foreach ($raw as $key => $value) {
            $type = $schema[$key]['type'] ?? null;
            if ($type === 'phone' && is_string($value) && trim($value) !== '') {
                $value = PhoneNumber::normalize($value) ?? $value;
            } elseif ($type === 'boolean') {
                $value = filter_var($value, FILTER_VALIDATE_BOOLEAN);
            } elseif ($type === 'integer' && $value !== null && $value !== '') {
                $value = (int) $value;
            } elseif ($type === 'media') {
                $value = $value === null || $value === '' ? null : (int) $value;
            } elseif (is_string($value)) {
                $value = trim($value);
                if ($value === '') {
                    $value = null;
                }
            }
            $values[$key] = $value;
        }

        $updated = $this->settings->updateGroup($group, $values, $request->user());

        return ApiResponse::success(['settings' => $updated], __('api.common.saved'));
    }
}
