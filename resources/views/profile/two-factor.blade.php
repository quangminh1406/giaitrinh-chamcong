@extends('layouts.app')
@section('title', 'Xác thực 2 lớp (2FA)')
@section('page_title', 'Xác thực 2 lớp (2FA — TOTP)')

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    @if($user->hasTwoFactorEnabled())
                        <div class="alert alert-success d-flex align-items-center gap-2">
                            <i class="bi bi-shield-check fs-4"></i>
                            <div>
                                <strong>Xác thực 2 lớp đang được bật</strong>
                                <div class="small">Xác nhận lúc: {{ $user->two_factor_confirmed_at->format('d/m/Y H:i') }}</div>
                            </div>
                        </div>

                        @if($recoveryCodes)
                            <div class="alert alert-warning">
                                <div class="fw-bold mb-2">Lưu lại 8 mã khôi phục 1 lần (chỉ hiển thị duy nhất lần này):</div>
                                <div class="row g-2">
                                    @foreach($recoveryCodes as $code)
                                        <div class="col-6 col-sm-3"><code class="d-block p-2 bg-white border rounded text-center">{{ $code }}</code></div>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        @if(!$isMandatory)
                            <hr>
                            <form method="POST" action="{{ route('profile.two-factor.disable') }}" class="mt-3">
                                @csrf
                                @method('DELETE')
                                <label class="form-label fw-semibold">Nhập mật khẩu để tắt 2FA</label>
                                <div class="input-group">
                                    <input type="password" name="password" class="form-control" required placeholder="Mật khẩu hiện tại">
                                    <button type="submit" class="btn btn-outline-danger">Tắt 2FA</button>
                                </div>
                            </form>
                        @else
                            <p class="small text-muted mb-0">Tài khoản Admin/HR bắt buộc duy trì 2FA. Nếu mất thiết bị, vui lòng liên hệ Admin đặt lại 2FA.</p>
                        @endif
                    @else
                        <h2 class="h6 fw-bold mb-3">Thiết lập ứng dụng Authenticator (Google / Microsoft Authenticator)</h2>
                        <div class="row align-items-center g-3 mb-4">
                            <div class="col-md-5 text-center">
                                <div class="p-3 bg-white border rounded d-inline-block">
                                    {!! $qrSvg !!}
                                </div>
                            </div>
                            <div class="col-md-7">
                                <ol class="small ps-3 mb-3">
                                    <li class="mb-2">Mở ứng dụng <strong>Google Authenticator</strong> hoặc <strong>Microsoft Authenticator</strong> trên điện thoại.</li>
                                    <li class="mb-2">Quét mã QR bên cạnh hoặc nhập tay khóa bí mật:
                                        <div class="mt-1"><code class="fs-6 px-2 py-1 bg-light border rounded">{{ $pendingSecret }}</code></div>
                                    </li>
                                    <li>Nhập mã 6 chữ số hiển thị trên ứng dụng vào ô dưới đây để hoàn tất.</li>
                                </ol>

                                <form method="POST" action="{{ route('profile.two-factor.confirm') }}">
                                    @csrf
                                    <div class="input-group">
                                        <input type="text" name="code" class="form-control text-center fw-bold" maxlength="6" required placeholder="Nhập 6 số">
                                        <button type="submit" class="btn btn-primary">Xác nhận bật 2FA</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
