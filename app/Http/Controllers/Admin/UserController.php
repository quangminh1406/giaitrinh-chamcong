<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use App\Models\User;
use App\Modules\Audit\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $role = trim((string) $request->query('role', ''));

        $users = User::query()
            ->with('restaurants')
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('name', 'like', "%{$q}%")
                        ->orWhere('email', 'like', "%{$q}%")
                        ->orWhere('username', 'like', "%{$q}%");
                });
            })
            ->when($role !== '', fn ($query) => $query->where('role', $role))
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'restaurants' => Restaurant::query()->where('is_active', true)->orderBy('code')->get(),
            'q' => $q,
            'role' => $role,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'username' => ['nullable', 'string', 'max:60', 'unique:users,username'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', Rule::in([User::ROLE_ADMIN, User::ROLE_HR, User::ROLE_RESTAURANT])],
            'restaurant_ids' => ['array'],
            'restaurant_ids.*' => ['integer', 'exists:restaurants,id'],
            'must_change_password' => ['nullable', 'boolean'],
        ]);

        $user = User::query()->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'username' => $data['username'] ?: null,
            'password' => Hash::make($data['password']),
            'role' => $data['role'],
            'is_active' => true,
            'must_change_password' => $request->boolean('must_change_password', true),
        ]);

        if ($user->isRestaurant()) {
            $syncData = collect($data['restaurant_ids'] ?? [])
                ->mapWithKeys(fn ($id) => [(int) $id => ['created_at' => now()]])
                ->all();
            $user->restaurants()->sync($syncData);
        }

        AuditLogger::log('user.create', 'User', $user->id, null, [
            'email' => $user->email,
            'role' => $user->role,
            'restaurant_ids' => $data['restaurant_ids'] ?? [],
        ]);

        return redirect()->route('admin.users.index')->with('success', "Đã tạo tài khoản {$user->name}.");
    }

    public function edit(User $user): View
    {
        return view('admin.users.edit', [
            'user' => $user->load('restaurants'),
            'restaurants' => Restaurant::query()->orderBy('code')->get(),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($user->id)],
            'username' => ['nullable', 'string', 'max:60', Rule::unique('users', 'username')->ignore($user->id)],
            'role' => ['required', Rule::in([User::ROLE_ADMIN, User::ROLE_HR, User::ROLE_RESTAURANT])],
            'is_active' => ['nullable', 'boolean'],
            'new_password' => ['nullable', 'string', 'min:8'],
            'restaurant_ids' => ['array'],
            'restaurant_ids.*' => ['integer', 'exists:restaurants,id'],
        ]);

        if ($user->id === $request->user()->id && !$request->boolean('is_active')) {
            return back()->withErrors(['is_active' => 'Không thể tự khóa tài khoản của chính bạn.']);
        }

        $old = [
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'is_active' => $user->is_active,
            'restaurant_ids' => $user->restaurants()->pluck('restaurants.id')->all(),
        ];

        $update = [
            'name' => $data['name'],
            'email' => $data['email'],
            'username' => $data['username'] ?: null,
            'role' => $data['role'],
            'is_active' => $request->boolean('is_active'),
        ];

        if (!empty($data['new_password'])) {
            $update['password'] = Hash::make($data['new_password']);
            $update['must_change_password'] = true;
        }

        $user->update($update);

        if ($user->isRestaurant()) {
            $syncData = collect($data['restaurant_ids'] ?? [])
                ->mapWithKeys(fn ($id) => [(int) $id => ['created_at' => now()]])
                ->all();
            $user->restaurants()->sync($syncData);
        } else {
            $user->restaurants()->detach();
        }

        AuditLogger::log('user.update', 'User', $user->id, $old, [
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'is_active' => $user->is_active,
            'password_reset' => !empty($data['new_password']),
            'restaurant_ids' => $user->isRestaurant() ? ($data['restaurant_ids'] ?? []) : [],
        ]);

        return redirect()->route('admin.users.index')->with('success', "Đã cập nhật tài khoản {$user->name}.");
    }

    public function resetTwoFactor(User $user): RedirectResponse
    {
        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        AuditLogger::log('user.reset_2fa', 'User', $user->id);

        return back()->with('success', "Đã đặt lại 2FA cho tài khoản {$user->name}.");
    }
}
