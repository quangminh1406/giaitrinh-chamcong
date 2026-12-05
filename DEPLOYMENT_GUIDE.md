# HƯỚNG DẪN TRIỂN KHAI CHÍNH THỨC LÊN MÁY CHỦ (DEPLOYMENT GUIDE)

**Dự án:** Website Quản lý và Giải trình Ca làm việc (`v1.0.1`)  
**Hạ tầng đích:** Windows Server 2016 + XAMPP (Apache + PHP + MySQL/MariaDB)  
**Thư mục cài đặt dự kiến:** `C:\xampp\htdocs\giaitrinh_chamcong\`  
**Database riêng:** `giaitrinh_chamcong` (trên MySQL Server sẵn có trong XAMPP)  
**Repository GitHub:** `https://github.com/quangminh1406/giaitrinh-chamcong.git`

> **NGUYÊN TẮC AN TOÀN BẮT BUỘC:**
> 1. Tuyệt đối **không sửa, không ghi đè, không xóa** source code và database của **IC Checklist** và **eContract**.
> 2. Không nâng cấp/cài lại XAMPP, không đổi port đang phục vụ các website hiện hữu.
> 3. **Không copy file `.env` từ máy local lên server**; không dùng tài khoản MySQL `root` cho ứng dụng production.
> 4. Mọi chỉnh sửa file cấu hình Apache (`httpd.conf`, `httpd-vhosts.conf`) đều phải **sao lưu trước** và chạy `httpd.exe -t` đạt `Syntax OK` mới được khởi động lại Apache.

---

## PHẦN A — TÓM TẮT RÀ SOÁT KỸ THUẬT & KHÁC BIỆT LOCAL ↔ SERVER

### A.1. Yêu cầu hệ thống đã rà soát từ mã nguồn (`v1.0.1`)
- **Framework:** Laravel `12.75.0` + Livewire `3.8` + PhpSpreadsheet `2.4` + BaconQrCode `3.1` + Bootstrap `5.3.3` (100% tài nguyên tĩnh lưu cục bộ trong `public/`, không phụ thuộc CDN ngoài).
- **PHP bắt buộc:** **`PHP >= 8.2.0`** (đã kiểm thử ổn định trên PHP `8.2.4` XAMPP Win64).
- **PHP Extensions bắt buộc (22 extensions):** `pdo_mysql`, `zip`, `gd`, `exif`, `fileinfo`, `dom`, `xml`, `xmlreader`, `xmlwriter`, `simplexml`, `libxml`, `mbstring`, `openssl`, `ctype`, `filter`, `hash`, `iconv`, `json`, `pcre`, `session`, `tokenizer`, `zlib`.
- **Cơ sở dữ liệu:** Tương thích **100%** với cả **Oracle MySQL (5.7 / 8.0 / 8.4)** và **MariaDB XAMPP (10.3 / 10.4+)**, bắt buộc engine **`InnoDB`**, charset **`utf8mb4_unicode_ci`**.
- **Apache Modules cần có:** `mod_rewrite`, `mod_headers` (và `mod_ssl` / Reverse Proxy nếu chạy HTTPS).
- **Bộ file triển khai sẵn có:**
  - Gói cài đặt đầy đủ (đã kèm sẵn `vendor/`, không cần Composer/Node.js trên server): `releases\v1.0.0\giaitrinh-chamcong\`
  - File cấu trúc CSDL sạch: `database\schema.sql` (25 bảng, 25 khóa ngoại, 115 cột index, 8 cấu hình mặc định, 17 mã ca chuẩn, 10 bản ghi `migrations`; **0 lệnh `DROP`/`DELETE`, 0 tài khoản/mật khẩu**).
  - File mẫu môi trường: `.env.example`
  - Bộ script BAT vận hành không phụ thuộc đường dẫn cứng:
    - `scripts\check-server-env.bat` (kiểm tra môi trường chỉ đọc)
    - `scripts\server-health-check.bat` (kiểm tra sức khỏe sau cài đặt chỉ đọc)
    - `scripts\server-optimize-cache.bat` (tạo cache production an toàn)
    - `scripts\server-run-scheduler.bat` & `scripts\server-run-queue.bat` (cho Windows Task Scheduler)
    - `scripts\backup-system.bat` & `scripts\restore-drill.bat` (sao lưu riêng & diễn tập khôi phục)
    - `DEPLOY_FULL.bat` & `DEPLOY_UPDATE.bat` (kéo/cập nhật mã nguồn an toàn từ GitHub)

### A.2. Khác biệt chính giữa máy Local và Server Production

| Hạng mục | Máy Local (đã kiểm thử) | Máy chủ Production (Windows Server 2016) |
|---|---|---|
| `APP_ENV` / `APP_DEBUG` | `local` / `true` | **`production` / `false`** (bắt buộc) |
| `APP_URL` | `http://localhost:6600` | Tên miền HTTPS hoặc `http://<IP_SERVER>:<PORT_RIENG>` |
| Tài khoản MySQL | `root` (chỉ dùng local) | **User riêng `giaitrinh_app`** chỉ có quyền trên `giaitrinh_chamcong.*` |
| `SESSION_COOKIE` | `giaitrinh_local_session` | `giaitrinh_session` (tách biệt cookie với IC Checklist) |
| `SESSION_SECURE_COOKIE` | `false` | **`true`** (nếu chạy HTTPS) / `false` (nếu tạm chạy HTTP nội bộ) |
| `SHIFT_REQUIRE_2FA_ADMIN_HR` | `false` | **`true`** (bắt buộc 2FA cho Admin & HR theo `PLAN.md`) |
| `MAIL_MAILER` | `log` | **`smtp`** (cấu hình SMTP nội bộ công ty) |
| Web Server | `php artisan serve` cổng `6600` | **Apache trong XAMPP** (VirtualHost riêng, trỏ `DocumentRoot` vào `\public`) |
| Queue & Scheduler | Chạy tay / đồng bộ | **Windows Task Scheduler** chạy tự động mỗi 1 phút |
| Camera & PWA | Hoạt động trên `localhost` | **Bắt buộc HTTPS** để trình duyệt điện thoại mở Camera & cài PWA |

