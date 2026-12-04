<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTwoFactorAuthenticated
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (!$user) {
            return $next($request);
        }

        // 1. Neu user da bat 2FA nhung phien chua xac thuc OTP -> bat nhap ma 2FA
        if (
            $user->hasTwoFactorEnabled()
            && !$request->session()->get('two_factor_passed', false)
            && !$request->routeIs('two-factor.challenge', 'two-factor.verify', 'logout')
        ) {
            return redirect()->route('two-factor.challenge');
        }

        // 2. Neu Admin/HR bat buoc 2FA nhung chua thiet lap -> chuyen den trang cai dat 2FA
        if (
            $user->requiresTwoFactorSetup()
            && !$user->must_change_password
            && !$request->routeIs(
                'profile.two-factor',
                'profile.two-factor.enable',
                'profile.two-factor.confirm',
                'profile.password',
                'profile.password.update',
                'logout'
            )
        ) {
            return redirect()->route('profile.two-factor')
                ->with('warning', 'Tài khoản Admin/HR bắt buộc bật xác thực 2 lớp (2FA) trước khi sử dụng hệ thống.');
        }

        return $next($request);
    }
}
