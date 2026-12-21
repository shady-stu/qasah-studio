<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\ApiPresenter;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AdminUserController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:80'],
            'role' => ['nullable', Rule::in(['admin', 'editor'])],
            'is_active' => ['nullable', Rule::in(['0', '1', 0, 1])],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = User::query();
        if (! empty($filters['q'])) {
            $term = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], trim($filters['q'])).'%';
            $query->where(fn ($w) => $w->where('name', 'like', $term)->orWhere('email', 'like', $term));
        }
        if (! empty($filters['role'])) {
            $query->where('role', $filters['role']);
        }
        if (isset($filters['is_active']) && $filters['is_active'] !== '') {
            $query->where('is_active', (bool) $filters['is_active']);
        }

        $paginator = $query->orderBy('id')->paginate((int) ($filters['per_page'] ?? 15))->withQueryString();
        $items = collect($paginator->items())->map(fn (User $u) => ApiPresenter::userAdmin($u))->values()->all();

        return ApiResponse::paginated($paginator, $items);
    }

    public function store(Request $request)
    {
        $this->normalizeEmail($request);

        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'password' => ['required', 'string', 'confirmed', Password::min(12)->letters()->numbers()],
            'role' => ['required', Rule::in(['admin', 'editor'])],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $data = $validator->validated();

        $user = User::query()->create([
            'name' => trim($data['name']),
            'email' => strtolower(trim($data['email'])),
            'password' => $data['password'],
            'role' => $data['role'],
            'is_active' => (bool) ($data['is_active'] ?? true),
        ]);

        return ApiResponse::success(['user' => ApiPresenter::userAdmin($user)], __('api.common.created'), 201);
    }

    public function show(User $user)
    {
        return ApiResponse::success(['user' => ApiPresenter::userAdmin($user)]);
    }

    public function update(Request $request, User $user)
    {
        $this->normalizeEmail($request);

        if ($request->exists('password') && ($request->input('password') === null || $request->input('password') === '')) {
            $request->request->remove('password');
            $request->query->remove('password');
        }

        $validator = Validator::make($request->all(), [
            'name' => ['sometimes', 'required', 'string', 'max:100'],
            'email' => ['sometimes', 'required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['sometimes', 'required', 'string', 'confirmed', Password::min(12)->letters()->numbers()],
            'role' => ['sometimes', 'required', Rule::in(['admin', 'editor'])],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $data = $validator->validated();
        $actor = $request->user();

        $newRole = isset($data['role']) ? UserRole::from($data['role']) : $user->role;
        $newActive = array_key_exists('is_active', $data) ? (bool) $data['is_active'] : (bool) $user->is_active;

        $roleChanged = $newRole !== $user->role;
        $activeChanged = $newActive !== (bool) $user->is_active;

        if ($actor->id === $user->id && ($roleChanged || $activeChanged)) {
            throw new ApiException(409, 'SELF_ACTION_NOT_ALLOWED', __('api.errors.self_action_not_allowed'));
        }

        $wasActiveAdmin = $user->role === UserRole::Admin && (bool) $user->is_active;
        $willBeActiveAdmin = $newRole === UserRole::Admin && $newActive;

        if ($wasActiveAdmin && ! $willBeActiveAdmin) {
            $otherActiveAdmins = User::query()
                ->where('role', UserRole::Admin->value)
                ->where('is_active', true)
                ->where('id', '!=', $user->id)
                ->count();

            if ($otherActiveAdmins === 0) {
                throw new ApiException(409, 'LAST_ADMIN_PROTECTED', __('api.errors.last_admin_protected'));
            }
        }

        $fill = [];
        if (array_key_exists('name', $data)) {
            $fill['name'] = trim($data['name']);
        }
        if (array_key_exists('email', $data)) {
            $fill['email'] = strtolower(trim($data['email']));
        }
        if (array_key_exists('role', $data)) {
            $fill['role'] = $newRole->value;
        }
        if (array_key_exists('is_active', $data)) {
            $fill['is_active'] = $newActive;
        }

        $passwordChanged = ! empty($data['password']);
        if ($passwordChanged) {
            $fill['password'] = $data['password'];
        }

        if ($fill !== []) {
            $user->fill($fill)->save();
        }

        if ($passwordChanged) {
            $this->invalidateOtherSessions($user->id, $request);
        }

        return ApiResponse::success(['user' => ApiPresenter::userAdmin($user->fresh())], __('api.common.updated'));
    }

    public function destroy(Request $request, User $user)
    {
        $actor = $request->user();

        if ($actor->id === $user->id) {
            throw new ApiException(409, 'SELF_ACTION_NOT_ALLOWED', __('api.errors.self_action_not_allowed'));
        }

        if ($user->role === UserRole::Admin && $user->is_active) {
            $otherActiveAdmins = User::query()
                ->where('role', UserRole::Admin->value)
                ->where('is_active', true)
                ->where('id', '!=', $user->id)
                ->count();

            if ($otherActiveAdmins === 0) {
                throw new ApiException(409, 'LAST_ADMIN_PROTECTED', __('api.errors.last_admin_protected'));
            }
        }

        $user->delete();

        return ApiResponse::noContent();
    }

    private function normalizeEmail(Request $request): void
    {
        if (is_string($request->input('email'))) {
            $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);
        }
    }

    private function invalidateOtherSessions(int $userId, Request $request): void
    {
        try {
            if (! Schema::hasTable('sessions')) {
                return;
            }

            $query = DB::table('sessions')->where('user_id', $userId);
            if ($request->hasSession()) {
                $query->where('id', '!=', $request->session()->getId());
            }
            $query->delete();
        } catch (\Throwable $e) {
            logger()->warning('Failed to invalidate sessions after password change', ['user_id' => $userId, 'error' => $e->getMessage()]);
        }
    }
}