---

## PHẦN B — HƯỚNG DẪN TRIỂN KHAI TỪNG BƯỚC (12 BƯỚC)

> Mở **PowerShell hoặc Command Prompt với quyền Administrator** trên máy chủ Windows Server 2016 để thực hiện tuần tự các bước dưới đây.

---

### BƯỚC 1: Sao lưu toàn bộ cấu hình, source code & database hiện có trên server

**Mục tiêu:** Bảo vệ tuyệt đối IC Checklist, eContract và cấu hình XAMPP trước khi thực hiện bất kỳ thao tác nào.

1. Tạo thư mục sao lưu trước triển khai:
   ```powershell
   $stamp = Get-Date -Format "yyyyMMdd_HHmm"
   $preDir = "C:\xampp\pre_deploy_backup_$stamp"
   New-Item -ItemType Directory -Path "$preDir\apache_conf","$preDir\php_conf","$preDir\mysql_conf","$preDir\db" -Force | Out-Null
   ```
2. Sao lưu các file cấu hình XAMPP quan trọng:
   ```powershell
   Copy-Item "C:\xampp\apache\conf\httpd.conf" "$preDir\apache_conf\" -Force
   Copy-Item "C:\xampp\apache\conf\extra\httpd-vhosts.conf" "$preDir\apache_conf\" -Force
   Copy-Item "C:\xampp\php\php.ini" "$preDir\php_conf\" -Force
   Copy-Item "C:\xampp\mysql\bin\my.ini" "$preDir\mysql_conf\" -Force
   ```
3. Sao lưu toàn bộ database hiện có (IC Checklist, eContract...) bằng `mysqldump` (nhập mật khẩu `root` khi được hỏi — **không gõ mật khẩu trực tiếp trong lệnh**):
   ```bat
   C:\xampp\mysql\bin\mysqldump.exe -h 127.0.0.1 -u root -p --all-databases --single-transaction --routines --triggers > C:\xampp\pre_deploy_backup_ALL_DB.sql
   ```
4. (Khuyến nghị) Nén hoặc copy dự phòng thư mục source của IC Checklist sang ổ đĩa khác / NAS.

