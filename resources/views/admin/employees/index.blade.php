@extends('layouts.app')
@section('title', 'Danh mục nhân viên')
@section('page_title', 'Danh mục nhân viên')

@section('content')
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body">
            <form method="POST" action="{{ route('admin.employees.store') }}" class="row g-2 align-items-end">
                @csrf
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Mã chấm công (*)</label>
                    <input type="text" name="att_code" class="form-control" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Mã NV</label>
                    <input type="text" name="emp_code" class="form-control">
                </div>
                <div class="col-md-5">
                    <label class="form-label small fw-semibold">Họ và tên (*)</label>
                    <input type="text" name="full_name" class="form-control" required>
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-primary w-100 btn-touch">Thêm nhân viên</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3">
            <form method="GET" class="row g-2">
                <div class="col-md-5"><input type="text" name="q" value="{{ $q }}" class="form-control form-control-sm" placeholder="Tìm mã chấm công, mã NV, họ tên..."></div>
                <div class="col-md-2"><button type="submit" class="btn btn-outline-primary btn-sm w-100">Tìm</button></div>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Mã chấm công</th>
                        <th>Mã NV</th>
                        <th>Họ tên</th>
                        <th>Cập nhật nhanh</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($employees as $e)
                        <tr>
                            <td><code>{{ $e->att_code }}</code></td>
                            <td>{{ $e->emp_code ?? '—' }}</td>
                            <td class="fw-semibold">{{ $e->full_name }}</td>
                            <td>
                                <form method="POST" action="{{ route('admin.employees.update', $e) }}" class="d-flex gap-1 align-items-center">
                                    @csrf @method('PUT')
                                    <input type="hidden" name="att_code" value="{{ $e->att_code }}">
                                    <input type="text" name="emp_code" value="{{ $e->emp_code }}" class="form-control form-control-sm" style="max-width:110px;" placeholder="Mã NV">
                                    <input type="text" name="full_name" value="{{ $e->full_name }}" class="form-control form-control-sm" style="max-width:210px;">
                                    <input type="checkbox" name="is_active" value="1" class="form-check-input" @checked($e->is_active)>
                                    <button type="submit" class="btn btn-outline-primary btn-sm">Lưu</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted py-4">Chưa có nhân viên nào (sẽ tự động tạo khi upload Excel).</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($employees->hasPages())
            <div class="card-footer bg-white">{{ $employees->links() }}</div>
        @endif
    </div>
@endsection
