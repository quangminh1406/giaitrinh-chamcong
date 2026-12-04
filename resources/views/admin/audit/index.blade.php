@extends('layouts.app')
@section('title', 'Nhật ký hệ thống')
@section('page_title', 'Nhật ký thao tác bất biến (Audit Log)')

@section('content')
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3">
            <form method="GET" class="row g-2">
                <div class="col-md-5">
                    <input type="text" name="action" value="{{ $action }}" class="form-control form-control-sm" placeholder="Lọc mã hành động (vd: auth.login, period.import)...">
                </div>
                <div class="col-md-4">
                    <select name="entity_type" class="form-select form-select-sm">
                        <option value="">Tất cả đối tượng</option>
                        @foreach($entityTypes as $et)
                            <option value="{{ $et }}" @selected($entityType === $et)>{{ $et }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-outline-primary btn-sm w-100">Lọc nhật ký</button>
                </div>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Thời gian</th>
                        <th>Người thực hiện</th>
                        <th>Hành động</th>
                        <th>Đối tượng</th>
                        <th>Chi tiết thay đổi</th>
                        <th>IP</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                        <tr>
                            <td class="text-nowrap small">{{ $log->created_at->format('d/m/Y H:i:s') }}</td>
                            <td class="small">{{ $log->user?->name ?? 'Hệ thống' }}</td>
                            <td><code>{{ $log->action }}</code></td>
                            <td class="small">{{ $log->entity_type }} #{{ $log->entity_id }}</td>
                            <td class="small">
                                @if($log->old_values)
                                    <div class="text-muted">Cũ: <code>{{ json_encode($log->old_values, JSON_UNESCAPED_UNICODE) }}</code></div>
                                @endif
                                @if($log->new_values)
                                    <div>Mới: <code>{{ json_encode($log->new_values, JSON_UNESCAPED_UNICODE) }}</code></div>
                                @endif
                            </td>
                            <td class="small text-muted">{{ $log->ip }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">Chưa có bản ghi nhật ký nào.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($logs->hasPages())
            <div class="card-footer bg-white">{{ $logs->links() }}</div>
        @endif
    </div>
@endsection
