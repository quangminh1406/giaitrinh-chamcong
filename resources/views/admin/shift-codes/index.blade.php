@extends('layouts.app')
@section('title', 'Danh mục loại ca')
@section('page_title', 'Danh mục loại ca (Danh mục mở)')

@section('content')
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body">
            <form method="POST" action="{{ route('admin.shift-codes.store') }}" class="row g-2 align-items-end">
                @csrf
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Mã ca (*)</label>
                    <input type="text" name="code" class="form-control" required placeholder="VD: S9">
                </div>
                <div class="col-md-5">
                    <label class="form-label small fw-semibold">Mô tả (tùy chọn)</label>
                    <input type="text" name="label" class="form-control" placeholder="Không bắt buộc">
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Thứ tự</label>
                    <input type="number" name="sort_order" value="100" class="form-control">
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-primary w-100 btn-touch">Thêm mã ca</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Mã ca</th>
                        <th>Nguồn tạo</th>
                        <th>Mô tả / Thứ tự / Hiển thị</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($shiftCodes as $sc)
                        <tr>
                            <td class="fw-bold"><code>{{ $sc->code }}</code></td>
                            <td>
                                @if($sc->auto_created)
                                    <span class="badge bg-info text-dark">Tự nạp từ Excel</span>
                                @else
                                    <span class="badge bg-light text-dark border">Thủ công</span>
                                @endif
                            </td>
                            <td>
                                <form method="POST" action="{{ route('admin.shift-codes.update', $sc) }}" class="d-flex flex-wrap gap-2 align-items-center">
                                    @csrf @method('PUT')
                                    <input type="hidden" name="code" value="{{ $sc->code }}">
                                    <input type="text" name="label" value="{{ $sc->label }}" class="form-control form-control-sm" style="max-width:240px;" placeholder="Thêm mô tả...">
                                    <input type="number" name="sort_order" value="{{ $sc->sort_order }}" class="form-control form-control-sm" style="max-width:90px;">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="sc_{{ $sc->id }}" @checked($sc->is_active)>
                                        <label class="form-check-label small" for="sc_{{ $sc->id }}">Hiển thị</label>
                                    </div>
                                    <button type="submit" class="btn btn-outline-primary btn-sm">Lưu</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
