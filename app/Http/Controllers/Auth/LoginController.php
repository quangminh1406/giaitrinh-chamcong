<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Audit\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function showLoginForm(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'login' => ['required', 'string', 'max:190'],
            'password' => ['required', 'string', 'max:255'],
        ], [
            'login.required' => 'Vui lòng nhập email hoặc tên đăng nhập.',
            'password.required' => 'Vui lòng nhập mật khẩu.',
        ]);

        $loginInput = trim($credentials['login']);
        $throttleKey = Str::lower($loginInput) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $minutes = (int) ceil($seconds / 60);

            return back()
                ->withInput($request->only('login', 'remember'))
                ->withErrors(['login' => "Bạn đã nhập sai quá 5 lần. Vui lòng thử lại sau khoảng {$minutes} phút."]);
        }

        $user = User::query()
            ->where('email', $loginInput)
            ->orWhere('username', $loginInput)
            ->first();

        if (!$user || !Hash::check($credentials['password'], $user->password)) {
            RateLimiter::hit($throttleKey, 900); // Khoa tam 15 phut sau 5 lan sai

            AuditLogger::log('auth.login_failed', 'User', $user?->id, null, ['login' => $loginInput], $user?->id);

            return back()
                ->withInput($request->only('login', 'remember'))
                ->withErrors(['login' => 'Thông tin đăng nhập không chính xác.']);
        }

        if (!$user->is_active) {
            AuditLogger::log('auth.login_blocked_inactive', 'User', $user->id, null, null, $user->id);

            return back()
                ->withInput($request->only('login'))
                ->withErrors(['login' => 'Tài khoản đã bị khóa. Vui lòng liên hệ quản trị viên.']);
        }

        RateLimiter::clear($throttleKey);

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();
        $request->session()->put('two_factor_passed', !$user->hasTwoFactorEnabled());

        $user->forceFill(['last_login_at' => now()])->save();

        AuditLogger::log('auth.login', 'User', $user->id, null, ['role' => $user->role], $user->id);

        if ($user->hasTwoFactorEnabled()) {
            return redirect()->route('two-factor.challenge');
        }

        if ($user->must_change_password) {
            return redirect()->route('profile.password')
                ->with('warning', 'Vui lòng đổi mật khẩu trong lần đăng nhập đầu tiên.');
        }

        if ($user->requiresTwoFactorSetup()) {
            return redirect()->route('profile.two-factor')
                ->with('warning', 'Tài khoản Admin/HR cần bật xác thực 2 lớp (2FA) trước khi sử dụng.');
        }

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        $userId = Auth::id();
        if ($userId) {
            AuditLogger::log('auth.logout', 'User', $userId, null, null, $userId);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Bạn đã đăng xuất an toàn.');
    }
}
