@extends('layouts.guest')
@section('title', 'Đăng nhập')

@section('content')
    <div class="text-center mb-4">
        <div class="d-inline-flex align-items-center justify-content-center bg-primary bg-opacity-10 text-primary rounded-circle mb-3" style="width:56px;height:56px;">
            <i class="bi bi-calendar2-check-fill fs-3"></i>
        </div>
        <h1 class="h5 fw-bold mb-1">QUẢN LÝ & GIẢI TRÌNH CA LÀM VIỆC</h1>
        <p class="text-muted small mb-0">Đăng nhập bằng tài khoản nội bộ được cấp</p>
    </div>

    @if(session('success'))
        <div class="alert alert-success small">{{ session('success') }}</div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger small mb-3">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('login.post') }}">
        @csrf
        <div class="mb-3">
            <label for="login" class="form-label fw-semibold">Email hoặc tên đăng nhập</label>
            <input type="text" id="login" name="login" value="{{ old('login') }}" class="form-control" required autofocus placeholder="VD: admin hoặc hr@company.local">
        </div>

        <div class="mb-3">
            <label for="password" class="form-label fw-semibold">Mật khẩu</label>
            <input type="password" id="password" name="password" class="form-control" required placeholder="Nhập mật khẩu">
        </div>

        <div class="form-check mb-4">
            <input class="form-check-input" type="checkbox" id="remember" name="remember" value="1">
            <label class="form-check-label small" for="remember">Ghi nhớ đăng nhập trên thiết bị này</label>
        </div>

        <button type="submit" class="btn btn-primary w-100 btn-touch fw-semibold">
            <i class="bi bi-box-arrow-in-right me-1"></i> Đăng nhập
        </button>
    </form>

    @if(app()->environment('local'))
        <div class="mt-4 p-3 bg-light rounded border small">
            <div class="fw-bold mb-1 text-secondary"><i class="bi bi-info-circle me-1"></i>Tài khoản thử nghiệm (chỉ hiện ở local):</div>
            <div>• Admin: <code>admin</code> / <code>Admin@123456</code></div>
            <div>• HR: <code>hr</code> / <code>Hr@123456</code></div>
            <div>• Nhà hàng (2 điểm): <code>nhahang1</code> / <code>Nhahang@123</code></div>
            <div>• Nhà hàng (1 điểm): <code>nhahang2</code> / <code>Nhahang@123</code></div>
        </div>
    @endif
@endsection
