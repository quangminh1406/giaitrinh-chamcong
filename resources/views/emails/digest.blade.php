<!DOCTYPE html>
<html lang="vi">
<head><meta charset="UTF-8"></head>
<body style="font-family: Arial, sans-serif; color: #1e293b; line-height: 1.5;">
    <h2 style="color: #0f172a;">Xin chào {{ $user->name }},</h2>
    <p>Dưới đây là tổng hợp <strong>{{ $items->count() }}</strong> thông báo mới từ Hệ thống Quản lý &amp; Giải trình Ca làm việc:</p>
    <ul>
        @foreach($items as $item)
            <li style="margin-bottom: 10px;">
                <strong>{{ $item->title }}</strong> ({{ $item->created_at->format('d/m/Y H:i') }})<br>
                <span>{{ $item->body }}</span>
                @if($item->url)
                    <br><a href="{{ $item->url }}">Xem chi tiết</a>
                @endif
            </li>
        @endforeach
    </ul>
    <p style="font-size: 12px; color: #64748b;">Bạn nhận được email tổng hợp này vì đã bật chế độ Gửi gộp Email (Digest) trong phần Cài đặt thông báo.</p>
</body>
</html>
