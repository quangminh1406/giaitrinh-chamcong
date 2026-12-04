@extends('layouts.app')
@section('title', 'Đổi mật khẩu')
@section('page_title', 'Đổi mật khẩu')

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-bold py-3">Cập nhật mật khẩu mới</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('profile.password.update') }}">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Mật khẩu hiện tại</label>
                            <input type="password" name="current_password" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Mật khẩu mới (tối thiểu 8 ký tự, gồm chữ và số)</label>
                            <input type="password" name="password" class="form-control" required>
                        </div>
                        <div class="mb-4">
                            <label class="form-label fw-semibold">Nhập lại mật khẩu mới</label>
                            <input type="password" name="password_confirmation" class="form-control" required>
                        </div>
                        <button type="submit" class="btn btn-primary btn-touch">Lưu mật khẩu mới</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
