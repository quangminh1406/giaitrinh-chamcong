# KIẾN TRÚC HỆ THỐNG (ARCHITECTURE)

## 1. Tổng quan kiến trúc

Hệ thống được thiết kế theo mô hình **Modular Monolith** trên nền tảng **Laravel**, tối ưu hóa để triển khai độc lập trên hạ tầng thực tế **Windows Server 2016 + XAMPP** đang chạy song song website **IC Checklist**.

### Sơ đồ kiến trúc triển khai trên Windows Server 2016 + XAMPP

```mermaid
flowchart TD
    Client["Trình duyệt (PC / iPad / Điện thoại - PWA)"] -->|"HTTPS (443)"| Proxy["HTTPS Layer hiện có (Reverse Proxy / Apache SSL)"]
    Proxy -->|"Host: giaitrinh.company.vn (hoặc VirtualHost riêng)"| VHostNew["Apache VirtualHost MỚI (DocumentRoot: .../giaitrinh-chamcong/public)"]
    Proxy -->|"Host/Route cũ (KHÔNG CHẠM VÀO)"| VHostOld["IC Checklist (Độc lập hoàn toàn)"]

    VHostNew --> App["Laravel App (Modular Monolith - PHP XAMPP)"]
    App --> DBNew["MariaDB/MySQL Database RIÊNG (giaitrinh_chamcong)"]
    App --> Storage["Kho tệp RIÊNG ngoài public (storage/app/private)"]

    WinTask1["Windows Task Scheduler (1 phút/lần)"] -->|"artisan schedule:run"| App
    WinTask2["Windows Task Scheduler / Worker"] -->|"artisan queue:work database"| App

    App --> SMTP["SMTP Công ty (Email thông báo)"]
    Storage --> Backup["Sao lưu hằng ngày (DB Dump + Files -> NAS/Ổ rời)"]
```

### Nguyên tắc cô lập tuyệt đối với IC Checklist

