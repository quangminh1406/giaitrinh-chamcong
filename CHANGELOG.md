# CHANGELOG

Mọi thay đổi đáng chú ý của dự án được ghi nhận tại đây theo quy ước Semantic Versioning (`v0.x.0`).

---

## [v0.0.1-phase0] - 2026-12-04 (Giai đoạn 0: Chốt yêu cầu, thiết kế & POC Excel)

### Nội dung bàn giao
- Phân tích toàn diện tài liệu `PLAN.md` và đối chiếu tính tương thích với hạ tầng thực tế **Windows Server 2016 + XAMPP**.
- Tạo bộ tài liệu dự án chuẩn:
  - `README.md`, `CHANGELOG.md`, `REQUIREMENTS.md`, `ARCHITECTURE.md`, `DATABASE.md`, `DEPLOYMENT.md`, `ROADMAP.md`, `TESTING.md`, `docs/DECISIONS.md`, `docs/KNOWN_ISSUES.md`, `docs/WIREFRAMES.md`.
- Tạo bộ script kiểm tra môi trường máy chủ chỉ đọc (`scripts/check-server-env.ps1`, `scripts/check-server-env.bat`) nhằm thu thập chính xác thông số Windows Server 2016, XAMPP, PHP, Apache, MariaDB/MySQL và các port đang sử dụng mà không làm ảnh hưởng hệ thống đang chạy.
- Xây dựng và kiểm chứng thành công **POC xử lý Excel bằng vá XML trực tiếp (`ZipArchive` + `DOMDocument`)** trong `poc/excel-patch/`:
  - Đọc động header, cột ngày 1–31 và lọc dòng lỗi `#N/A`.
  - Vá trực tiếp giá trị ô + nhân bản style gốc để tô màu theo trạng thái (`approved`, `direct_edit`, `pending`) mà không ảnh hưởng ô khác.
  - Chèn comment hợp nhất an toàn vào `vmlDrawing1.vml` sẵn có, bảo toàn nguyên vẹn Form Control (`ObjectType="Button"`), `connections.xml`, `customXml`, `ctrlProps` và thứ tự thẻ ECMA-376.
  - Cung cấp chế độ dự phòng (tô màu + thêm sheet `Lịch sử điều chỉnh`, không chỉnh sửa VML).
  - Kết quả kiểm chứng tự động: **22/22 PASS** trên file mẫu mô phỏng Phụ lục A.
- Bổ sung bộ công cụ vận hành dev & GitHub:
  - `.gitignore` chuẩn bảo vệ `.env`, dữ liệu thật, file backup & báo cáo máy chủ.
  - `start-local.bat` & `start-local-worker.bat` chạy thử dịch vụ tại `http://localhost:8800` (tự động hỗ trợ cả GĐ 0 Prototype lẫn GĐ 1+ Laravel).
  - Trang Prototype tương tác `docs/prototype/index.html` xem trước giao diện IC Checklist-style ngay tại `http://localhost:8800`.
  - Cập nhật `DEPLOYMENT.md` & `docs/DECISIONS.md` cho phương án copy source vào `C:\xampp\htdocs\giaitrinh-chamcong\` (ngang hàng `iccheck`, kèm bảo vệ `.htaccess` kép và đặt backup ngoài `htdocs`).
  - Script `scripts/git-push.bat` chuẩn bị đẩy mã nguồn lên `https://github.com/quangminh1406/giaitrinh-chamcong.git`.

### Database migration
- Chưa có (bắt đầu từ `v0.1.0` — Giai đoạn 1).

### Ghi chú triển khai & Rollback
- Giai đoạn 0 chưa triển khai ứng dụng lên máy chủ production; chỉ chạy script kiểm tra môi trường read-only và chạy thử POC Excel trên file mẫu thực tế bằng Microsoft Excel.