**Kiểm tra kết quả:**
- Thư mục `C:\xampp\pre_deploy_backup_YYYYMMDD_HHmm\` có đủ 4 file cấu hình và file `.sql` có dung lượng > 0 KB.

---

### BƯỚC 2: Kiểm tra môi trường XAMPP trên server (Chỉ đọc)

1. Copy 2 file `scripts\check-server-env.ps1` và `scripts\check-server-env.bat` lên server (ví dụ vào `C:\Temp\`).
2. Nhấp đúp `check-server-env.bat` hoặc chạy:
   ```bat
   powershell -NoProfile -ExecutionPolicy Bypass -File C:\Temp\check-server-env.ps1 -OutputFile C:\Temp\server-env-report.txt
   ```
3. Mở file `C:\Temp\server-env-report.txt` và đối chiếu **4 điều kiện tiên quyết**:
   - **PHP Version:** Phải là **`PHP >= 8.2.0`**. *(Nếu server đang chạy PHP 7.x hoặc 8.0/8.1, **DỪNG LẠI** và gửi báo cáo `server-env-report.txt` để đánh giá phương án chạy PHP 8.2 độc lập qua FastCGI mà không ảnh hưởng IC Checklist!)*
   - **PHP Extensions:** Không có dòng `[THIEU]` nào trong danh sách bắt buộc (`pdo_mysql`, `zip`, `gd`, `exif`, `fileinfo`, `dom`, `xml`, `mbstring`, `openssl`...).
   - **Apache Modules:** Có `rewrite_module` và `headers_module`.
   - **MySQL/MariaDB:** Ghi nhận phiên bản (`mysqld --version`), cổng đang lắng nghe (thường `3306`) và các cổng web đang mở (để chọn port/domain không trùng IC Checklist & eContract).

**Kiểm tra kết quả:**
- Báo cáo `server-env-report.txt` xác nhận PHP ≥ 8.2, MySQL đang chạy và không xung đột cổng/thư mục.

---

### BƯỚC 3: Đưa source code vào thư mục riêng `C:\xampp\htdocs\giaitrinh_chamcong\`

Chọn **1 trong 2 cách** sau (tuyệt đối không chạm vào các thư mục khác trong `C:\xampp\htdocs\`):

#### Cách A (Khuyến nghị cho lần cài đặt đầu tiên — KHÔNG cần cài Composer trên server)
1. Từ máy local đã kiểm thử, copy toàn bộ nội dung bên trong thư mục:
   `D:\giaitrinh-chamcong\releases\v1.0.0\giaitrinh-chamcong\`
   lên máy chủ vào thư mục mới:
   **`C:\xampp\htdocs\giaitrinh_chamcong\`**
2. Gói này đã bao gồm sẵn `vendor/`, `database\schema.sql`, `.env.example`, `scripts\` và **đã loại bỏ sạch `.env` local, `database.sqlite`, dữ liệu mẫu cục bộ**.

#### Cách B (Kéo trực tiếp từ GitHub bằng `DEPLOY_FULL.bat`)
1. Tạo thư mục `C:\xampp\htdocs\giaitrinh_chamcong\`, copy file `DEPLOY_FULL.bat` vào đó và chạy với quyền Administrator.
2. **Lưu ý quan trọng khi dùng Cách B:** Vì `vendor/` nằm trong `.gitignore` (không lưu trên GitHub), sau khi `DEPLOY_FULL.bat` tải code xong, bạn cần thực hiện 1 trong 2 việc:
   - **Hoặc** copy thư mục `vendor\` từ `releases\v1.0.0\giaitrinh-chamcong\vendor\` vào `C:\xampp\htdocs\giaitrinh_chamcong\vendor\` (nhanh, không cần cài Composer trên server).
   - **Hoặc** nếu server đã cài Composer, chạy tại `C:\xampp\htdocs\giaitrinh_chamcong\`:
     ```bat
     composer install --no-dev --no-interaction
     ```

**Kiểm tra kết quả:**
- Tồn tại đầy đủ các đường dẫn:
  - `C:\xampp\htdocs\giaitrinh_chamcong\public\index.php`
  - `C:\xampp\htdocs\giaitrinh_chamcong\vendor\autoload.php`
  - `C:\xampp\htdocs\giaitrinh_chamcong\database\schema.sql`
  - `C:\xampp\htdocs\giaitrinh_chamcong\.env.example`
- **KHÔNG** tồn tại file `.env` copy từ máy local.

---

### BƯỚC 4: Kiểm tra Dependency & PHP Extensions

Chạy lệnh kiểm tra nhanh bằng PHP của XAMPP:
```bat
C:\xampp\php\php.exe -v
C:\xampp\php\php.exe -m
```
Kiểm tra các thông số khuyến nghị trong `C:\xampp\php\php.ini` (chỉ đọc trước, **chỉ điều chỉnh nếu thiếu extension hoặc quá thấp và đã đánh giá không ảnh hưởng IC Checklist**):
- Các extension phải được bỏ dấu `;`: `extension=pdo_mysql`, `extension=gd`, `extension=exif`, `extension=fileinfo`, `extension=zip`, `extension=mbstring`, `extension=openssl`.
- Ngưỡng khuyến nghị cho upload file Excel (~20MB) và xử lý ảnh:
  - `memory_limit = 256M` (hoặc ≥ 128M)
  - `upload_max_filesize = 25M`
  - `post_max_size = 30M`
  - `max_execution_time = 120`

*(Nếu bạn có thay đổi `php.ini`, chỉ restart Apache sau khi hoàn tất Bước 8.)*

**Kiểm tra kết quả:**
- `php -m` hiển thị đủ `pdo_mysql`, `gd`, `exif`, `fileinfo`, `zip`, `dom`, `xml`, `mbstring`, `openssl`.

---

### BƯỚC 5: Tạo Database riêng `giaitrinh_chamcong` và User MySQL riêng

**Bắt buộc:** Tạo tài khoản riêng `giaitrinh_app` chỉ có quyền trên `giaitrinh_chamcong.*`, **tuyệt đối không dùng tài khoản `root` hoặc user DB của IC Checklist**.

1. Mở **phpMyAdmin** (tab **SQL**) hoặc kết nối bằng `mysql.exe` (nhập mật khẩu `root` khi được hỏi):
   ```bat
   C:\xampp\mysql\bin\mysql.exe -h 127.0.0.1 -P 3306 -u root -p
   ```
2. Chạy đoạn SQL sau (thay `<MAT_KHAU_MANH_RIENG>` bằng mật khẩu mạnh ≥ 16 ký tự gồm chữ hoa, chữ thường, số, ký tự đặc biệt — **lưu mật khẩu này riêng trong trình quản lý mật khẩu nội bộ, không ghi lên GitHub**):
   ```sql
   CREATE DATABASE IF NOT EXISTS `giaitrinh_chamcong`
     CHARACTER SET utf8mb4
     COLLATE utf8mb4_unicode_ci;

   CREATE USER IF NOT EXISTS 'giaitrinh_app'@'127.0.0.1' IDENTIFIED BY '<MAT_KHAU_MANH_RIENG>';
   CREATE USER IF NOT EXISTS 'giaitrinh_app'@'localhost' IDENTIFIED BY '<MAT_KHAU_MANH_RIENG>';

   GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, DROP, REFERENCES
     ON `giaitrinh_chamcong`.* TO 'giaitrinh_app'@'127.0.0.1';
   GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, DROP, REFERENCES
     ON `giaitrinh_chamcong`.* TO 'giaitrinh_app'@'localhost';

   FLUSH PRIVILEGES;
   ```

**Kiểm tra kết quả (xác nhận cách ly tuyệt đối với IC Checklist):**
```bat
C:\xampp\mysql\bin\mysql.exe -h 127.0.0.1 -P 3306 -u giaitrinh_app -p -e "SHOW DATABASES; SHOW GRANTS;"
```
- Danh sách `SHOW DATABASES` **chỉ thấy `giaitrinh_chamcong` và `information_schema`** (KHÔNG nhìn thấy database của IC Checklist hay eContract).

---

### BƯỚC 6: Import cấu trúc Database từ `database/schema.sql`

Chọn **1 trong 2 cách**:

#### Cách 1: Import bằng MySQL Command Line (Khuyến nghị — nhanh & chuẩn UTF-8)
```bat
C:\xampp\mysql\bin\mysql.exe -h 127.0.0.1 -P 3306 -u giaitrinh_app -p --default-character-set=utf8mb4 giaitrinh_chamcong < C:\xampp\htdocs\giaitrinh_chamcong\database\schema.sql
```

#### Cách 2: Import bằng phpMyAdmin
1. Đăng nhập phpMyAdmin → chọn database **`giaitrinh_chamcong`** ở cột bên trái (chú ý chọn đúng database này!).
2. Chọn tab **Import** → chọn tệp `C:\xampp\htdocs\giaitrinh_chamcong\database\schema.sql`.
3. Character set: **`utf8mb4`** → nhấn **Go / Import**.

**Kiểm tra kết quả:**
```bat
C:\xampp\mysql\bin\mysql.exe -h 127.0.0.1 -P 3306 -u giaitrinh_app -p giaitrinh_chamcong -e "SELECT COUNT(*) AS tables_cnt FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA='giaitrinh_chamcong'; SELECT COUNT(*) AS fk_cnt FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA='giaitrinh_chamcong' AND CONSTRAINT_TYPE='FOREIGN KEY'; SELECT COUNT(*) AS settings_cnt FROM settings; SELECT COUNT(*) AS shift_codes_cnt FROM shift_codes; SELECT COUNT(*) AS migrations_cnt FROM migrations; SELECT COUNT(*) AS users_cnt FROM users;"
```
Kết quả chuẩn bắt buộc phải khớp:
- `tables_cnt = 25`
- `fk_cnt = 25`
- `settings_cnt = 8`
- `shift_codes_cnt = 17`
- `migrations_cnt = 10`
- `users_cnt = 0` (chưa có tài khoản mẫu; sẽ tạo tài khoản Admin riêng ở Bước 10)

---

### BƯỚC 7: Tạo và cấu hình file `.env` Production

1. Tạo `.env` mới từ `.env.example` (**tuyệt đối không copy `.env` từ máy local**):
   ```bat
   cd /d C:\xampp\htdocs\giaitrinh_chamcong
   copy .env.example .env
   ```
2. Mở `C:\xampp\htdocs\giaitrinh_chamcong\.env` bằng Notepad++ / Notepad và điền đúng thông số máy chủ:
   ```ini
   APP_NAME="Quản lý & Giải trình Ca làm việc"
   APP_ENV=production
   APP_KEY=
   APP_DEBUG=false
   APP_URL=https://giaitrinh.tencongty.vn
   APP_TIMEZONE=Asia/Ho_Chi_Minh

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=giaitrinh_chamcong
   DB_USERNAME=giaitrinh_app
   DB_PASSWORD=<MAT_KHAU_MANH_RIENG_CUA_BUOC_5>
   DB_CHARSET=utf8mb4
   DB_COLLATION=utf8mb4_unicode_ci

   SESSION_DRIVER=database
   SESSION_LIFETIME=120
   SESSION_COOKIE=giaitrinh_session
   SESSION_SECURE_COOKIE=true
   SESSION_HTTP_ONLY=true
   SESSION_SAME_SITE=lax

   QUEUE_CONNECTION=database
   CACHE_STORE=database
   CACHE_PREFIX=giaitrinh_

   MAIL_MAILER=smtp
   MAIL_HOST=<SMTP_HOST_CONG_TY>
   MAIL_PORT=587
   MAIL_USERNAME=<SMTP_USER>
   MAIL_PASSWORD=<SMTP_PASS>
   MAIL_ENCRYPTION=tls
   MAIL_FROM_ADDRESS="no-reply@tencongty.vn"
   MAIL_FROM_NAME="${APP_NAME}"

   SHIFT_REQUIRE_2FA_ADMIN_HR=true
   SHIFT_DEFAULT_DEADLINE_DAYS=3
   SHIFT_SESSION_IDLE_MINUTES=60
   SHIFT_MAX_EXCEL_UPLOAD_MB=20
   SHIFT_MAX_EVIDENCE_FILES=5
   SHIFT_MAX_EVIDENCE_MB=5
   SHIFT_EVIDENCE_RETENTION_MONTHS=18
   ```
   > **Lưu ý:**
   > - Nếu giai đoạn đầu chạy thử qua HTTP nội bộ (chưa gắn HTTPS), tạm đặt `APP_URL=http://<IP_HOAC_DOMAIN>:<PORT>` và `SESSION_SECURE_COOKIE=false` (khi lên HTTPS đổi ngay về `true` để bật Camera & PWA trên điện thoại).
   > - Nếu máy chủ là XAMPP MariaDB 10.4+, giữ `DB_CONNECTION=mysql` (hoạt động ổn định đã kiểm chứng trên MariaDB 10.4.28) hoặc đặt `DB_CONNECTION=mariadb` đều tương thích 100%.

