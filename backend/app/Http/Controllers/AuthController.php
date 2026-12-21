<?php

namespace App\Http\Controllers;

use App\Exceptions\ApiException;
use App\Models\User;
use App\Support\ApiPresenter;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:190'],
            'password' => ['required', 'string', 'max:200'],
            'remember' => ['sometimes', 'boolean'],
        ]);

        $email = strtolower(trim($data['email']));
        $user = User::query()->where('email', $email)->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['email' => [__('api.auth.failed')]]);
        }

        if (! $user->is_active) {
            throw new ApiException(403, 'ACCOUNT_DISABLED', __('api.auth.account_disabled'));
        }

        Auth::guard('web')->login($user, (bool) ($data['remember'] ?? false));

        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        $user->forceFill(['last_login_at' => now()->utc()])->save();

        return ApiResponse::success(['user' => ApiPresenter::userAuth($user->fresh())], __('api.auth.success'));
    }

    public function logout(Request $request)
    {
        Auth::guard('web')->logout();

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return ApiResponse::noContent();
    }

    public function me(Request $request)
    {
        return ApiResponse::success(['user' => ApiPresenter::userAuth($request->user())]);
    }
}
