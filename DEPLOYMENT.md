# HƯỚNG DẪN TRIỂN KHAI TRÊN WINDOWS SERVER 2016 + XAMPP (DEPLOYMENT)

> **CẢNH BÁO AN TOÀN:** Máy chủ Windows Server 2016 đang vận hành website **IC Checklist**. Mọi thao tác cài đặt, cấu hình và nâng cấp phải tuân thủ nghiêm ngặt nguyên tắc **KHÔNG sửa mã nguồn IC Checklist, KHÔNG dùng chung database, KHÔNG đổi port hay cài lại XAMPP**.

---

## 1. Bước tiên quyết (Giai đoạn 0): Kiểm tra thông số máy chủ

Trước khi triển khai bất kỳ phiên bản nào, copy 2 file sau lên máy chủ Windows Server 2016 (ví dụ vào `D:\temp\`):
- `scripts/check-server-env.ps1`
- `scripts/check-server-env.bat`

Nhấp đúp `check-server-env.bat` (chỉ đọc, không sửa đổi bất kỳ cấu hình nào) và gửi file `server-env-report.txt` để đối chiếu:
- Phiên bản PHP, danh sách PHP extension đang bật.
- Phiên bản Apache, cấu hình VirtualHost (`httpd -S`) và cách HTTPS đang hoạt động.
- Phiên bản MariaDB/MySQL.
- Danh sách thư mục hiện có trong `htdocs` và dung lượng ổ đĩa.

---

## 2. Cấu trúc thư mục triển khai độc lập tại `C:\xampp\htdocs\giaitrinh-chamcong\`

Theo yêu cầu triển khai trên máy chủ Windows Server 2016, website mới sẽ nằm trong **một thư mục con riêng** ngang hàng với `iccheck` bên trong `C:\xampp\htdocs\`, **tuyệt đối không ghi đè hay chỉnh sửa thư mục `iccheck`**:

```text
C:\xampp\htdocs\
├── iccheck\                            <-- Website IC Checklist hiện tại (KHÔNG CHẠM VÀO)
└── giaitrinh-chamcong\                 <-- Website MỚI (copy từ releases/v0.x.0/)
    ├── .htaccess                       <-- Lớp bảo vệ bắt buộc: chặn truy cập .env, storage/, vendor/, app/ & chuyển hướng vào public/
    ├── .env                            <-- Cấu hình riêng trên server (KHÔNG ghi đè khi update, KHÔNG đẩy GitHub)
    ├── artisan
    ├── app\
    ├── bootstrap\
    ├── config\
    ├── database\
    ├── public\                         <-- DocumentRoot khuyến nghị cho VirtualHost
    │   └── .htaccess
    ├── resources\
    ├── routes\
    ├── storage\
    │   └── app\private\
    │       ├── .htaccess               <-- Require all denied (chặn tải trực tiếp ảnh & Excel gốc)
    │       ├── excel_originals\
    │       ├── excel_exports\
    │       └── evidence\
    └── vendor\                         <-- Đóng gói sẵn trong gói release (không cần Composer trên server)

C:\xampp\giaitrinh-ops\                 <-- Đặt NGOÀI htdocs (tuyệt đối KHÔNG đặt file backup SQL trong htdocs!)
├── backups\
│   ├── db\                             <-- File dump SQL hằng ngày của DB giaitrinh_chamcong
│   ├── files\                          <-- Bản sao storage\app\private
│   └── releases_prev\                  <-- Bản backup source code trước khi nâng cấp để rollback
└── scripts\
    ├── backup-db.bat                   <-- Sao lưu database riêng
    ├── run-scheduler.bat               <-- Chạy Laravel Scheduler (Task Scheduler 1 phút/lần)
    ├── run-queue.bat                   <-- Chạy Queue Worker an toàn (chống chạy chồng chéo)
    └── run-hidden.vbs                  <-- Wrapper chạy ngầm không hiện cửa sổ CMD
```

> **CẢNH BÁO BẢO MẬT QUAN TRỌNG KHI ĐẶT TRONG `C:\xampp\htdocs\`:**
> 1. **Tuyệt đối không đặt file backup `.sql` hoặc file `.zip` release trong `C:\xampp\htdocs\giaitrinh-chamcong\`** — mọi file backup phải nằm ngoài `htdocs` (tại `C:\xampp\giaitrinh-ops\backups\`).
> 2. **Ưu tiên VirtualHost trỏ `DocumentRoot` thẳng vào `C:\xampp\htdocs\giaitrinh-chamcong\public`** (khi đó `.env`, `storage/`, `vendor/` hoàn toàn nằm ngoài vùng web).
> 3. **Lớp bảo vệ kép (Defense-in-Depth):** Ngay cả khi truy cập qua đường dẫn con `http://<server>/giaitrinh-chamcong/`, hệ thống vẫn cài sẵn file `.htaccess` ở thư mục gốc `C:\xampp\htdocs\giaitrinh-chamcong\.htaccess` và `storage\app\private\.htaccess` để **trả về 403 Forbidden** với mọi yêu cầu vào `.env`, `.git`, `storage/`, `vendor/`, `app/`, `config/`, `database/`, `artisan`, và chỉ chuyển tiếp request hợp lệ vào `public/`.

---

## 3. Danh sách PHP Extension yêu cầu

Kiểm tra qua `server-env-report.txt` (mọi extension này thường đã có sẵn trong XAMPP PHP 8.x):

- Bắt buộc cho Laravel: `bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `json`, `mbstring`, `openssl`, `pdo`, `pdo_mysql`, `tokenizer`, `xml`, `xmlreader`, `xmlwriter`, `SimpleXML`.
- Bắt buộc cho Excel (PhpSpreadsheet + Direct XML Patcher): `zip`, `zlib`, `xml`, `dom`, `mbstring`.
- Bắt buộc cho Ảnh bằng chứng: `gd` (hoặc `imagick`), `exif`, `fileinfo`.
- Khuyến nghị: `intl`, `Zend OPcache`.

> **Không tự ý sửa `php.ini` chung** nếu chưa đánh giá ảnh hưởng đến IC Checklist. Nếu thiếu 1 extension (ví dụ `zip` hoặc `intl`), chỉ bật thêm extension đó trong `php.ini` (chỉ thêm khả năng, không thay đổi hành vi của IC Checklist) và kiểm tra lại cả IC Checklist sau khi restart Apache.

---

## 4. Tạo Database và User riêng (MariaDB/MySQL)

Chạy bằng MySQL CLI (`C:\xampp\mysql\bin\mysql.exe -u root -p`) hoặc phpMyAdmin (chỉ truy cập từ localhost trên máy chủ):

```sql
CREATE DATABASE IF NOT EXISTS giaitrinh_chamcong
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

CREATE USER IF NOT EXISTS 'giaitrinh_app'@'localhost'
  IDENTIFIED BY 'THAY_BANG_MAT_KHAU_MANH_TAI_DAY';

GRANT ALL PRIVILEGES ON giaitrinh_chamcong.* TO 'giaitrinh_app'@'localhost';
FLUSH PRIVILEGES;
```

> **An toàn:** User `giaitrinh_app` **không có bất kỳ quyền nào** đối với database của IC Checklist.

---

## 5. Cấu hình Apache VirtualHost độc lập

Có **2 phương án** tùy theo hạ tầng mạng/tên miền thực tế của công ty (chốt sau khi xem `httpd -S` từ script kiểm tra):

### Phương án A (Khuyến nghị): Subdomain riêng (VD: `giaitrinh.tencongty.vn`)
Tạo một file cấu hình riêng `C:\xampp\apache\conf\extra\httpd-vhost-giaitrinh.conf` (không viết lẫn vào cấu hình của IC Checklist), sau đó chỉ thêm **1 dòng** `Include conf/extra/httpd-vhost-giaitrinh.conf` vào cuối `httpd-vhosts.conf`:

```apache
<VirtualHost *:80>
    ServerName giaitrinh.tencongty.vn
    DocumentRoot "C:/xampp/htdocs/giaitrinh-chamcong/public"

    <Directory "C:/xampp/htdocs/giaitrinh-chamcong/public">
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>

    # Giới hạn PHP riêng cho VirtualHost mới (không ảnh hưởng IC Checklist)
    php_value upload_max_filesize 25M
    php_value post_max_size 30M
    php_value memory_limit 256M
    php_value max_execution_time 120

    ErrorLog "C:/xampp/htdocs/giaitrinh-chamcong/storage/logs/apache-error.log"
    CustomLog "C:/xampp/htdocs/giaitrinh-chamcong/storage/logs/apache-access.log" common
</VirtualHost>
```

*(Nếu dùng HTTPS trực tiếp trên Apache, bổ sung thêm block `<VirtualHost *:443>` tương ứng với chứng chỉ SSL của tên miền mới; nếu đứng sau Reverse Proxy / IIS / Cloudflare, giữ HTTP nội bộ ở Apache và cấu hình `TRUSTED_PROXIES` trong Laravel.)*

### Phương án B (Nếu chưa có subdomain): Cổng riêng (VD: cổng `8088` hoặc `8443`)
Thêm `Listen 8088` và `<VirtualHost *:8088>` trong file riêng — không đụng chạm cổng `80`/`443` của IC Checklist.

> **Lưu ý bắt buộc về HTTPS:** Tính năng chụp ảnh trực tiếp từ camera điện thoại và cài đặt PWA yêu cầu trình duyệt truy cập qua **HTTPS**. Cần kiểm tra cơ chế HTTPS hiện tại của IC Checklist để dùng chung chuẩn (reverse proxy SSL hoặc chứng chỉ wildcard/Let's Encrypt).

---

## 6. Cấu hình Queue Worker và Scheduler trên Windows Server 2016

Sử dụng **Windows Task Scheduler** có sẵn trên Windows Server 2016 (không cần cài phần mềm bên thứ ba):

1. **Task 1 — `GiaiTrinhCa_Scheduler`:**
   - Trigger: Lặp lại mỗi **1 phút** vô thời hạn (bắt đầu lúc khởi động hệ thống).
   - Action: `wscript.exe "C:\xampp\giaitrinh-ops\scripts\run-hidden.vbs" "C:\xampp\giaitrinh-ops\scripts\run-scheduler.bat"`
   - Nội dung `run-scheduler.bat`:
     ```bat
     @echo off
     C:\xampp\php\php.exe C:\xampp\htdocs\giaitrinh-chamcong\artisan schedule:run >> C:\xampp\htdocs\giaitrinh-chamcong\storage\logs\scheduler.log 2>&1
     ```
2. **Task 2 — `GiaiTrinhCa_QueueWorker`:**
   - Trigger: Lặp lại mỗi **1 phút** vô thời hạn (cấu hình: *"If the task is already running: Do not start a new instance"*).
   - Action: `wscript.exe "C:\xampp\giaitrinh-ops\scripts\run-hidden.vbs" "C:\xampp\giaitrinh-ops\scripts\run-queue.bat"`
   - Nội dung `run-queue.bat`:
     ```bat
     @echo off
     C:\xampp\php\php.exe C:\xampp\htdocs\giaitrinh-chamcong\artisan queue:work database --stop-when-empty --max-time=50 --tries=3 --timeout=180 >> C:\xampp\htdocs\giaitrinh-chamcong\storage\logs\queue.log 2>&1
     ```
3. **Task 3 — `GiaiTrinhCa_DailyBackup`:**
   - Trigger: Hằng ngày lúc `02:00`.
   - Action: chạy `C:\xampp\giaitrinh-ops\scripts\backup-db.bat` (dump DB `giaitrinh_chamcong` giữ 30 ngày + robocopy `storage\app\private` sang thư mục backup/NAS nằm ngoài `htdocs`).

---

## 7. Quy trình cập nhật từng giai đoạn (Copy-Deploy chuẩn)

Mỗi giai đoạn kết thúc, đội phát triển đóng gói thư mục sạch `releases/v0.x.0/` (đã gồm `vendor/` production, file `.htaccess` bảo vệ gốc, KHÔNG có `.env`, `.git`, `node_modules`, `tests/`).

Các bước cập nhật trên máy chủ:
1. **Sao lưu trước khi nâng cấp:**
   - Chạy `C:\xampp\giaitrinh-ops\scripts\backup-db.bat` để xuất file dump SQL `giaitrinh_chamcong_YYYYMMDD_HHMM.sql`.
   - Copy thư mục `C:\xampp\htdocs\giaitrinh-chamcong\` hiện tại (trừ `storage\app\private` lớn) sang `C:\xampp\giaitrinh-ops\backups\releases_prev\v0.(x-1).0\`.
2. **Bật chế độ bảo trì (chỉ ảnh hưởng website mới):**
   ```bat
   C:\xampp\php\php.exe C:\xampp\htdocs\giaitrinh-chamcong\artisan down
   ```
3. **Copy mã nguồn mới:**
   - Copy nội dung `releases/v0.x.0/` ghi đè vào `C:\xampp\htdocs\giaitrinh-chamcong\` (**GIỮ NGUYÊN** file `.env` và thư mục `storage\app\private\`).
4. **Cập nhật database & cache:**
   ```bat
   cd /d C:\xampp\htdocs\giaitrinh-chamcong
   C:\xampp\php\php.exe artisan migrate --force
   C:\xampp\php\php.exe artisan optimize:clear
   C:\xampp\php\php.exe artisan config:cache
   C:\xampp\php\php.exe artisan route:cache
   C:\xampp\php\php.exe artisan view:cache
   ```
5. **Tắt chế độ bảo trì & kiểm tra:**
   ```bat
   C:\xampp\php\php.exe C:\xampp\htdocs\giaitrinh-chamcong\artisan up
   ```
6. **Kiểm tra chéo bảo mật & IC Checklist:**
   - Truy cập website mới và kiểm tra thử URL `/.env` phải trả về `403/404`.
   - Truy cập lại website `iccheck` để chắc chắn không bị ảnh hưởng.

---

## 8. Quy trình Rollback khi gặp sự cố

1. Chạy `C:\xampp\php\php.exe C:\xampp\htdocs\giaitrinh-chamcong\artisan down`.
2. Khôi phục mã nguồn từ `C:\xampp\giaitrinh-ops\backups\releases_prev\v0.(x-1).0\` vào `C:\xampp\htdocs\giaitrinh-chamcong\` (giữ nguyên `.env` và `storage\app\private`).
3. Nếu bản cập nhật có thay đổi database gây lỗi, khôi phục file dump SQL vừa tạo trước khi nâng cấp:
   ```bat
   C:\xampp\mysql\bin\mysql.exe -u giaitrinh_app -p giaitrinh_chamcong < C:\xampp\giaitrinh-ops\backups\db\giaitrinh_chamcong_YYYYMMDD_HHMM.sql
   ```
4. Chạy `php artisan optimize:clear` và `php artisan up`.
5. Xác nhận website mới hoạt động lại bình thường ở phiên bản cũ.

---

## 9. Chạy thử trên máy phát triển (`localhost:6600`) & Triển khai từ GitHub

### 9.1. Chạy thử nhanh tại `http://localhost:6600`
- Nhấp đúp [start-local.bat](file:///D:/giaitrinh-chamcong/start-local.bat) tại thư mục gốc dự án (`D:\giaitrinh-chamcong\`).
  - Kiểm tra trước xem cổng `6600` có bị xung đột không, sau đó khởi chạy `php artisan serve --host=127.0.0.1 --port=6600` và mở trình duyệt `http://localhost:6600`.
- Khi cần test Queue Worker local (import Excel / gửi email), chạy thêm [start-local-worker.bat](file:///D:/giaitrinh-chamcong/start-local-worker.bat).

### 9.2. Triển khai & cập nhật từ GitHub bằng 2 file BAT an toàn
- **[DEPLOY_FULL.bat](file:///D:/giaitrinh-chamcong/DEPLOY_FULL.bat):** Tải toàn bộ mã nguồn từ `https://github.com/quangminh1406/giaitrinh-chamcong.git` vào đúng thư mục chứa file BAT; clone vào thư mục tạm trước, tự sao lưu `.env` và bảo vệ `storage\app\private\`, `storage\logs\`, `vendor\`, dữ liệu cục bộ; **không xóa thư mục gốc** và **không tự chạy migration**.
- **[DEPLOY_UPDATE.bat](file:///D:/giaitrinh-chamcong/DEPLOY_UPDATE.bat):** Chỉ tải các thay đổi mới nhất (`git fetch` + `git pull --ff-only`); kiểm tra & cảnh báo nếu có file tracked bị sửa cục bộ, tự sao lưu `.env`, hiển thị danh sách file thay đổi, cảnh báo nếu có migration mới (để quản trị viên chủ động backup DB rồi chạy tay), ghi đầy đủ log trong `deploy_logs\`.

### 9.3. Đẩy mã nguồn lên GitHub
- Repository: `https://github.com/quangminh1406/giaitrinh-chamcong.git`
- File `.gitignore` đã cấu hình chặn tuyệt đối `.env`, `vendor/`, `releases/`, `deploy_logs/`, `server-env-report.txt` và file Excel thật.
- Có thể chạy nhanh [scripts/git-push.bat](file:///D:/giaitrinh-chamcong/scripts/git-push.bat) hoặc chạy các lệnh Git thủ công trong `README.md`.
