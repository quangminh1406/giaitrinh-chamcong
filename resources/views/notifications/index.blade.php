@extends('layouts.app')
@section('title', 'Thông báo')
@section('page_title', 'Thông báo của bạn')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div class="small text-muted">
            Bạn có <strong>{{ $unreadCount }}</strong> thông báo chưa đọc.
            <a href="{{ route('profile.notifications') }}" class="ms-2">Cài đặt kênh thông báo →</a>
        </div>
        @if($unreadCount > 0)
            <form method="POST" action="{{ route('notifications.read-all') }}">
                @csrf
                <button type="submit" class="btn btn-outline-primary btn-sm">
                    <i class="bi bi-check2-all me-1"></i>Đánh dấu tất cả đã đọc
                </button>
            </form>
        @endif
    </div>

    <div class="card border-0 shadow-sm">
        <div class="list-group list-group-flush">
            @forelse($notifications as $n)
                @php($data = $n->data ?? [])
                <div class="list-group-item py-3 {{ $n->read_at === null ? 'bg-primary bg-opacity-10' : '' }}">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                        <div class="flex-grow-1">
                            <div class="fw-bold">
                                @if($n->read_at === null)
                                    <span class="badge bg-primary me-1">Mới</span>
                                @endif
                                {{ $data['title'] ?? 'Thông báo hệ thống' }}
                            </div>
                            <div class="small text-dark mt-1">{{ $data['body'] ?? '' }}</div>
                            <div class="small text-muted mt-1">{{ $n->created_at->format('d/m/Y H:i') }}</div>
                        </div>
                        <div class="d-flex gap-1">
                            @if(!empty($data['url']))
                                <form method="POST" action="{{ route('notifications.read', $n->id) }}">
                                    @csrf
                                    <input type="hidden" name="redirect" value="1">
                                    <button type="submit" class="btn btn-primary btn-sm">Mở xem</button>
                                </form>
                            @elseif($n->read_at === null)
                                <form method="POST" action="{{ route('notifications.read', $n->id) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-outline-secondary btn-sm">Đã đọc</button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <div class="list-group-item text-center text-muted py-5">
                    <i class="bi bi-bell-slash fs-2 d-block mb-2"></i>
                    Chưa có thông báo nào.
                </div>
            @endforelse
        </div>
        @if($notifications->hasPages())
            <div class="card-footer bg-white">{{ $notifications->links() }}</div>
        @endif
    </div>
@endsection
