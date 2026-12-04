# WEBSITE QUẢN LÝ VÀ GIẢI TRÌNH CA LÀM VIỆC

Hệ thống web nội bộ giúp **bộ phận Nhân sự (HR)** và **các nhà hàng** phối hợp kiểm tra dữ liệu vân tay/chấm công, gửi giải trình (kèm ảnh bằng chứng tùy chọn), xét duyệt nhiều vòng, theo dõi báo cáo và **xuất lại file Excel đúng định dạng gốc** (tô màu + ghi chú ô đã sửa).

- **Phong cách tham chiếu:** IC Checklist (giao diện rõ ràng, thao tác nhanh ≤ 3 chạm, tối ưu PC / iPad / Mobile).
- **Hạ tầng triển khai thực tế:** Máy chủ **Windows Server 2016 + XAMPP** (chạy độc lập tại `C:\xampp\htdocs\giaitrinh-chamcong\`, không ảnh hưởng `iccheck`).
- **Trạng thái hiện tại:** Hoàn thành **Giai đoạn 1 (`v0.1.0`)** — Nền tảng Laravel 12 + Livewire 3 + Bootstrap 5.3, Auth & 2FA TOTP, Phân quyền RBAC & Phạm vi nhà hàng (chống IDOR), Danh mục, Upload & Xem trước Excel (xử lý chồng lấn, bảo vệ ô đã duyệt), Lịch ca PC/iPad/Mobile, Nhật ký Audit Log bất biến, và bộ đóng gói `releases/v0.1.0/`.

---

## 0. Chạy thử nhanh trên máy cục bộ (`http://localhost:8800`)

1. Nhấp đúp **[start-local.bat](file:///D:/giaitrinh-chamcong/start-local.bat)** — khởi chạy Laravel tại `http://localhost:8800` và tự mở trình duyệt (đã seed sẵn 1 kỳ vân tay mẫu gồm 50 nhân viên / 4 nhà hàng).
2. Tài khoản thử nghiệm local:
   - **Admin:** `admin` / `Admin@123456`
   - **HR:** `hr` / `Hr@123456`
   - **Nhà hàng 1 (phụ trách 2 điểm WL05 & WL01):** `nhahang1` / `Nhahang@123`
   - **Nhà hàng 2 (chỉ phụ trách KBF05-HN.15):** `nhahang2` / `Nhahang@123`
3. Chạy bộ kiểm thử tự động PHPUnit:
   ```bat
   C:\xampp\php\php.exe artisan test
   ```

---

## 1. Cấu trúc tài liệu dự án

| Tài liệu | Nội dung |
|---|---|
| [PLAN.md](file:///D:/giaitrinh-chamcong/PLAN.md) | Tài liệu đặc tả nghiệp vụ và kế hoạch phát triển gốc (nguồn chân lý) |
| [REQUIREMENTS.md](file:///D:/giaitrinh-chamcong/REQUIREMENTS.md) | Chi tiết yêu cầu chức năng, phi chức năng, quy tắc nghiệp vụ bất biến & danh sách điểm cần chốt |
| [ARCHITECTURE.md](file:///D:/giaitrinh-chamcong/ARCHITECTURE.md) | Kiến trúc tổng thể Modular Monolith, ma trận tương thích PHP/Laravel trên Windows Server 2016 + XAMPP, cấu trúc source code |
| [DATABASE.md](file:///D:/giaitrinh-chamcong/DATABASE.md) | Thiết kế cơ sở dữ liệu chi tiết (ERD, 16 bảng, khóa ngoại, index, ràng buộc toàn vẹn trên MariaDB/MySQL) |
| [DEPLOYMENT.md](file:///D:/giaitrinh-chamcong/DEPLOYMENT.md) | Quy trình triển khai độc lập trên Windows Server 2016 + XAMPP, cấu trúc thư mục, VirtualHost, Task Scheduler, backup & rollback |
| [ROADMAP.md](file:///D:/giaitrinh-chamcong/ROADMAP.md) | Lộ trình 7 giai đoạn (0 → 6), tiêu chí nghiệm thu và gói bàn giao `releases/v0.x.0/` |
| [TESTING.md](file:///D:/giaitrinh-chamcong/TESTING.md) | Chiến lược kiểm thử, kịch bản kiểm thử và kết quả POC Giai đoạn 0 |
| [CHANGELOG.md](file:///D:/giaitrinh-chamcong/CHANGELOG.md) | Lịch sử thay đổi theo phiên bản |
| [docs/DECISIONS.md](file:///D:/giaitrinh-chamcong/docs/DECISIONS.md) | Các quyết định kiến trúc & điểm điều chỉnh so với `PLAN.md` để tương thích Windows Server 2016 + XAMPP |
| [docs/KNOWN_ISSUES.md](file:///D:/giaitrinh-chamcong/docs/KNOWN_ISSUES.md) | Các vấn đề, rủi ro kỹ thuật và hạng mục cần kiểm chứng tiếp |
| [docs/WIREFRAMES.md](file:///D:/giaitrinh-chamcong/docs/WIREFRAMES.md) | Wireframe các màn hình chính (PC / iPad / Mobile, Side Sheet / Bottom Sheet) |

---

## 2. Công cụ Giai đoạn 0 đi kèm

### 2.1. Script kiểm tra môi trường máy chủ (Chỉ đọc — an toàn 100%)
- [scripts/check-server-env.ps1](file:///D:/giaitrinh-chamcong/scripts/check-server-env.ps1)
- [scripts/check-server-env.bat](file:///D:/giaitrinh-chamcong/scripts/check-server-env.bat)

Copy 2 file này lên máy chủ Windows Server 2016 và chạy `check-server-env.bat` (chỉ đọc thông tin, không chỉnh sửa bất kỳ file hay dịch vụ nào) để lấy `server-env-report.txt`.

### 2.2. POC xử lý xuất Excel giữ nguyên định dạng gốc
- Thư mục: [poc/excel-patch/README.md](file:///D:/giaitrinh-chamcong/poc/excel-patch/README.md)
- Chạy thử trên file mô phỏng Phụ lục A hoặc file thật `DLVT_từ_1_11_đến_hết_17_11.xlsx` bằng `poc\excel-patch\run_poc.bat`.

### 2.3. Chạy thử trên máy cục bộ (`localhost:8800`)
- Nhấp đúp [start-local.bat](file:///D:/giaitrinh-chamcong/start-local.bat) để khởi chạy tại `http://localhost:8800` (GĐ 0 hiển thị Prototype tương tác; từ GĐ 1 trở đi tự động chạy `php artisan serve`).
- Từ GĐ 1 trở đi, chạy thêm [start-local-worker.bat](file:///D:/giaitrinh-chamcong/start-local-worker.bat) khi cần xử lý Queue nền local.

### 2.4. Đẩy mã nguồn lên GitHub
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
