<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0f172a">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="Giải trình Ca">
    <title>@yield('title', 'Quản lý & Giải trình Ca làm việc')</title>
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <link rel="apple-touch-icon" href="{{ asset('icons/apple-touch-icon.png') }}">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('icons/icon-192.png') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    @livewireStyles
</head>
<body>
@php($currentUser = auth()->user())
@php($unreadNotifCount = $currentUser->unreadNotifications()->count())
@php($pendingApprovalCount = $currentUser->isHrOrAdmin() ? \App\Models\Explanation::query()->where('status', 'pending')->count() : 0)
<div class="app-shell">
    <!-- Sidebar (PC & iPad rail) -->
    <aside class="app-sidebar">
        <div class="brand-box">
            <i class="bi bi-calendar2-check-fill text-primary fs-5"></i>
            <span class="brand-text">Giải trình Ca <span class="badge bg-primary ms-1" style="font-size:10px;">v1.0</span></span>
        </div>

        <nav class="mt-2 flex-grow-1">
            <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" title="Trang chủ">
                <i class="bi bi-speedometer2"></i><span class="nav-label">Trang chủ</span>
            </a>

            <a href="{{ route('roster.index') }}" class="nav-link {{ request()->routeIs('roster.*') ? 'active' : '' }}" title="Lịch ca làm việc">
                <i class="bi bi-table"></i><span class="nav-label">Lịch ca làm việc</span>
            </a>

            <a href="{{ route('explanations.mine') }}" class="nav-link {{ request()->routeIs('explanations.*') ? 'active' : '' }}" title="Danh sách giải trình">
                <i class="bi bi-chat-square-text"></i><span class="nav-label">{{ $currentUser->isRestaurant() ? 'Giải trình của tôi' : 'Danh sách giải trình' }}</span>
            </a>

            <a href="{{ route('reports.index') }}" class="nav-link {{ request()->routeIs('reports.*') ? 'active' : '' }}" title="Báo cáo & thống kê">
                <i class="bi bi-bar-chart-line"></i><span class="nav-label">Báo cáo & Thống kê</span>
            </a>

            @if($currentUser->isHrOrAdmin())
                <div class="nav-section">Nghiệp vụ HR</div>
                <a href="{{ route('approvals.index') }}" class="nav-link {{ request()->routeIs('approvals.*') ? 'active' : '' }}" title="Hàng đợi duyệt">
                    <i class="bi bi-check2-square"></i>
                    <span class="nav-label d-flex align-items-center justify-content-between flex-grow-1">
                        <span>Hàng đợi duyệt</span>
                        @if($pendingApprovalCount > 0)
                            <span class="badge bg-warning text-dark">{{ $pendingApprovalCount }}</span>
                        @endif
                    </span>
                </a>
                <a href="{{ route('periods.index') }}" class="nav-link {{ request()->routeIs('periods.*') ? 'active' : '' }}" title="Kỳ dữ liệu & Upload Excel">
                    <i class="bi bi-file-earmark-spreadsheet"></i><span class="nav-label">Kỳ dữ liệu & Excel</span>
                </a>
                <a href="{{ route('exports.index') }}" class="nav-link {{ request()->routeIs('exports.*') ? 'active' : '' }}" title="Xuất Excel giữ form gốc">
                    <i class="bi bi-file-earmark-arrow-down"></i><span class="nav-label">Xuất Excel gốc</span>
                </a>
                <a href="{{ route('admin.restaurants.index') }}" class="nav-link {{ request()->routeIs('admin.restaurants.*') ? 'active' : '' }}" title="Danh mục nhà hàng">
                    <i class="bi bi-shop"></i><span class="nav-label">Nhà hàng</span>
                </a>
                <a href="{{ route('admin.employees.index') }}" class="nav-link {{ request()->routeIs('admin.employees.*') ? 'active' : '' }}" title="Danh mục nhân viên">
                    <i class="bi bi-people"></i><span class="nav-label">Nhân viên</span>
                </a>
                <a href="{{ route('admin.shift-codes.index') }}" class="nav-link {{ request()->routeIs('admin.shift-codes.*') ? 'active' : '' }}" title="Danh mục loại ca">
                    <i class="bi bi-tags"></i><span class="nav-label">Danh mục loại ca</span>
                </a>
                <a href="{{ route('admin.audit.index') }}" class="nav-link {{ request()->routeIs('admin.audit.*') ? 'active' : '' }}" title="Nhật ký thao tác">
                    <i class="bi bi-journal-text"></i><span class="nav-label">Nhật ký hệ thống</span>
                </a>
            @endif

            @if($currentUser->isAdmin())
                <div class="nav-section">Quản trị</div>
                <a href="{{ route('admin.users.index') }}" class="nav-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}" title="Tài khoản & phân quyền">
                    <i class="bi bi-shield-lock"></i><span class="nav-label">Tài khoản & Phân quyền</span>
                </a>
                <a href="{{ route('admin.settings.index') }}" class="nav-link {{ request()->routeIs('admin.settings.*') ? 'active' : '' }}" title="Cấu hình hệ thống">
                    <i class="bi bi-sliders"></i><span class="nav-label">Cấu hình hệ thống</span>
                </a>
                <a href="{{ route('admin.health.index') }}" class="nav-link {{ request()->routeIs('admin.health.*') ? 'active' : '' }}" title="Giám sát hệ thống & sao lưu">
                    <i class="bi bi-heart-pulse"></i><span class="nav-label">Giám sát hệ thống</span>
                </a>
            @endif

            <div class="nav-section">Cá nhân</div>
            <a href="{{ route('notifications.index') }}" class="nav-link {{ request()->routeIs('notifications.*') ? 'active' : '' }}" title="Thông báo">
                <i class="bi bi-bell"></i>
                <span class="nav-label d-flex align-items-center justify-content-between flex-grow-1">
                    <span>Thông báo</span>
                    @if($unreadNotifCount > 0)
                        <span class="badge bg-danger">{{ $unreadNotifCount }}</span>
                    @endif
                </span>
            </a>
            <a href="{{ route('profile.show') }}" class="nav-link {{ request()->routeIs('profile.show') ? 'active' : '' }}" title="Hồ sơ cá nhân">
                <i class="bi bi-person-circle"></i><span class="nav-label">Hồ sơ & Bảo mật</span>
            </a>
            <a href="{{ route('profile.notifications') }}" class="nav-link {{ request()->routeIs('profile.notifications*') ? 'active' : '' }}" title="Cài đặt thông báo">
                <i class="bi bi-bell"></i><span class="nav-label">Cài đặt thông báo</span>
            </a>
        </nav>

        <div class="p-3 border-top border-secondary border-opacity-25">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-outline-light btn-sm w-100 d-flex align-items-center justify-content-center gap-2">
                    <i class="bi bi-box-arrow-right"></i><span class="nav-label">Đăng xuất</span>
                </button>
            </form>
        </div>
    </aside>

    <!-- Main area -->
    <div class="app-main">
        <header class="app-topbar">
            <div class="d-flex align-items-center gap-2">
                <h1 class="h6 mb-0 fw-bold text-dark">@yield('page_title', 'Trang chủ')</h1>
            </div>
            <div class="d-flex align-items-center gap-2">
                <button type="button" id="pwaInstallBtn" class="btn btn-outline-primary btn-sm d-none" title="Cài đặt lên màn hình chính">
                    <i class="bi bi-phone me-1"></i><span class="d-none d-md-inline">Cài ứng dụng</span>
                </button>
                <a href="{{ route('notifications.index') }}" class="btn btn-outline-secondary btn-sm position-relative" title="Thông báo">
                    <i class="bi bi-bell"></i>
                    @if($unreadNotifCount > 0)
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">{{ $unreadNotifCount > 99 ? '99+' : $unreadNotifCount }}</span>
                    @endif
                </a>
                <span class="badge bg-light text-dark border d-none d-sm-inline-flex align-items-center gap-1 px-2 py-2">
                    <i class="bi bi-person-badge text-primary"></i>
                    {{ $currentUser->name }}
                    <span class="text-muted">({{ $currentUser->roleLabel() }})</span>
                </span>
                <div class="dropdown">
                    <button class="btn btn-outline-secondary btn-sm dropdown-toggle" data-bs-toggle="dropdown">
                        <i class="bi bi-gear"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="{{ route('profile.show') }}"><i class="bi bi-person me-2"></i>Hồ sơ cá nhân</a></li>
                        <li><a class="dropdown-item" href="{{ route('profile.password') }}"><i class="bi bi-key me-2"></i>Đổi mật khẩu</a></li>
                        <li><a class="dropdown-item" href="{{ route('profile.two-factor') }}"><i class="bi bi-shield-check me-2"></i>Xác thực 2 lớp (2FA)</a></li>
                        <li><a class="dropdown-item" href="{{ route('profile.notifications') }}"><i class="bi bi-bell me-2"></i>Cài đặt thông báo</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button class="dropdown-item text-danger" type="submit"><i class="bi bi-box-arrow-right me-2"></i>Đăng xuất</button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <main class="app-content">
            <div id="pwaOfflineBanner" class="alert alert-warning d-none align-items-center gap-2 py-2" role="alert">
                <i class="bi bi-wifi-off"></i>
                <span>Đang mất kết nối mạng. Nội dung giải trình đang nhập được lưu nháp tạm trên thiết bị.</span>
            </div>
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show d-flex align-items-center gap-2" role="alert">
                    <i class="bi bi-check-circle-fill"></i>
                    <div>{{ session('success') }}</div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @if(session('warning'))
                <div class="alert alert-warning alert-dismissible fade show d-flex align-items-center gap-2" role="alert">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    <div>{{ session('warning') }}</div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @if($errors->any())
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <div class="fw-semibold mb-1"><i class="bi bi-x-circle-fill me-1"></i>Vui lòng kiểm tra lại thông tin:</div>
                    <ul class="mb-0 ps-3">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

