@extends('layouts.app')
@section('title', 'Chỉnh sửa tài khoản')
@section('page_title', 'Chỉnh sửa tài khoản: ' . $user->name)

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <form method="POST" action="{{ route('admin.users.update', $user) }}">
                        @csrf
                        @method('PUT')

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Họ tên (*)</label>
                                <input type="text" name="name" value="{{ old('name', $user->name) }}" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Vai trò (*)</label>
                                <select name="role" class="form-select" required>
                                    <option value="restaurant" @selected($user->role === 'restaurant')>Nhà hàng</option>
                                    <option value="hr" @selected($user->role === 'hr')>Nhân sự (HR)</option>
                                    <option value="admin" @selected($user->role === 'admin')>Quản trị (Admin)</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Email (*)</label>
                                <input type="email" name="email" value="{{ old('email', $user->email) }}" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Tên đăng nhập</label>
                                <input type="text" name="username" value="{{ old('username', $user->username) }}" class="form-control">
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-semibold">Đặt lại mật khẩu (để trống nếu không đổi)</label>
                                <input type="password" name="new_password" class="form-control" minlength="8" placeholder="Nhập mật khẩu mới tối thiểu 8 ký tự...">
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-semibold">Gán phạm vi nhà hàng (chỉ áp dụng cho vai trò Nhà hàng)</label>
                                @php($assignedIds = $user->restaurants->pluck('id')->all())
                                <div class="border rounded p-2 row g-1 mx-0" style="max-height: 220px; overflow-y: auto;">
                                    @foreach($restaurants as $r)
                                        <div class="col-sm-6">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="restaurant_ids[]" value="{{ $r->id }}" id="er_{{ $r->id }}" @checked(in_array($r->id, $assignedIds))>
                                                <label class="form-check-label small" for="er_{{ $r->id }}">{{ $r->code }} — {{ $r->name }}</label>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active" @checked($user->is_active)>
                                    <label class="form-check-label fw-semibold" for="is_active">Tài khoản đang hoạt động (tắt để khóa tài khoản)</label>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center mt-4 pt-3 border-top">
                            <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">Quay lại</a>
                            <button type="submit" class="btn btn-primary btn-touch">Lưu thay đổi</button>
                        </div>
                    </form>

                    @if($user->hasTwoFactorEnabled())
                        <hr>
                        <form method="POST" action="{{ route('admin.users.reset-2fa', $user) }}" onsubmit="return confirm('Xác nhận đặt lại 2FA cho tài khoản này?')">
                            @csrf
                            <button type="submit" class="btn btn-outline-warning btn-sm">Đặt lại 2FA (nếu nhân viên mất điện thoại)</button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
