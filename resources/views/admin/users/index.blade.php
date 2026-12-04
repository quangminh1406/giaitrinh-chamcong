@extends('layouts.app')
@section('title', 'Quản lý tài khoản & Phân quyền')
@section('page_title', 'Tài khoản & Phân quyền nhà hàng')

@section('content')
    <div class="row g-3">
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-bold py-3"><i class="bi bi-person-plus me-2 text-primary"></i>Tạo tài khoản mới</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.users.store') }}">
                        @csrf
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Họ tên (*)</label>
                            <input type="text" name="name" value="{{ old('name') }}" class="form-control" required>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Email (*)</label>
                            <input type="email" name="email" value="{{ old('email') }}" class="form-control" required>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Tên đăng nhập (tùy chọn)</label>
                            <input type="text" name="username" value="{{ old('username') }}" class="form-control">
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Mật khẩu khởi tạo (*)</label>
                            <input type="password" name="password" class="form-control" required minlength="8">
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Vai trò (*)</label>
                            <select name="role" class="form-select" required>
                                <option value="restaurant">Nhà hàng</option>
                                <option value="hr">Nhân sự (HR)</option>
                                <option value="admin">Quản trị (Admin)</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Gán nhà hàng (dành cho vai trò Nhà hàng — chọn 1 hoặc nhiều)</label>
                            <div class="border rounded p-2" style="max-height: 170px; overflow-y: auto;">
                                @foreach($restaurants as $r)
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="restaurant_ids[]" value="{{ $r->id }}" id="new_r_{{ $r->id }}">
                                        <label class="form-check-label small" for="new_r_{{ $r->id }}">{{ $r->code }} — {{ $r->name }}</label>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" name="must_change_password" value="1" id="must_change" checked>
                            <label class="form-check-label small" for="must_change">Bắt buộc đổi mật khẩu lần đầu đăng nhập</label>
                        </div>
                        <button type="submit" class="btn btn-primary w-100 btn-touch">Tạo tài khoản</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3">
                    <form method="GET" class="row g-2">
                        <div class="col-md-6">
                            <input type="text" name="q" value="{{ $q }}" class="form-control form-control-sm" placeholder="Tìm họ tên, email, username...">
                        </div>
                        <div class="col-md-4">
                            <select name="role" class="form-select form-select-sm">
                                <option value="">Tất cả vai trò</option>
                                <option value="admin" @selected($role === 'admin')>Admin</option>
                                <option value="hr" @selected($role === 'hr')>HR</option>
                                <option value="restaurant" @selected($role === 'restaurant')>Nhà hàng</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-outline-primary btn-sm w-100">Lọc</button>
                        </div>
                    </form>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Tài khoản</th>
                                <th>Vai trò</th>
                                <th>Phạm vi nhà hàng</th>
                                <th>Trạng thái</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($users as $u)
                                <tr>
                                    <td>
                                        <div class="fw-semibold">{{ $u->name }}</div>
                                        <small class="text-muted">{{ $u->email }} {{ $u->username ? "({$u->username})" : '' }}</small>
                                    </td>
                                    <td>
                                        <span class="badge {{ $u->isAdmin() ? 'bg-dark' : ($u->isHr() ? 'bg-primary' : 'bg-info text-dark') }}">{{ $u->roleLabel() }}</span>
                                        @if($u->hasTwoFactorEnabled())
                                            <span class="badge bg-success ms-1" title="Đã bật 2FA">2FA</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($u->isHrOrAdmin())
                                            <span class="small text-muted">Toàn hệ thống</span>
                                        @else
                                            @forelse($u->restaurants as $r)
                                                <span class="badge bg-light text-dark border mb-1">{{ $r->code }}</span>
                                            @empty
                                                <span class="small text-danger">Chưa gán</span>
                                            @endforelse
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge {{ $u->is_active ? 'bg-success' : 'bg-danger' }}">{{ $u->is_active ? 'Hoạt động' : 'Đã khóa' }}</span>
                                    </td>
                                    <td class="text-end">
                                        <a href="{{ route('admin.users.edit', $u) }}" class="btn btn-outline-secondary btn-sm">Sửa</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if($users->hasPages())
                    <div class="card-footer bg-white">{{ $users->links() }}</div>
                @endif
            </div>
        </div>
    </div>
@endsection