3. Sinh khóa mã hóa `APP_KEY` duy nhất cho server:
   ```bat
   cd /d C:\xampp\htdocs\giaitrinh_chamcong
   C:\xampp\php\php.exe artisan key:generate --force
   ```

**Kiểm tra kết quả:**
- Trong `.env`, dòng `APP_KEY=base64:...` đã được điền giá trị ngẫu nhiên; `APP_ENV=production`; `APP_DEBUG=false`.

---

### BƯỚC 8: Cấu hình Apache VirtualHost / Port hoặc Domain riêng (Không xung đột IC Checklist & eContract)

> **Cảnh báo:** Trước khi chỉnh sửa, kiểm tra các cổng đang mở từ báo cáo Bước 2 (`server-env-report.txt`) và xác nhận **không thay đổi bất kỳ `<VirtualHost>` hiện có nào của IC Checklist hay eContract**. Chỉ **thêm mới** một khối `<VirtualHost>` ở cuối file `C:\xampp\apache\conf\extra\httpd-vhosts.conf`.

Chọn **1 trong 2 phương án** phù hợp hạ tầng của bạn:

#### Phương án 1 (Khuyến nghị cho Go-live — Chạy theo tên miền riêng + Reverse Proxy HTTPS)
Dùng khi có tên miền riêng (VD: `giaitrinh.tencongty.vn`) trỏ về máy chủ (và nếu có Reverse Proxy SSL như Nginx/IIS/Cloudflare Tunnel đứng trước thì proxy vào cổng nội bộ hoặc cổng 80 theo `ServerName`):

