<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use App\Modules\Audit\Services\AuditLogger;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tu dong dang xuat khi nguoi dung khong hoat dong qua nguong cau hinh (PLAN.md §7.3).
 */
class EnforceSessionIdleTimeout
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user === null) {
            return $next($request);
        }

        $idleMinutes = (int) Setting::getValue('session_idle_minutes', config('shift.session_idle_minutes', 60));
        if ($idleMinutes <= 0) {
            return $next($request);
        }

        $now = now()->timestamp;
        $lastActivity = $request->session()->get('last_activity_at');

        if (is_numeric($lastActivity) && ($now - (int) $lastActivity) > ($idleMinutes * 60)) {
            $userId = $user->id;
            AuditLogger::log('auth.idle_logout', 'User', $userId, null, [
                'idle_minutes' => $idleMinutes,
            ], $userId);

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Phiên làm việc đã hết hạn do không hoạt động. Vui lòng đăng nhập lại.',
                ], 401);
            }

            return redirect()
                ->route('login')
                ->with('warning', 'Phiên làm việc đã hết hạn do không hoạt động. Vui lòng đăng nhập lại.');
        }

        $request->session()->put('last_activity_at', $now);

        return $next($request);
    }
}
