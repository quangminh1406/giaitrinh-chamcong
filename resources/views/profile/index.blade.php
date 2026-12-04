@extends('layouts.app')
@section('title', 'Hồ sơ cá nhân')
@section('page_title', 'Hồ sơ & Bảo mật tài khoản')

@section('content')
    <div class="row g-3">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-bold py-3">Thông tin tài khoản</div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-4 text-muted">Họ tên</dt>
                        <dd class="col-sm-8 fw-semibold">{{ $user->name }}</dd>
                        <dt class="col-sm-4 text-muted">Email</dt>
                        <dd class="col-sm-8">{{ $user->email }}</dd>
                        <dt class="col-sm-4 text-muted">Tên đăng nhập</dt>
                        <dd class="col-sm-8">{{ $user->username ?? '—' }}</dd>
                        <dt class="col-sm-4 text-muted">Vai trò</dt>
                        <dd class="col-sm-8"><span class="badge bg-primary">{{ $user->roleLabel() }}</span></dd>
                        <dt class="col-sm-4 text-muted">Đăng nhập gần nhất</dt>
                        <dd class="col-sm-8">{{ $user->last_login_at?->format('d/m/Y H:i') ?? '—' }}</dd>
                        @if($user->isRestaurant())
                            <dt class="col-sm-4 text-muted">Nhà hàng phụ trách</dt>
                            <dd class="col-sm-8">
                                @forelse($user->restaurants as $r)
                                    <span class="badge bg-light text-dark border me-1 mb-1">{{ $r->code }}</span>
                                @empty
                                    <span class="text-danger">Chưa được gán nhà hàng</span>
                                @endforelse
                            </dd>
                        @endif
                    </dl>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-bold py-3">Bảo mật & Cài đặt</div>
                <div class="list-group list-group-flush">
                    <a href="{{ route('profile.password') }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-3">
                        <div>
                            <div class="fw-semibold"><i class="bi bi-key me-2 text-primary"></i>Đổi mật khẩu</div>
                            <small class="text-muted">Cập nhật mật khẩu đăng nhập định kỳ</small>
                        </div>
                        <i class="bi bi-chevron-right text-muted"></i>
                    </a>
                    <a href="{{ route('profile.two-factor') }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-3">
                        <div>
                            <div class="fw-semibold"><i class="bi bi-shield-lock me-2 text-success"></i>Xác thực 2 lớp (2FA TOTP)</div>
                            <small class="text-muted">
                                Trạng thái:
                                @if($user->hasTwoFactorEnabled())
                                    <span class="text-success fw-semibold">Đang bật</span>
                                @else
                                    <span class="text-secondary">Chưa bật</span>
                                @endif
                            </small>
                        </div>
                        <i class="bi bi-chevron-right text-muted"></i>
                    </a>
                    <a href="{{ route('profile.notifications') }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-3">
                        <div>
                            <div class="fw-semibold"><i class="bi bi-bell me-2 text-warning"></i>Cài đặt nhận thông báo</div>
                            <small class="text-muted">Tự chọn nhận Email / Thông báo trong app / Không nhận</small>
                        </div>
                        <i class="bi bi-chevron-right text-muted"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
@endsection
