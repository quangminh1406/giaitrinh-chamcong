<?php

namespace App\Http\Controllers;

use App\Modules\Audit\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        return view('profile.index', [
            'user' => $request->user()->load('restaurants'),
        ]);
    }

    public function showPasswordForm(Request $request): View
    {
        return view('profile.password', [
            'user' => $request->user(),
        ]);
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ], [
            'current_password.required' => 'Vui lòng nhập mật khẩu hiện tại.',
            'password.required' => 'Vui lòng nhập mật khẩu mới.',
            'password.confirmed' => 'Xác nhận mật khẩu mới không khớp.',
            'password.min' => 'Mật khẩu mới phải có ít nhất 8 ký tự gồm cả chữ và số.',
        ]);

        $user = $request->user();
        if (!Hash::check((string) $request->input('current_password'), $user->password)) {
            return back()->withErrors(['current_password' => 'Mật khẩu hiện tại không đúng.']);
        }

        $user->forceFill([
            'password' => Hash::make((string) $request->input('password')),
            'must_change_password' => false,
        ])->save();

        AuditLogger::log('profile.password_changed', 'User', $user->id);

        return redirect()->route('dashboard')->with('success', 'Đã cập nhật mật khẩu thành công.');
    }

    public function notificationSettings(Request $request): View
    {
        return view('profile.notifications', [
            'user' => $request->user(),
        ]);
    }

    public function updateNotificationSettings(Request $request): RedirectResponse
    {
        $user = $request->user();
        $old = [
            'notify_email' => $user->notify_email,
            'notify_inapp' => $user->notify_inapp,
            'notify_email_digest' => $user->notify_email_digest,
        ];

        $user->forceFill([
            'notify_email' => $request->boolean('notify_email'),
            'notify_inapp' => $request->boolean('notify_inapp'),
            'notify_email_digest' => $request->boolean('notify_email_digest'),
        ])->save();

        AuditLogger::log('profile.notification_settings_updated', 'User', $user->id, $old, [
            'notify_email' => $user->notify_email,
            'notify_inapp' => $user->notify_inapp,
            'notify_email_digest' => $user->notify_email_digest,
        ]);

        return back()->with('success', 'Đã lưu cài đặt nhận thông báo.');
    }
}
