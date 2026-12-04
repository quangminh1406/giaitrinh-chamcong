<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordChanged
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (
            $user
            && $user->must_change_password
            && !$request->routeIs('profile.password', 'profile.password.update', 'logout', 'two-factor.challenge', 'two-factor.verify')
        ) {
            return redirect()->route('profile.password')
                ->with('warning', 'Bạn cần đổi mật khẩu trong lần đăng nhập đầu tiên trước khi tiếp tục.');
        }

        return $next($request);
    }
}