Thêm vào **cuối** `C:\xampp\apache\conf\extra\httpd-vhosts.conf`:
```apache
<VirtualHost *:80>
    ServerName giaitrinh.tencongty.vn
    DocumentRoot "C:/xampp/htdocs/giaitrinh_chamcong/public"

    <Directory "C:/xampp/htdocs/giaitrinh_chamcong/public">
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>

    ErrorLog "logs/giaitrinh-error.log"
    CustomLog "logs/giaitrinh-access.log" combined
</VirtualHost>
```
*(Nếu trên máy chủ hiện chưa có `<VirtualHost *:80>` cho IC Checklist mà đang dùng `DocumentRoot` mặc định trong `httpd.conf`, hãy đảm bảo giữ lại một khối `<VirtualHost *:80>` đầu tiên làm default cho `C:/xampp/htdocs` trước khi thêm VirtualHost theo `ServerName` — hoặc chọn **Phương án 2** bên dưới để 100% không chạm tới cổng 80 hiện hữu!)*

#### Phương án 2 (An toàn tuyệt đối 0% rủi ro chạm cổng 80/443 của IC Checklist — Chạy trên Port riêng, VD: `6600`)
1. Kiểm tra cổng `6600` chưa bị dịch vụ nào chiếm trên server:
   ```powershell
   Get-NetTCPConnection -LocalPort 6600 -State Listen -ErrorAction SilentlyContinue
   ```
   *(Phải trả về rỗng. Nếu đã có tiến trình dùng `6600`, chọn port trống khác như `6680` hoặc `8090`.)*
2. Thêm **1 dòng** `Listen 6600` (không xóa dòng `Listen 80` cũ!) vào `C:\xampp\apache\conf\httpd.conf`.
3. Đảm bảo trong `C:\xampp\apache\conf\httpd.conf`, dòng `Include conf/extra/httpd-vhosts.conf` không bị comment (`#`).
4. Thêm vào **cuối** `C:\xampp\apache\conf\extra\httpd-vhosts.conf`:
   ```apache
   <VirtualHost *:6600>
       DocumentRoot "C:/xampp/htdocs/giaitrinh_chamcong/public"

       <Directory "C:/xampp/htdocs/giaitrinh_chamcong/public">
           Options -Indexes +FollowSymLinks
           AllowOverride All
           Require all granted
       </Directory>

       ErrorLog "logs/giaitrinh-error.log"
       CustomLog "logs/giaitrinh-access.log" combined
   </VirtualHost>
   ```
