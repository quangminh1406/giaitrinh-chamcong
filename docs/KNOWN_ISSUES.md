# CÁC LỖI VÀ VẤN ĐỀ CÒN TỒN TẠI (KNOWN ISSUES & RISKS)

Tài liệu theo dõi các vấn đề chưa chốt, hạn chế môi trường và rủi ro cần xử lý trước hoặc trong quá trình triển khai.

---

## 1. Các vấn đề đang mở ở Giai đoạn 0 (Cần hành động trước Giai đoạn 1)

| Mã | Mức độ | Mô tả vấn đề | Trạng thái / Cách xử lý |
|---|---|---|---|
| KI-001 | **Cao** | **Chưa có thông số thực tế của máy chủ Windows Server 2016 + XAMPP** (phiên bản PHP, MariaDB, Apache VirtualHost, SSL/HTTPS, extension). | Đã tạo `scripts/check-server-env.bat`. Chờ người dùng chạy trên máy chủ và gửi `server-env-report.txt`. |
| KI-002 | **Cao** | **Chưa kiểm thử POC Excel trên file thật `DLVT_từ_1_11_đến_hết_17_11.xlsx` bằng Microsoft Excel trên Windows** (hiện mới kiểm chứng thành công 22/22 trên file mẫu mô phỏng Phụ lục A). | Chờ người dùng copy file thật vào `poc/excel-patch/input/`, chạy `run_poc.bat` và mở kiểm tra bằng Microsoft Excel thật. |
| KI-003 | **Cao** | **Yêu cầu HTTPS cho Camera điện thoại & PWA:** Trình duyệt di động (Safari iOS / Chrome Android) chặn API camera & Service Worker nếu chạy HTTP thường. | Cần xác nhận cách IC Checklist đang cấp HTTPS (reverse proxy, Apache SSL hay Cloudflare) qua kết quả kiểm tra máy chủ để tái sử dụng cho tên miền mới. |
| KI-004 | **Trung bình** | **Môi trường phát triển cục bộ hiện chưa có `composer` trong PATH** (đã có `C:\xampp\php\php.exe` PHP 8.2.4 và `git`). | Khi bắt đầu Giai đoạn 1, có thể tải `composer.phar` cục bộ trong thư mục công cụ dev (không ảnh hưởng máy chủ production, vì gói release sẽ đóng gói sẵn `vendor/`). |
| KI-005 | **Trung bình** | **Chưa chốt 9 điểm mở từ Mục 13 (`PLAN.md`)** (đặc biệt Q2: nhân viên có làm 2 nhà hàng trong cùng 1 kỳ không? Ảnh hưởng trực tiếp đến khóa UNIQUE của `shift_records`). | Liệt kê rõ trong `REQUIREMENTS.md` mục 5; chờ người dùng xác nhận cùng với báo cáo Giai đoạn 0. |

---

## 2. Rủi ro kỹ thuật theo dõi xuyên suốt dự án

| Mã | Rủi ro | Biện pháp giảm thiểu |
|---|---|---|
| RSK-01 | File Excel các kỳ sau có thêm/đổi cấu trúc VML (ví dụ nhiều shape lạ hoặc Threaded Comments Excel 365). | Giữ sẵn cờ cấu hình `excel_export_mode` (`full_with_comments` vs `highlight_with_audit_sheet`) trong `settings` để chuyển tức thì sang chế độ dự phòng không cần sửa code. |
| RSK-02 | MariaDB 10.4 trong XAMPP không hỗ trợ `FOR UPDATE SKIP LOCKED` (chỉ có từ MariaDB 10.6+). | Cấu hình chạy 1 worker duy nhất (Task Scheduler chống chạy song song) nên không bị tranh chấp khóa queue; sử dụng `SELECT ... FOR UPDATE` chuẩn (hỗ trợ đầy đủ từ MariaDB 10.4) cho nghiệp vụ duyệt/giải trình. |
| RSK-03 | Đổi `php.ini` chung trên XAMPP gây ảnh hưởng IC Checklist. | Không sửa `php.ini` chung trừ khi thiếu extension bắt buộc và đã kiểm tra chéo; ưu tiên thiết lập `memory_limit` / `upload_max_filesize` cục bộ trong VirtualHost mới. |
| RSK-04 | Ảnh chụp từ điện thoại hiện đại (HEIC trên iPhone hoặc dung lượng 8–12 MB) không tương thích GD/PHP. | Nén và chuyển đổi sang JPEG/WebP ngay trên trình duyệt bằng Canvas API trước khi upload; phía server kiểm tra MIME rõ ràng và báo lỗi tiếng Việt dễ hiểu nếu định dạng không hỗ trợ. |
