<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Modules\Audit\Services\AuditLogger;
use App\Modules\Auth\Services\TotpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class TwoFactorController extends Controller
{
    public function __construct(private readonly TotpService $totp)
    {
    }

    public function showChallenge(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        if (!$user || !$user->hasTwoFactorEnabled() || $request->session()->get('two_factor_passed')) {
            return redirect()->route('dashboard');
        }

        return view('auth.two-factor-challenge');
    }

    public function verifyChallenge(Request $request): RedirectResponse
    {
        $request->validate([
            'code' => ['required', 'string', 'max:30'],
        ], [
            'code.required' => 'Vui lòng nhập mã xác thực 6 số hoặc mã khôi phục.',
        ]);

        $user = $request->user();
        $input = strtoupper(trim((string) $request->input('code')));
        $secret = Crypt::decryptString($user->two_factor_secret);

        if ($this->totp->verifyCode($secret, $input)) {
            $request->session()->put('two_factor_passed', true);
            AuditLogger::log('auth.2fa_verified', 'User', $user->id, null, ['method' => 'totp']);

            return redirect()->intended(route('dashboard'));
        }

        // Kiem tra ma khoi phuc 1 lan (recovery codes)
        $codes = json_decode(Crypt::decryptString((string) $user->two_factor_recovery_codes), true) ?? [];
        $idx = array_search($input, $codes, true);
        if ($idx !== false) {
            unset($codes[$idx]);
            $user->forceFill([
                'two_factor_recovery_codes' => Crypt::encryptString(json_encode(array_values($codes))),
            ])->save();

            $request->session()->put('two_factor_passed', true);
            AuditLogger::log('auth.2fa_verified', 'User', $user->id, null, ['method' => 'recovery_code']);

            return redirect()->intended(route('dashboard'))
                ->with('warning', 'Bạn đã đăng nhập bằng mã khôi phục 1 lần. Còn lại ' . count($codes) . ' mã.');
        }

        return back()->withErrors(['code' => 'Mã xác thực 2FA không hợp lệ hoặc đã hết hạn.']);
    }

    public function showSetup(Request $request): View
    {
        $user = $request->user();
        $pendingSecret = $request->session()->get('two_factor_pending_secret');
        $qrSvg = null;

        if (!$user->hasTwoFactorEnabled()) {
            if (!$pendingSecret) {
                $pendingSecret = $this->totp->generateSecret();
                $request->session()->put('two_factor_pending_secret', $pendingSecret);
            }
            $uri = $this->totp->getProvisioningUri(config('app.name', 'GiaiTrinhCa'), $user->email, $pendingSecret);
            $qrSvg = $this->totp->renderQrSvg($uri, 210);
        }

        $recoveryCodes = null;
        if ($user->hasTwoFactorEnabled() && $request->session()->has('new_recovery_codes')) {
            $recoveryCodes = $request->session()->get('new_recovery_codes');
        }

        return view('profile.two-factor', [
            'user' => $user,
            'pendingSecret' => $pendingSecret,
            'qrSvg' => $qrSvg,
            'recoveryCodes' => $recoveryCodes,
            'isMandatory' => $user->isHrOrAdmin() && (bool) config('shift.require_2fa_for_admin_hr', true),
        ]);
    }

    public function confirmSetup(Request $request): RedirectResponse
    {
        $request->validate([
            'code' => ['required', 'string', 'size:6'],
        ], [
            'code.required' => 'Vui lòng nhập mã 6 số từ ứng dụng Authenticator.',
            'code.size' => 'Mã xác thực phải gồm đúng 6 chữ số.',
        ]);

        $user = $request->user();
        $secret = (string) $request->session()->get('two_factor_pending_secret', '');

        if ($secret === '' || !$this->totp->verifyCode($secret, (string) $request->input('code'))) {
            return back()->withErrors(['code' => 'Mã 6 số không đúng. Hãy kiểm tra đồng hồ trên điện thoại và thử lại.']);
        }

        $recoveryCodes = $this->totp->generateRecoveryCodes(8);

        $user->forceFill([
            'two_factor_secret' => Crypt::encryptString($secret),
            'two_factor_recovery_codes' => Crypt::encryptString(json_encode($recoveryCodes)),
            'two_factor_confirmed_at' => now(),
        ])->save();

        $request->session()->forget('two_factor_pending_secret');
        $request->session()->put('two_factor_passed', true);
        $request->session()->flash('new_recovery_codes', $recoveryCodes);

        AuditLogger::log('auth.2fa_enabled', 'User', $user->id);

        return redirect()->route('profile.two-factor')
            ->with('success', 'Đã bật xác thực 2 lớp (2FA) thành công! Hãy lưu lại các mã khôi phục bên dưới.');
    }

    public function disable(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user->isHrOrAdmin() && (bool) config('shift.require_2fa_for_admin_hr', true)) {
            return back()->withErrors(['password' => 'Tài khoản Admin/HR bắt buộc duy trì 2FA theo chính sách bảo mật.']);
        }

        $request->validate([
            'password' => ['required', 'string'],
        ]);

        if (!Hash::check((string) $request->input('password'), $user->password)) {
            return back()->withErrors(['password' => 'Mật khẩu hiện tại không chính xác.']);
        }

        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        AuditLogger::log('auth.2fa_disabled', 'User', $user->id);

        return redirect()->route('profile.two-factor')->with('success', 'Đã tắt xác thực 2 lớp.');
    }
}