5. Mở cổng `6600` trong Windows Firewall (chỉ mở cho mạng nội bộ hoặc theo chính sách Reverse Proxy của công ty):
   ```powershell
   New-NetFirewallRule -DisplayName "Allow Giaitrinh Chamcong TCP 6600" -Direction Inbound -Protocol TCP -LocalPort 6600 -Action Allow
   ```

#### Kiểm tra cú pháp Apache TRƯỚC KHI khởi động lại (BẮT BUỘC)
```bat
C:\xampp\apache\bin\httpd.exe -t
C:\xampp\apache\bin\httpd.exe -S
```
- Chỉ khi kết quả hiện **`Syntax OK`** mới thực hiện reload/restart Apache! Nếu báo lỗi cú pháp, phục hồi ngay 2 file từ thư mục backup Bước 1.

---

### BƯỚC 9: Thiết lập quyền truy cập thư mục & Bảo vệ file nhạy cảm

1. Đảm bảo tạo đủ các thư mục lưu trữ nội bộ (nằm **ngoài `public/`**):
   ```powershell
   $root = "C:\xampp\htdocs\giaitrinh_chamcong"
   $dirs = @(
       "$root\storage\app\private\excel_originals",
       "$root\storage\app\private\excel_exports",
       "$root\storage\app\private\evidence",
       "$root\storage\framework\cache\data",
       "$root\storage\framework\sessions",
       "$root\storage\framework\views",
       "$root\storage\logs",
       "$root\bootstrap\cache"
   )
   foreach ($d in $dirs) { New-Item -ItemType Directory -Path $d -Force | Out-Null }
   ```
2. Cấp quyền ghi (`Modify`) cho tài khoản chạy dịch vụ Apache (thường là `SYSTEM` / `IUSR` / `NETWORK SERVICE` hoặc tài khoản dịch vụ XAMPP) **chỉ trên 2 thư mục `storage` và `bootstrap\cache`**:
   ```bat
   icacls "C:\xampp\htdocs\giaitrinh_chamcong\storage" /grant "SYSTEM:(OI)(CI)M" "NETWORK SERVICE:(OI)(CI)M" "Administrators:(OI)(CI)F" /T /C
   icacls "C:\xampp\htdocs\giaitrinh_chamcong\bootstrap\cache" /grant "SYSTEM:(OI)(CI)M" "NETWORK SERVICE:(OI)(CI)M" "Administrators:(OI)(CI)F" /T /C
   ```
3. Bảo vệ file `.env` (chỉ Administrator và tài khoản chạy dịch vụ Apache được đọc):
   ```bat
   icacls "C:\xampp\htdocs\giaitrinh_chamcong\.env" /inheritance:r /grant:r "Administrators:F" "SYSTEM:R" "NETWORK SERVICE:R"
   ```

**Kiểm tra kết quả:**
- Sau Bước 10, thử mở trình duyệt truy cập `http(s)://<URL_WEB>/.env` và `http(s)://<URL_WEB>/storage/logs/laravel.log` → **bắt buộc trả về `403 Forbidden` hoặc `404 Not Found`** (tuyệt đối không hiển thị nội dung!).

---

### BƯỚC 10: Khởi động dịch vụ, Tối ưu cache, Tạo Admin & Thiết lập Task Scheduler

1. **Khởi động lại Apache** (qua XAMPP Control Panel hoặc `Restart-Service Apache2.4` — mất ~2 giây; kiểm tra ngay IC Checklist & eContract vẫn truy cập bình thường!).
2. **Tối ưu cache Laravel production:**
   ```bat
   C:\xampp\htdocs\giaitrinh_chamcong\scripts\server-optimize-cache.bat
   ```
3. **Tạo tài khoản Admin đầu tiên** (vì `schema.sql` cố tình không chứa tài khoản mặc định):
   ```bat
   cd /d C:\xampp\htdocs\giaitrinh_chamcong
   C:\xampp\php\php.exe artisan db:seed --class=AdminSeeder --force
   ```
   > Tài khoản tạo ra ban đầu là `admin` (`admin@company.local`) / `Admin@123456`. **BẮT BUỘC đăng nhập ngay ở Bước 11 để đổi mật khẩu mạnh và bật 2FA!**
4. **Chạy kiểm tra sức khỏe hệ thống tự động:**
   ```bat
   C:\xampp\htdocs\giaitrinh_chamcong\scripts\server-health-check.bat
   ```
   Kết quả phải đạt: **`>>> KET QUA: HE THONG SAN SANG VAN HANH (0 LOI)!`**