<!-- Mobile bottom navigation -->
<nav class="mobile-bottom-nav">
    <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">
        <i class="bi bi-house"></i><span>Trang chủ</span>
    </a>
    <a href="{{ route('roster.index') }}" class="{{ request()->routeIs('roster.*') ? 'active' : '' }}">
        <i class="bi bi-calendar3"></i><span>Lịch ca</span>
    </a>
    <a href="{{ route('explanations.mine') }}" class="{{ request()->routeIs('explanations.*') ? 'active' : '' }}">
        <i class="bi bi-chat-square-text"></i><span>Giải trình</span>
    </a>
    @if($currentUser->isHrOrAdmin())
        <a href="{{ route('periods.index') }}" class="{{ request()->routeIs('periods.*') ? 'active' : '' }}">
            <i class="bi bi-file-earmark-spreadsheet"></i><span>Kỳ DL</span>
        </a>
    @endif
    <a href="{{ route('profile.show') }}" class="{{ request()->routeIs('profile.*') ? 'active' : '' }}">
        <i class="bi bi-person"></i><span>Tài khoản</span>
    </a>
</nav>

<!-- Modal Zoom Anh Bang Chung -->
<div class="modal fade" id="gtImageZoomModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h6 class="modal-title fw-bold">Ảnh bằng chứng</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center bg-dark p-2">
                <img src="" alt="Ảnh bằng chứng" class="img-fluid rounded" style="max-height: 78vh;">
            </div>
        </div>
    </div>
</div>

<script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('js/explanation-helper.js') }}"></script>
<script src="{{ asset('js/pwa-init.js') }}"></script>
@livewireScripts
</body>
</html>
