# KẾ HOẠCH THÍ ĐIỂM & CHECKLIST NGHIỆM THU GO-LIVE (UAT)

Tài liệu dùng cho giai đoạn thí điểm **2–3 nhà hàng + bộ phận HR** trên dữ liệu vân tay thật trước khi mở rộng toàn hệ thống (~45 nhà hàng / ~150 tài khoản).

---

## 1. Chuẩn bị môi trường thí điểm / Production (Windows Server 2016 + XAMPP)

- [ ] Website mới đặt độc lập tại `C:\xampp\htdocs\giaitrinh-chamcong\`, sử dụng CSDL riêng `giaitrinh_chamcong` và user DB riêng `gt_app`.
- [ ] Xác nhận **IC Checklist** và **eContract** trên cùng máy chủ vẫn hoạt động bình thường 100%, không bị thay đổi file/CSDL/port.
- [ ] `.env` trên máy chủ đã đặt:
  - `APP_ENV=production`
  - `APP_DEBUG=false`
  - `SESSION_SECURE_COOKIE=true` (khi chạy qua HTTPS)
  - `SHIFT_REQUIRE_2FA_ADMIN_HR=true`
  - Cấu hình SMTP thật và test gửi email thành công.
- [ ] Đã cấu hình HTTPS (Reverse Proxy / chứng chỉ SSL) để trình duyệt điện thoại cho phép mở Camera và cài PWA.
- [ ] Đã thiết lập Windows Task Scheduler cho 3 tác vụ nền:
  1. `php artisan schedule:run` (mỗi phút).
  2. `php artisan queue:work database --sleep=3 --tries=3 --max-time=3600` (duy trì chạy nền).
  3. `scripts\backup-system.bat -OffsiteDir "\\NAS\Backups\giaitrinh"` (hằng ngày lúc 02:00).

---

## 2. Checklist 9 tiêu chí nghiệm thu bắt buộc (`PLAN.md §11.2`)

| STT | Tiêu chí nghiệm thu | Kịch bản kiểm chứng | Kết quả |
|---|---|---|---|
| 1 | **Upload file Excel thật** | HR upload file `DLVT` thật (~45 nhà hàng, ~1.100 dòng): đọc đúng số nhà hàng/nhân viên/ô, tự lọc dòng `#N/A` kèm file báo cáo lỗi CSV | [ ] Đạt |
| 2 | **Chống truy cập chéo nhà hàng (IDOR)** | User Nhà hàng A thử đổi `restaurant_id`, `explanation_id`, `evidence_id` trên URL sang Nhà hàng B → bị chặn `403 Forbidden` | [ ] Đạt |
| 3 | **Quy tắc giải trình chuẩn xác** | Ô trống không bấm giải trình được; ô có ca gửi giải trình thành công không cần ảnh; chọn nhiều ô gửi chung 1 nhóm hoạt động mượt | [ ] Đạt |
| 4 | **Từ chối & Giải trình nhiều vòng** | HR từ chối bắt buộc có lý do; Nhà hàng thấy lý do (không thấy ghi chú nội bộ HR), gửi bổ sung vòng 2; lịch sử timeline hiển thị đủ | [ ] Đạt |
| 5 | **Cập nhật tự động & Báo cáo khớp** | HR duyệt xong → `Ca hiện hành` đổi ngay, `Ca gốc` giữ nguyên, KPI Dashboard & Báo cáo `/reports` khớp 100% | [ ] Đạt |
| 6 | **Xuất Excel giữ nguyên form gốc** | Xuất Excel cả chế độ Có Comment & Dự phòng → mở bằng **Microsoft Excel trên Windows** không báo lỗi repair, giữ nguyên Form Control/Power Query/viền/merge cells, đúng màu vàng/xanh/cam & ghi chú tiếng Việt | [ ] Đạt |
| 7 | **Ảnh bằng chứng từ điện thoại** | Chụp ảnh trực tiếp trên iPhone/Android → dung lượng giảm rõ rệt (150–400 KB), xem lại & phóng to bình thường, ảnh không truy cập trực tiếp được qua URL public | [ ] Đạt |
| 8 | **Thông báo theo cài đặt user** | Tắt Email / chỉ bật In-App → không gửi email; bật cả hai → nhận đúng thông báo; tắt cả hai → không nhận | [ ] Đạt |
| 9 | **Sao lưu & Khôi phục thử** | Chạy `scripts\backup-system.bat` và `scripts\restore-drill.bat` → kiểm chứng SHA-256 + toàn vẹn CSDL + giải nén kho tệp thành công 100% | [ ] Đạt |

---

## 3. Kiểm thử thiết bị thật (Mobile / Tablet / PC)

- [ ] **iPhone (Safari):** Đăng nhập, thêm PWA vào màn hình chính, xem lịch ca dạng thẻ, mở Bottom Sheet giải trình, chụp ảnh bằng camera, xoay màn hình, mất mạng hiện banner cảnh báo & giữ nháp.
- [ ] **Android (Chrome):** Cài PWA bằng nút "Cài ứng dụng", gửi giải trình nhiều ô, chụp ảnh & kiểm tra thanh tiến độ tải lên.
- [ ] **iPad:** Xem bảng lịch ca sticky, chạm thao tác ô dễ dàng (vùng chạm ≥ 44px).
- [ ] **PC (Chrome/Edge):** HR duyệt hàng loạt, lọc báo cáo, xuất file Excel gốc và mở bằng Microsoft Excel.

---

## 4. Ký xác nhận Go-live

- Đại diện HR: _______________________ Ngày: ___/___/2026
- Đại diện IT/Vận hành: _______________ Ngày: ___/___/2026
- Đại diện Quản lý Nhà hàng thí điểm: _ Ngày: ___/___/2026