5. **Thiết lập 3 tác vụ nền trong Windows Task Scheduler** (chạy ẩn bằng `wscript.exe` không bật cửa sổ đen; chạy với tài khoản `SYSTEM`, tick *Run whether user is logged on or not*):

   | Tên Task | Lịch chạy (Trigger) | Action (Program / Arguments) |
   |---|---|---|
   | `GiaitrinhCa_Scheduler` | Lặp lại mỗi **1 phút**, vô hạn | Program: `wscript.exe`<br>Args: `"C:\xampp\htdocs\giaitrinh_chamcong\scripts\windows-ops\run-hidden.vbs" "C:\xampp\htdocs\giaitrinh_chamcong\scripts\server-run-scheduler.bat"` |
   | `GiaitrinhCa_QueueWorker` | Lặp lại mỗi **1 phút**, vô hạn (đặt *Do not start a new instance if already running*) | Program: `wscript.exe`<br>Args: `"C:\xampp\htdocs\giaitrinh_chamcong\scripts\windows-ops\run-hidden.vbs" "C:\xampp\htdocs\giaitrinh_chamcong\scripts\server-run-queue.bat"` |
   | `GiaitrinhCa_DailyBackup` | Hằng ngày lúc **02:00 sáng** | Program: `C:\xampp\htdocs\giaitrinh_chamcong\scripts\backup-system.bat`<br>Args (nếu có NAS): `-OffsiteDir "\\NAS\Backups\giaitrinh"` |

**Kiểm tra kết quả:**
- Chạy thử bằng tay từng Task trong Task Scheduler → kiểm tra log xuất hiện trong `storage\logs\scheduler.log`, `storage\logs\queue.log` và gói sao lưu tạo thành công trong `backups\`.

---

### BƯỚC 11: Kiểm tra toàn diện website & xác nhận không ảnh hưởng hệ thống cũ

Thực hiện checklist sau ngay trên trình duyệt (tham khảo chi tiết tại [docs/PILOT_UAT_CHECKLIST.md](file:///D:/giaitrinh-chamcong/docs/PILOT_UAT_CHECKLIST.md)):

1. **Kiểm tra hệ thống đang vận hành (ƯU TIÊN SỐ 1):**
   - [ ] Truy cập **IC Checklist** → đăng nhập, xem dữ liệu, thao tác bình thường 100%.
   - [ ] Truy cập **eContract** → hoạt động bình thường 100%.
2. **Kiểm tra bảo mật cơ bản của website mới:**
   - [ ] Truy cập `<URL_WEB>/.env` → nhận `403` hoặc `404`.
   - [ ] Mở DevTools → Network → kiểm tra Response Headers có `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `Content-Security-Policy`.
   - [ ] Truy cập `<URL_WEB>/manifest.json` và `<URL_WEB>/sw.js` → trả về `HTTP 200`.
3. **Kiểm tra đăng nhập, 2FA & phân quyền:**
   - [ ] Đăng nhập `admin` → **đổi mật khẩu mạnh mới** → quét mã QR bật **2FA** bằng Google/Microsoft Authenticator.
   - [ ] Vào **Giám sát hệ thống** (`/admin/system-health`) → xác nhận `DB: mysql`, `APP_DEBUG=false`, dung lượng đĩa, `failed_jobs = 0`.
   - [ ] Tạo 1 tài khoản **HR** và 2 tài khoản **Nhà hàng** (gán nhà hàng khác nhau) → đăng nhập Nhà hàng A thử đổi URL xem Nhà hàng B → bị chặn **`403 Forbidden`**.
4. **Kiểm tra nghiệp vụ cốt lõi (Excel & Giải trình):**
   - [ ] HR upload file Excel vân tay thật → kiểm tra Preview & nhập kỳ thành công.
   - [ ] Nhà hàng gửi giải trình kèm ảnh bằng chứng (trên PC và điện thoại) → ảnh nén tốt, xem/phóng to được.
   - [ ] HR duyệt / từ chối / sửa trực tiếp → kiểm tra Báo cáo (`/reports`) khớp số liệu.
   - [ ] HR vào **Xuất Excel gốc** (`/exports`) → tải file xuất và mở bằng **Microsoft Excel trên Windows** → không báo lỗi repair, giữ nguyên Form Control/Power Query/màu tô & ghi chú tiếng Việt.

---

### BƯỚC 12: Sao lưu định kỳ, Khôi phục, Cập nhật & Quy trình Rollback

