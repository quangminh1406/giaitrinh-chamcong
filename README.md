# WEBSITE QUẢN LÝ VÀ GIẢI TRÌNH CA LÀM VIỆC

Hệ thống web nội bộ giúp **bộ phận Nhân sự (HR)** và **các nhà hàng** phối hợp kiểm tra dữ liệu vân tay/chấm công, gửi giải trình (kèm ảnh bằng chứng tùy chọn), xét duyệt nhiều vòng, theo dõi báo cáo và **xuất lại file Excel đúng định dạng gốc** (tô màu + ghi chú ô đã sửa).

- **Phong cách tham chiếu:** IC Checklist (giao diện rõ ràng, thao tác nhanh ≤ 3 chạm, tối ưu PC / iPad / Mobile).
- **Hạ tầng triển khai thực tế:** Máy chủ **Windows Server 2016 + XAMPP** (chạy độc lập tại `C:\xampp\htdocs\giaitrinh-chamcong\`, không ảnh hưởng `iccheck`).
- **Trạng thái hiện tại:** Hoàn thành **Giai đoạn 5 — Bản Go-live chính thức (`v1.0.0`)** — Trọn vẹn GĐ 1–4 + Hoàn thiện **PWA đầy đủ** (`manifest.json`, icon PNG 192/512/iOS, Service Worker `sw.js`, trang `offline.html`, nút cài ứng dụng & cảnh báo mất mạng), **Bảo mật nâng cao** (`SecurityHeaders` CSP/XFO/HSTS/no-store, tự đăng xuất khi không hoạt động `EnforceSessionIdleTimeout`), **Tối ưu hiệu năng** (7 composite index DB, cache `Setting` & `ShiftCode` tự động xóa khi cập nhật), **Giám sát hệ thống** (`/admin/system-health`, quản lý `failed_jobs`, dọn dẹp định kỳ `shift:cleanup-storage`), **Sao lưu & Diễn tập khôi phục tự động** (`scripts/backup-system.bat` & `scripts/restore-drill.bat`), **Tài liệu HDSD & Checklist thí điểm Go-live**, và bộ đóng gói `releases/v1.0.0/`.

---

## 0. Chạy thử nhanh trên máy cục bộ (`http://localhost:6600`)

1. Đảm bảo dịch vụ **MySQL** trong XAMPP đang chạy (cổng `3306`, database riêng `giaitrinh_chamcong`, hoàn toàn độc lập với `ic_checklist`).
2. Nhấp đúp **[start-local.bat](file:///D:/giaitrinh-chamcong/start-local.bat)** — kiểm tra cổng `6600`, khởi chạy Laravel tại `http://localhost:6600` và tự mở trình duyệt (đã seed sẵn kỳ vân tay mẫu gồm 50 nhân viên / 4 nhà hàng trong MySQL `giaitrinh_chamcong`).
3. Tài khoản thử nghiệm local:
   - **Admin:** `admin` / `Admin@123456`
   - **HR:** `hr` / `Hr@123456`
   - **Nhà hàng 1 (phụ trách 2 điểm WL05 & WL01):** `nhahang1` / `Nhahang@123`
   - **Nhà hàng 2 (chỉ phụ trách KBF05-HN.15):** `nhahang2` / `Nhahang@123`
4. Chạy bộ kiểm thử tự động PHPUnit:
   ```bat
   C:\xampp\php\php.exe artisan test
   ```

### 0.1. Cấu hình Database MySQL & Import `database/schema.sql` lên máy chủ

File **[database/schema.sql](file:///D:/giaitrinh-chamcong/database/schema.sql)** chứa đầy đủ cấu trúc 25 bảng (khóa chính, 25 khóa ngoại, 115 cột index, InnoDB `utf8mb4_unicode_ci`) cùng dữ liệu khởi tạo mặc định (`settings`, `shift_codes`, `migrations`) — **không chứa lệnh `DROP`/`DELETE`, không chứa tài khoản hay mật khẩu người dùng**.

1. **Tạo database & user riêng trên MySQL/MariaDB XAMPP** (độc lập hoàn toàn với IC Checklist):
   ```sql
   CREATE DATABASE IF NOT EXISTS `giaitrinh_chamcong`
     CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

   CREATE USER IF NOT EXISTS 'giaitrinh_app'@'127.0.0.1' IDENTIFIED BY '<MAT_KHAU_MANH>';
   CREATE USER IF NOT EXISTS 'giaitrinh_app'@'localhost' IDENTIFIED BY '<MAT_KHAU_MANH>';
   GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, DROP, REFERENCES
     ON `giaitrinh_chamcong`.* TO 'giaitrinh_app'@'127.0.0.1';
   GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, DROP, REFERENCES
     ON `giaitrinh_chamcong`.* TO 'giaitrinh_app'@'localhost';
   FLUSH PRIVILEGES;
   ```
2. **Import cấu trúc database bằng 1 trong 2 cách:**
   - **Cách 1 (phpMyAdmin):** Chọn database `giaitrinh_chamcong` → tab **Import** → chọn file `database/schema.sql` → nhấn **Go**.
   - **Cách 2 (MySQL CLI):**
     ```bat
     C:\xampp\mysql\bin\mysql.exe -h 127.0.0.1 -P 3306 -u giaitrinh_app -p --default-character-set=utf8mb4 giaitrinh_chamcong < database\schema.sql
     ```
   *(Hoặc sau khi cấu hình `.env`, có thể dùng `C:\xampp\php\php.exe artisan migrate --force` + `artisan db:seed --class=DefaultSettingsSeeder --force`.)*
3. **Cấu hình `.env` trên máy chủ:** Sao chép từ **[.env.example](file:///D:/giaitrinh-chamcong/.env.example)** thành `.env` (file `.env` đã nằm trong `.gitignore`, không đẩy lên GitHub), điền `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=giaitrinh_chamcong`, `DB_USERNAME=giaitrinh_app`, `DB_PASSWORD=<MAT_KHAU_MANH>`, sau đó sinh `APP_KEY` và tạo tài khoản Admin ban đầu:
   ```bat
   C:\xampp\php\php.exe artisan key:generate --force
   C:\xampp\php\php.exe artisan db:seed --class=AdminSeeder --force
   ```
   *(Khuyến nghị đổi ngay mật khẩu Admin và bật 2FA sau lần đăng nhập đầu tiên.)*

---

## 1. Cấu trúc tài liệu dự án

| Tài liệu | Nội dung |
|---|---|
| [PLAN.md](file:///D:/giaitrinh-chamcong/PLAN.md) | Tài liệu đặc tả nghiệp vụ và kế hoạch phát triển gốc (nguồn chân lý) |
| [REQUIREMENTS.md](file:///D:/giaitrinh-chamcong/REQUIREMENTS.md) | Chi tiết yêu cầu chức năng, phi chức năng, quy tắc nghiệp vụ bất biến & danh sách điểm cần chốt |
| [ARCHITECTURE.md](file:///D:/giaitrinh-chamcong/ARCHITECTURE.md) | Kiến trúc tổng thể Modular Monolith, ma trận tương thích PHP/Laravel trên Windows Server 2016 + XAMPP, cấu trúc source code |
| [DATABASE.md](file:///D:/giaitrinh-chamcong/DATABASE.md) | Thiết kế cơ sở dữ liệu chi tiết (ERD, 16 bảng, khóa ngoại, index, ràng buộc toàn vẹn trên MariaDB/MySQL) |
| [DEPLOYMENT_GUIDE.md](file:///D:/giaitrinh-chamcong/DEPLOYMENT_GUIDE.md) | **Hướng dẫn triển khai chính thức từng bước (12 bước) lên Windows Server 2016 + XAMPP (kèm câu lệnh, Apache VirtualHost, phân quyền, Task Scheduler & Rollback)** |
| [DEPLOYMENT.md](file:///D:/giaitrinh-chamcong/DEPLOYMENT.md) | Kiến trúc triển khai độc lập trên Windows Server 2016 + XAMPP, thiết kế vận hành tổng quan |
| [ROADMAP.md](file:///D:/giaitrinh-chamcong/ROADMAP.md) | Lộ trình 7 giai đoạn (0 → 6), tiêu chí nghiệm thu và gói bàn giao `releases/v0.x.0/` |
| [TESTING.md](file:///D:/giaitrinh-chamcong/TESTING.md) | Chiến lược kiểm thử, kịch bản kiểm thử và kết quả POC Giai đoạn 0 |
| [CHANGELOG.md](file:///D:/giaitrinh-chamcong/CHANGELOG.md) | Lịch sử thay đổi theo phiên bản |
| [docs/DECISIONS.md](file:///D:/giaitrinh-chamcong/docs/DECISIONS.md) | Các quyết định kiến trúc & điểm điều chỉnh so với `PLAN.md` để tương thích Windows Server 2016 + XAMPP |
| [docs/KNOWN_ISSUES.md](file:///D:/giaitrinh-chamcong/docs/KNOWN_ISSUES.md) | Các vấn đề, rủi ro kỹ thuật và hạng mục cần kiểm chứng tiếp |
| [docs/WIREFRAMES.md](file:///D:/giaitrinh-chamcong/docs/WIREFRAMES.md) | Wireframe các màn hình chính (PC / iPad / Mobile, Side Sheet / Bottom Sheet) |
| [docs/USER_GUIDE.md](file:///D:/giaitrinh-chamcong/docs/USER_GUIDE.md) | Hướng dẫn sử dụng chi tiết cho Quản lý Nhà hàng, Nhân sự (HR) và Quản trị (Admin/IT) |
| [docs/PILOT_UAT_CHECKLIST.md](file:///D:/giaitrinh-chamcong/docs/PILOT_UAT_CHECKLIST.md) | Kế hoạch thí điểm 2–3 nhà hàng & Checklist 9 tiêu chí nghiệm thu Go-live |

---

## 2. Công cụ Giai đoạn 0 đi kèm

### 2.1. Script kiểm tra môi trường máy chủ (Chỉ đọc — an toàn 100%)
- [scripts/check-server-env.ps1](file:///D:/giaitrinh-chamcong/scripts/check-server-env.ps1)
- [scripts/check-server-env.bat](file:///D:/giaitrinh-chamcong/scripts/check-server-env.bat)

Copy 2 file này lên máy chủ Windows Server 2016 và chạy `check-server-env.bat` (chỉ đọc thông tin, không chỉnh sửa bất kỳ file hay dịch vụ nào) để lấy `server-env-report.txt`.

### 2.2. POC xử lý xuất Excel giữ nguyên định dạng gốc
- Thư mục: [poc/excel-patch/README.md](file:///D:/giaitrinh-chamcong/poc/excel-patch/README.md)
- Chạy thử trên file mô phỏng Phụ lục A hoặc file thật `DLVT_từ_1_11_đến_hết_17_11.xlsx` bằng `poc\excel-patch\run_poc.bat`.

### 2.3. Chạy thử trên máy cục bộ (`localhost:6600`)
- Nhấp đúp [start-local.bat](file:///D:/giaitrinh-chamcong/start-local.bat) để khởi chạy tại `http://localhost:6600` (tự kiểm tra xung đột cổng `6600` trước khi chạy).
- Chạy thêm [start-local-worker.bat](file:///D:/giaitrinh-chamcong/start-local-worker.bat) khi cần xử lý Queue nền local.

### 2.4. Triển khai & cập nhật từ GitHub bằng 2 file BAT an toàn
Đặt tại thư mục gốc dự án, hoạt động độc lập theo đúng thư mục chứa file BAT (không cần sửa đường dẫn cứng, không chứa mật khẩu GitHub, **không ảnh hưởng IC Checklist và eContract**, ghi log tại `deploy_logs\`):

- **[DEPLOY_FULL.bat](file:///D:/giaitrinh-chamcong/DEPLOY_FULL.bat) — Tải toàn bộ source code lần đầu / đồng bộ đầy đủ:**
  - Copy file `DEPLOY_FULL.bat` vào thư mục đích (VD: `C:\xampp\htdocs\giaitrinh-chamcong\`) và nhấp đúp chạy.
  - Script tự kiểm tra Git, kiểm tra kết nối GitHub, cảnh báo nếu có thay đổi cục bộ, tự sao lưu `.env`, clone an toàn vào thư mục tạm rồi copy bổ sung/cập nhật (không `/MIR`, không `/PURGE` → **bảo toàn tuyệt đối `.env`, file upload trong `storage\app\private\`, `vendor\`, `storage\logs\`, dữ liệu cục bộ**).
  - Không tự chạy migration; hiển thị rõ các bước thủ công tiếp theo.
- **[DEPLOY_UPDATE.bat](file:///D:/giaitrinh-chamcong/DEPLOY_UPDATE.bat) — Chỉ tải các thay đổi mới nhất:**
  - Chạy trực tiếp trong thư mục dự án đã cài đặt.
  - Kiểm tra thay đổi cục bộ: nếu có file tracked đang bị sửa tay sẽ **dừng ngay và cảnh báo** (không tự ghi đè).
  - Tự sao lưu `.env`, hiển thị danh sách file thay đổi, kéo về bằng `git pull --ff-only` (không xóa file cục bộ/upload), tự phát hiện nếu có file migration mới để nhắc quản trị viên sao lưu DB rồi chạy `artisan migrate --force` thủ công.

### 2.5. Đẩy mã nguồn lên GitHub
- Repository: `https://github.com/quangminh1406/giaitrinh-chamcong.git`
- Chạy nhanh [scripts/git-push.bat](file:///D:/giaitrinh-chamcong/scripts/git-push.bat) hoặc chạy thủ công trong PowerShell/CMD tại `D:\giaitrinh-chamcong`:
  ```powershell
  git init
  git branch -M main
  git remote add origin https://github.com/quangminh1406/giaitrinh-chamcong.git
  git add .
  git commit -m "Phase 0: Architecture, DB design, Windows Server script, Excel XML POC & Prototype"
  git push -u origin main
  ```

---

## 3. Nguyên tắc vận hành & triển khai cốt lõi

1. **Độc lập hoàn toàn với IC Checklist:** database riêng, user DB riêng, thư mục source riêng, thư mục lưu trữ riêng, VirtualHost/cấu hình riêng. Không đụng chạm mã nguồn, cấu hình hay port hiện tại của IC Checklist.
2. **Triển khai từng phần qua gói release (`releases/v0.x.0/`):** Copy source + chạy migration + kiểm thử theo checklist; không yêu cầu cài đặt công cụ phức tạp (Composer/Node.js) trên máy chủ production.
3. **Không phát triển tràn lan:** Mỗi giai đoạn chỉ bắt đầu sau khi giai đoạn trước được nghiệm thu và xác nhận triển khai.
