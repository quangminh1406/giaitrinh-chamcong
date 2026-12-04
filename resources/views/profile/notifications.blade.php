@extends('layouts.app')
@section('title', 'Cài đặt thông báo')
@section('page_title', 'Cài đặt nhận thông báo cá nhân')

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-bold py-3">Tùy chọn kênh thông báo</div>
                <div class="card-body">
                    <p class="small text-muted">Bạn có thể bật một hoặc cả hai kênh, hoặc tắt tất cả nếu không muốn nhận thông báo tự động (các thông báo bảo mật bắt buộc như đặt lại mật khẩu vẫn được gửi).</p>
                    <form method="POST" action="{{ route('profile.notifications.update') }}">
                        @csrf
                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" id="notify_inapp" name="notify_inapp" value="1" @checked($user->notify_inapp)>
                            <label class="form-check-label fw-semibold" for="notify_inapp">Thông báo trong ứng dụng (biểu tượng chuông)</label>
                        </div>
                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" id="notify_email" name="notify_email" value="1" @checked($user->notify_email)>
                            <label class="form-check-label fw-semibold" for="notify_email">Nhận thông báo qua Email ({{ $user->email }})</label>
                        </div>
                        <div class="form-check form-switch mb-4">
                            <input class="form-check-input" type="checkbox" id="notify_email_digest" name="notify_email_digest" value="1" @checked($user->notify_email_digest)>
                            <label class="form-check-label" for="notify_email_digest">Gửi gộp Email (Digest) để tránh nhận quá nhiều email lẻ</label>
                        </div>
                        <button type="submit" class="btn btn-primary btn-touch">Lưu cài đặt</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