#### 12.1. Sao lưu & Diễn tập khôi phục định kỳ
- **Chạy sao lưu thủ công bất kỳ lúc nào:**
  ```bat
  C:\xampp\htdocs\giaitrinh_chamcong\scripts\backup-system.bat
  ```
  *(Tự động dump riêng DB `giaitrinh_chamcong` bằng `mysqldump --single-transaction`, nén `storage\app\private\`, sao lưu `.env`, sinh `SHA256SUMS.txt` và xoay vòng giữ 30 ngày.)*
- **Diễn tập kiểm chứng khôi phục (khuyến nghị mỗi quý — chạy trong sandbox tạm, KHÔNG ảnh hưởng hệ thống đang chạy):**
  ```bat
  C:\xampp\htdocs\giaitrinh_chamcong\scripts\restore-drill.bat
  ```
- **Khôi phục thật khi có sự cố mất dữ liệu:**
  1. Bật chế độ bảo trì: `C:\xampp\php\php.exe C:\xampp\htdocs\giaitrinh_chamcong\artisan down`
  2. Chạy `scripts\restore-drill.bat` để xác nhận SHA-256 của gói sao lưu `backups\giaitrinh_YYYYMMDD_HHmmss\` đạt 100%.
  3. Import file `database_giaitrinh_chamcong.sql` vào **duy nhất database `giaitrinh_chamcong`**:
     ```bat
     C:\xampp\mysql\bin\mysql.exe -h 127.0.0.1 -P 3306 -u giaitrinh_app -p --default-character-set=utf8mb4 giaitrinh_chamcong < C:\xampp\htdocs\giaitrinh_chamcong\backups\<TEN_GOI>\database_giaitrinh_chamcong.sql
     ```
  4. Giải nén `storage_private.zip` vào `C:\xampp\htdocs\giaitrinh_chamcong\storage\app\private\`.
  5. Chạy `scripts\server-optimize-cache.bat` và mở lại web: `C:\xampp\php\php.exe artisan up`.

#### 12.2. Cập nhật phiên bản mới sau này
- Sao lưu trước (`scripts\backup-system.bat`), sau đó chạy **`DEPLOY_UPDATE.bat`** trong `C:\xampp\htdocs\giaitrinh_chamcong\` (không ghi đè `.env` và `storage\app\private\`, không tự chạy migration). Nếu log báo có migration mới, chạy thủ công `php artisan migrate --force` rồi chạy `scripts\server-optimize-cache.bat`.

#### 12.3. Quy trình Rollback khẩn cấp nếu triển khai lần đầu thất bại
Nếu gặp sự cố bất thường trong lúc cài đặt trên server:
1. **Khôi phục cấu hình Apache/PHP về nguyên trạng Bước 1:**
   ```powershell
   Copy-Item "C:\xampp\pre_deploy_backup_<STAMP>\apache_conf\httpd.conf" "C:\xampp\apache\conf\httpd.conf" -Force
   Copy-Item "C:\xampp\pre_deploy_backup_<STAMP>\apache_conf\httpd-vhosts.conf" "C:\xampp\apache\conf\extra\httpd-vhosts.conf" -Force
   C:\xampp\apache\bin\httpd.exe -t
   ```
   Sau đó khởi động lại Apache và kiểm tra ngay IC Checklist & eContract hoạt động bình thường.
2. **Tắt 3 Task Scheduler** (`GiaitrinhCa_*`) nếu đã tạo.
3. Thư mục `C:\xampp\htdocs\giaitrinh_chamcong\` và database `giaitrinh_chamcong` hoàn toàn tách biệt nên có thể giữ nguyên để kiểm tra log lỗi (`storage\logs\laravel.log`, `C:\xampp\apache\logs\giaitrinh-error.log`) mà **không cần xóa ngay** và không ảnh hưởng hệ thống hiện có.

---

## PHẦN C — THÔNG TIN CẦN KIỂM TRA / CUNG CẤP THÊM TRƯỚC KHI TRIỂN KHAI

Để chắc chắn quá trình triển khai trên máy chủ Windows Server 2016 diễn ra suôn sẻ 100%, bạn vui lòng kiểm tra và xác nhận 5 thông tin sau trên server:

1. **Kết quả chạy `scripts\check-server-env.bat` (`server-env-report.txt`):** đặc biệt là **phiên bản PHP thực tế trên server** (có đạt `≥ 8.2` không? Nếu thấp hơn 8.2 cần cấu hình PHP 8.2 FastCGI riêng cho VirtualHost mới mà không nâng cấp PHP chung của IC Checklist).
2. **Phương án địa chỉ truy cập production:** Bạn sẽ chạy theo **tên miền + Reverse Proxy HTTPS** (ví dụ `https://giaitrinh.tencongty.vn`) hay tạm chạy theo **IP + Port riêng** (ví dụ `:6600` hoặc cổng khác)?
3. **Thông tin SMTP gửi email thông báo** (nếu bật thông báo Email ngay khi Go-live): Host, Port, tài khoản gửi, mã hóa TLS/SSL.
4. **Đường dẫn lưu bản sao lưu ngoài máy chủ (Offsite/NAS):** VD `\\NAS-IP\Backups\giaitrinh` để cấu hình tham số `-OffsiteDir` trong Task Scheduler `GiaitrinhCa_DailyBackup`.
5. **Danh sách 2–3 nhà hàng thí điểm đầu tiên** (theo [docs/PILOT_UAT_CHECKLIST.md](file:///D:/giaitrinh-chamcong/docs/PILOT_UAT_CHECKLIST.md)) để tạo tài khoản và chạy thử nghiệm trước khi mở rộng toàn hệ thống.
