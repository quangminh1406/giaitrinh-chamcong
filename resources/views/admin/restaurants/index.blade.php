@extends('layouts.app')
@section('title', 'Danh mục nhà hàng')
@section('page_title', 'Danh mục nhà hàng')

@section('content')
    @if($canManage)
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body">
                <form method="POST" action="{{ route('admin.restaurants.store') }}" class="row g-2 align-items-end">
                    @csrf
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Mã nhà hàng (*)</label>
                        <input type="text" name="code" class="form-control" required placeholder="VD: WL05-HN.05">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Tên nhà hàng (*)</label>
                        <input type="text" name="name" class="form-control" required placeholder="Tên hiển thị">
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-primary w-100 btn-touch">Thêm nhà hàng</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3">
            <form method="GET" class="row g-2">
                <div class="col-md-5"><input type="text" name="q" value="{{ $q }}" class="form-control form-control-sm" placeholder="Tìm mã hoặc tên nhà hàng..."></div>
                <div class="col-md-2"><button type="submit" class="btn btn-outline-primary btn-sm w-100">Tìm</button></div>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Mã nhà hàng</th>
                        <th>Tên hiển thị</th>
                        <th>Số tài khoản phụ trách</th>
                        <th>Trạng thái</th>
                        @if($canManage)<th>Cập nhật</th>@endif
                    </tr>
                </thead>
                <tbody>
                    @foreach($restaurants as $r)
                        <tr>
                            <td class="fw-bold"><code>{{ $r->code }}</code></td>
                            <td>{{ $r->name }}</td>
                            <td>{{ $r->users_count }}</td>
                            <td><span class="badge {{ $r->is_active ? 'bg-success' : 'bg-secondary' }}">{{ $r->is_active ? 'Hoạt động' : 'Ngừng' }}</span></td>
                            @if($canManage)
                                <td>
                                    <form method="POST" action="{{ route('admin.restaurants.update', $r) }}" class="d-flex gap-1 align-items-center">
                                        @csrf @method('PUT')
                                        <input type="hidden" name="code" value="{{ $r->code }}">
                                        <input type="text" name="name" value="{{ $r->name }}" class="form-control form-control-sm" style="max-width:220px;">
                                        <input type="checkbox" name="is_active" value="1" class="form-check-input" @checked($r->is_active) title="Hoạt động">
                                        <button type="submit" class="btn btn-outline-primary btn-sm">Lưu</button>
                                    </form>
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if($restaurants->hasPages())
            <div class="card-footer bg-white">{{ $restaurants->links() }}</div>
        @endif
    </div>
@endsection
