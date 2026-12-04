@extends('layouts.guest')
@section('title', 'Xác thực 2 lớp (2FA)')

@section('content')
    <div class="text-center mb-4">
        <div class="d-inline-flex align-items-center justify-content-center bg-warning bg-opacity-10 text-warning rounded-circle mb-3" style="width:56px;height:56px;">
            <i class="bi bi-shield-lock-fill fs-3"></i>
        </div>
        <h1 class="h5 fw-bold mb-1">XÁC THỰC 2 LỚP (2FA)</h1>
        <p class="text-muted small mb-0">Nhập mã 6 số từ Google/Microsoft Authenticator hoặc mã khôi phục</p>
    </div>

    @if($errors->any())
        <div class="alert alert-danger small">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('two-factor.verify') }}">
        @csrf
        <div class="mb-3">
            <label for="code" class="form-label fw-semibold">Mã xác thực</label>
            <input type="text" id="code" name="code" class="form-control text-center fs-5 fw-bold" required autofocus placeholder="123456" autocomplete="one-time-code">
        </div>
        <button type="submit" class="btn btn-primary w-100 btn-touch fw-semibold">Xác nhận</button>
    </form>

    <form method="POST" action="{{ route('logout') }}" class="mt-3 text-center">
        @csrf
        <button type="submit" class="btn btn-link btn-sm text-muted">Đăng xuất và đổi tài khoản</button>
    </form>
@endsection