| Tài nguyên | IC Checklist (Hiện tại) | Website Giải trình Ca (Mới) |
|---|---|---|
| Thư mục mã nguồn | `C:\xampp\htdocs\iccheck\` (Giữ nguyên, không đụng chạm) | `C:\xampp\htdocs\giaitrinh-chamcong\` (Thư mục riêng ngang hàng, kèm `.htaccess` khóa truy cập `.env`/`storage/` và khuyến nghị VirtualHost trỏ vào `/public`) |
| Database | Database hiện tại | Database riêng: `giaitrinh_chamcong` |
| Tài khoản Database | User hiện tại | User riêng: `giaitrinh_app@localhost` (chỉ có quyền trên `giaitrinh_chamcong`) |
| Lưu trữ tệp (Excel, ảnh) | Riêng | `storage/app/private/` trong thư mục app mới (hoặc `D:\data\giaitrinh-chamcong\`) |
| Cấu hình Apache | Giữ nguyên | File VirtualHost riêng (include sạch sẽ), DocumentRoot trỏ tới `/public` |
| Session & Cache | Riêng | `SESSION_COOKIE=giaitrinh_session`, prefix cache riêng `giaitrinh_` |
| Tác vụ nền & Scheduler | Không ảnh hưởng | Task Scheduler riêng với tên `GiaiTrinhCa_*` |

---

## 2. Lựa chọn công nghệ và ma trận tương thích Windows Server 2016 + XAMPP

> **Nguyên tắc chọn phiên bản:** Không chọn phiên bản mới nhất một cách mù quáng; chốt phiên bản Laravel sau khi nhận kết quả thực tế từ `scripts/check-server-env.bat` trên máy chủ Windows Server 2016.

### 2.1. Ma trận tương thích PHP ↔ Laravel ↔ Thư viện

| Phiên bản PHP trên máy chủ XAMPP | Phiên bản Laravel khuyến nghị | Livewire | PhpSpreadsheet | Intervention Image | Ghi chú |
|---|---|---|---|---|---|
| **PHP 8.2.x / 8.3.x** *(đang khớp máy dev XAMPP PHP 8.2.4)* | **Laravel 11.x** hoặc **Laravel 12.x** *(ưu tiên **Laravel 11.x** hoặc **12.x** bản ổn định nhất hỗ trợ 8.2)* | **Livewire 3.x** (tích hợp sẵn Alpine.js 3) | `phpoffice/phpspreadsheet` ^2.x / ^3.x | `intervention/image` ^3.x (driver GD) | Tương thích trọn vẹn, ổn định cao, dễ bảo trì. |
| **PHP 8.1.x** | **Laravel 10.x** | **Livewire 3.x** | `phpoffice/phpspreadsheet` ^1.29 / ^2.x | `intervention/image` ^3.x (driver GD) | Hỗ trợ đầy đủ tính năng nghiệp vụ mà không cần nâng cấp PHP máy chủ. |
| **PHP 8.0.x hoặc 7.4.x** | **KHÔNG khuyến nghị chạy trực tiếp trên PHP cũ** | — | — | — | Cần đánh giá phương án chạy PHP 8.2 portable riêng qua Apache `mod_fcgid` cho riêng VirtualHost mới (không ảnh hưởng `mod_php` của IC Checklist). Sẽ trình bày chi tiết nếu script phát hiện PHP < 8.1. |

> **Đề xuất chốt mặc định (nếu máy chủ chạy PHP 8.2+):** **Laravel 11.x (hoặc 12.x — cả hai hỗ trợ PHP 8.2, Laravel 12.x có vòng đời cập nhật bảo mật dài hơn tới 02/2027)** + **Livewire 3.x** + **Alpine.js 3** (đi kèm Livewire 3) + **Bootstrap 5.3 (local assets)**.

### 2.2. Lựa chọn tầng Frontend: Bootstrap 5.3 (Local) + Livewire 3 + Alpine.js

So sánh `Bootstrap 5` vs `Tailwind CSS` trong điều kiện **triển khai copy-source trên Windows Server 2016 (không cài Node.js trên server)**:
- **Đề xuất chọn: Bootstrap 5.3 (bộ CSS/JS biên dịch sẵn đặt trong `public/vendor/bootstrap/` + file CSS chủ đề riêng `public/css/app.css`) + Bootstrap Icons (local) + Livewire 3 (đóng gói sẵn Alpine.js).**
- **Lý do:**
  1. Không bắt buộc Node.js/NPM trên máy chủ production (và cả máy dev khi cần vá khẩn cấp).
  2. Hoạt động 100% trong mạng nội bộ không phụ thuộc CDN bên ngoài.
  3. Có sẵn component khớp hoàn hảo với yêu cầu UI của `PLAN.md`:
     - Bảng cuộn ngang cố định cột/header (`.table-responsive` + sticky CSS) cho PC/iPad.
     - Card list gọn gàng cho Mobile (`d-md-none` / `d-none d-md-block`).
     - **Offcanvas** (`offcanvas-end` cho Side Sheet trên PC, `offcanvas-bottom` cho Bottom Sheet trên Mobile).
     - Modal xác nhận, Toast thông báo, Badge trạng thái, Progress bar.
  4. Phong cách trực quan rất gần **IC Checklist** (gọn, sắc nét, mật độ thông tin tối ưu).

### 2.3. Kiến trúc xử lý Excel (Dual-engine)

| Chiều xử lý | Công nghệ | Lý do |
|---|---|---|
| **Đọc (Import)** | `PhpSpreadsheet` (`setReadDataOnly(true)` + `IChunkReadFilter`) | Đọc ổn định mọi kiểu dữ liệu ô, tiết kiệm RAM trên Windows XAMPP (đọc từng lô 200–500 dòng). |
| **Ghi (Export)** | **`ExcelXmlPatcher` thuần PHP (`ZipArchive` + `DOMDocument`)** | Không dựng lại workbook; copy byte-for-byte file gốc và chỉ vá đúng ô đã sửa, tô màu bằng clone style gốc, hợp nhất comment vào VML hiện có để bảo toàn Form Control, Power Query, `customXml`. |

### 2.4. Kiến trúc xử lý ảnh bằng chứng (2 lớp)

1. **Lớp trình duyệt (JavaScript Canvas + Alpine.js):**
   - Hỗ trợ chụp trực tiếp (`<input type="file" accept="image/*" capture="environment">`) và chọn từ thư viện.
   - Tự động resize cạnh dài tối đa `1600px`, xuất JPEG/WebP chất lượng `75%` (~150–400 KB/ảnh) trước khi gửi lên server → tiết kiệm băng thông 4G/Wi-Fi nhà hàng và tránh lỗi `post_max_size` của XAMPP.
2. **Lớp máy chủ (PHP GD + Intervention Image):**
   - Kiểm tra MIME thật bằng `fileinfo`, kiểm tra đuôi file, giới hạn kích thước tối đa (`5 MB`) và số lượng (`5 ảnh/lần gửi`).
   - Xoay ảnh đúng chiều theo EXIF (`exif_read_data`), sau đó **re-encode để loại bỏ toàn bộ metadata EXIF** (bảo vệ quyền riêng tư GPS/thiết bị).
   - Lưu ảnh chuẩn + tạo thumbnail (`320px`) vào `storage/app/private/evidence/YYYY/MM/<uuid>.webp` (fallback `.jpg` nếu GD không bật WebP).
   - Phục vụ ảnh qua route `GET /evidence/{id}` và `GET /evidence/{id}/thumb` có kiểm tra Policy + ghi log truy cập.

### 2.5. Queue và Scheduler trên Windows Server 2016

- **Queue Driver:** `database` (bảng `jobs`, `failed_jobs`, `job_batches`).
- **Tác vụ chạy đồng bộ vs bất đồng bộ:**
  - Nén/chuẩn hóa ảnh (1–5 ảnh nhỏ sau khi client đã nén): xử lý nhanh đồng bộ (< 300ms) để người dùng thấy ảnh ngay.
  - Import Excel (~1.100 dòng), Export Excel, gửi Email / Email Digest: đẩy vào Queue `database`.
- **Cơ chế chạy Queue trên Windows Server 2016 (không cần Linux Supervisor):**
  - Chạy qua **Windows Task Scheduler** (hoặc NSSM nếu IT đồng ý cài 1 file exe nhẹ):
    - **Phương án 0 cài thêm phần mềm (khuyến nghị ban đầu):** Task Scheduler chạy mỗi 1 phút gọi `scripts/run-queue-worker.bat` thực thi `php artisan queue:work database --stop-when-empty --max-time=50 --tries=3 --timeout=180` có cơ chế lockfile chống chạy chồng chéo.
    - **Phương án độ trễ thấp (< 3 giây):** Task Scheduler chạy lúc khởi động máy (On Startup) chạy `queue:work --sleep=3 --max-time=3600` kèm cấu hình tự khởi động lại nếu dừng.
- **Scheduler:** Windows Task Scheduler chạy mỗi 1 phút gọi `php artisan schedule:run` (ẩn cửa sổ CMD qua wrapper `.vbs` hoặc PowerShell `-WindowStyle Hidden`):
  - Mỗi 5 phút: đóng các nhà hàng/kỳ quá hạn, chuyển giải trình chưa duyệt quá hạn sang `expired`.
  - Hằng ngày (giờ cấu hình trong `settings`): gửi nhắc hạn (trước 2 ngày, trước 1 ngày).
  - Hằng tuần: dọn file tạm, dọn ảnh quá thời hạn lưu trữ (nếu bật).

---

## 3. Cấu trúc mã nguồn dự kiến (Modular Monolith)

```text
giaitrinh-chamcong/
├── app/
│   ├── Modules/
│   │   ├── Auth/                 # Đăng nhập, 2FA TOTP, đổi MK lần đầu, khóa tài khoản
│   │   ├── Catalog/              # Restaurants, Employees, ShiftCodes
│   │   ├── Periods/              # Periods, PeriodRestaurants, deadline, lock/reopen/extend
│   │   ├── Import/               # ImportBatches, ExcelParser, OverlapResolver, ImportJob
│   │   ├── Roster/               # ShiftRecords, RestaurantScope, RosterQueryService, DirectEdit
│   │   ├── Explanations/         # Explanations, Rounds, EvidenceFiles, ImageService, StateMachine
│   │   ├── Approvals/            # ApprovalQueue, Approve/Reject/BulkService
│   │   ├── Notifications/        # In-app Notifications, Mailables, Digest, UserPreferences
│   │   ├── Reports/              # Dashboard stats, FilteredReports, TableExport
│   │   ├── Export/               # ExcelXmlPatcher, ExportHistory, ExportExcelService
│   │   ├── Audit/                # AuditLogger (append-only), AuditViewer
│   │   └── Settings/             # System Settings repository & UI
│   ├── Http/
│   │   ├── Middleware/           # ForcePasswordChange, EnsureTwoFactor, SecurityHeaders, ActiveUser
│   │   └── Controllers/          # Thin controllers gọi Service trong Modules/
│   ├── Livewire/                 # Livewire components (RosterGrid, ExplanationDrawer, ApprovalQueue...)
│   ├── Policies/                 # Authorization policies (chặn IDOR)
│   └── Support/                  # Helpers, Date formatting (dd/MM/yyyy), Lock helpers
├── config/
├── database/
│   ├── migrations/               # Đánh số tuần tự, tương thích MariaDB 10.4+
│   └── seeders/                  # AdminSeeder, DefaultSettingsSeeder, DemoSeeder (chỉ dev)
├── public/                       # DocumentRoot duy nhất của Apache
│   ├── .htaccess                 # Rewrite + Security Headers cục bộ cho app mới
│   ├── manifest.json             # PWA Manifest
│   ├── sw.js                     # Service Worker cơ bản
│   ├── vendor/                   # Bootstrap 5.3, Bootstrap Icons (đóng gói sẵn, không cần Node)
│   ├── css/                      # Custom IC-Checklist style CSS
│   └── js/                       # Client image compressor, draft autosave, multi-select helpers
├── resources/views/
│   ├── layouts/                  # app.blade.php (PC sidebar / iPad rail / Mobile bottom nav)
│   ├── components/               # status-badge, empty-state, confirm-modal, countdown-timer
│   └── modules/                  # Blade views theo từng module
├── routes/
│   ├── web.php                   # Routes theo Phụ lục D
│   └── console.php               # Scheduled tasks
├── storage/
│   └── app/
│       └── private/
│           ├── excel_originals/  # File Excel gốc (bất biến, ngoài public)
│           ├── excel_exports/    # File Excel xuất tạm/lưu vết
│           └── evidence/         # Ảnh bằng chứng & thumbnail (ngoài public)
├── scripts/                      # Scripts vận hành Windows (backup, queue, scheduler, env check)
├── tests/
│   ├── Unit/
│   ├── Feature/
│   └── Fixtures/excel/           # Bộ file Excel mẫu kiểm thử tự động
└── releases/                     # Nơi đóng gói bản phát hành sạch (v0.1.0, v0.2.0...)
```

---

## 4. Kiến trúc bảo mật nhiều lớp

1. **Tầng Web Server (Apache VirtualHost + `public/.htaccess`):**
   - `DocumentRoot` chỉ mở thư mục `public/`. Chặn tuyệt đối truy cập `.env`, `storage/`, `vendor/`, `scripts/`.
   - Thêm HTTP Security Headers riêng trong `public/.htaccess`: `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`.
2. **Tầng Xác thực & Phiên:**
   - Hash mật khẩu `bcrypt` / `argon2id`.
   - Rate limit đăng nhập (5 lần sai / 15 phút khóa tạm theo email + IP).
   - Bắt đổi mật khẩu lần đầu cho tài khoản mới tạo.
   - 2FA TOTP bắt buộc cho `admin` và `hr` (tùy chọn cho `restaurant`).
   - Cookie `HttpOnly`, `SameSite=Lax`, bật `Secure` khi chạy HTTPS.
3. **Tầng Phân quyền & Chống IDOR:**
   - Mọi truy vấn dữ liệu nhà hàng đi qua `RestaurantScope` (lọc `WHERE restaurant_id IN (...)` từ bảng `restaurant_user`).
   - Mọi Route có model binding đều qua `Policy` (`authorize('view', $shiftRecord)` / `authorize('view', $evidenceFile)`).
4. **Tầng Dữ liệu & Đồng thời:**
   - Khóa dòng `SELECT ... FOR UPDATE` trong `DB::transaction()` khi gửi, rút, duyệt, từ chối.
   - Khóa lạc quan `version` trên `shift_records` phát hiện thao tác đồng thời từ 2 tab/thiết bị.
   - `audit_logs` chỉ ghi thêm, không có API/method sửa hoặc xóa.
