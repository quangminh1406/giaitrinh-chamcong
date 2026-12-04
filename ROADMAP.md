# LỘ TRÌNH VÀ TIẾN ĐỘ PHÁT TRIỂN (ROADMAP)

Tuân thủ chặt chẽ lộ trình 7 giai đoạn trong `PLAN.md`. Mỗi giai đoạn đều hoàn thiện, kiểm thử đạt tiêu chí nghiệm thu và đóng gói thành một bản phát hành độc lập trong `releases/v0.x.0/` trước khi chuyển sang giai đoạn tiếp theo.

---

## Tổng quan trạng thái các giai đoạn

| Giai đoạn | Phiên bản | Tên giai đoạn | Thời lượng dự kiến | Trạng thái |
|---|---|---|---|---|
| **Giai đoạn 0** | `v0.0.1-phase0` | Chốt yêu cầu, thiết kế, kiểm tra hạ tầng & POC Excel | ~1 tuần | **Hoàn thành** |
| **Giai đoạn 1** | `v0.1.0` | Nền tảng, xác thực, phân quyền, danh mục, Upload Excel & Lịch ca | ~2–3 tuần | **Hoàn thành** |
| **Giai đoạn 2** | `v0.2.0` | Giải trình ca làm việc, chọn nhiều ô, ảnh bằng chứng & hạn giải trình | ~2–3 tuần | **Hoàn thành** |
| **Giai đoạn 3** | `v0.3.0` | Xét duyệt nhiều vòng, sửa trực tiếp, thông báo Email/In-App & Audit Log | ~2 tuần | **Hoàn thành** |
| **Giai đoạn 4** | `v0.4.1` | Báo cáo, thống kê, Dashboard HR & Xuất Excel giữ nguyên định dạng gốc (+ khắc phục VML thật) | ~2 tuần | **Hoàn thành** |
| **Giai đoạn 5** | `v1.0.0` | Hoàn thiện PWA, tối ưu hiệu năng, bảo mật, sao lưu & Thí điểm Go-live | ~1–2 tuần | **Hoàn thành — Sẵn sàng chạy thử `localhost:6600`, thí điểm UAT & bàn giao `releases/v1.0.0/`** |
| **Giai đoạn 6** | `v1.1.0+` | Mở rộng sau Go-live (cảnh báo sai lệch tự động, Web Push/Zalo, tích hợp) | Liên tục | Kế hoạch tương lai |

---

## Chi tiết sản phẩm bàn giao & tiêu chí nghiệm thu từng giai đoạn

### Giai đoạn 0 — Chốt yêu cầu & chuẩn bị (`v0.0.1-phase0`)
- [x] Phân tích toàn bộ `PLAN.md` và đối chiếu Windows Server 2016 + XAMPP.
- [x] Tạo đầy đủ tài liệu dự án (`README`, `CHANGELOG`, `REQUIREMENTS`, `ARCHITECTURE`, `DATABASE`, `DEPLOYMENT`, `ROADMAP`, `TESTING`, `docs/DECISIONS`, `docs/KNOWN_ISSUES`, `docs/WIREFRAMES`).
- [x] Tạo script kiểm tra môi trường máy chủ chỉ đọc (`scripts/check-server-env.ps1` & `.bat`).
- [x] Xây dựng & kiểm chứng tự động POC vá XML Excel (`poc/excel-patch/`, 22/22 PASS trên file mô phỏng Phụ lục A).
- [ ] **Chờ người dùng thực hiện:**
  1. Chạy `scripts/check-server-env.bat` trên Windows Server 2016 và gửi `server-env-report.txt`.
  2. Chạy `poc/excel-patch/run_poc.bat` trên file Excel thật `DLVT_từ_1_11_đến_hết_17_11.xlsx` và kiểm tra mở bằng Microsoft Excel trên Windows.
  3. Xác nhận thiết kế, wireframe và các câu hỏi mở (Q1–Q9 trong `REQUIREMENTS.md`).

### Giai đoạn 1 — Nền tảng & dữ liệu (`v0.1.0`)
- Khởi tạo project Laravel (phiên bản chốt theo PHP máy chủ) với cấu trúc `app/Modules/` và giao diện Bootstrap 5.3 + Livewire 3 + Alpine.js.
- Module M1 & M2: Đăng nhập, đổi mật khẩu lần đầu, 2FA TOTP (Admin/HR), khóa tài khoản, rate limit, quản lý user, gán 1–N nhà hàng, Policy + `RestaurantScope`.
- Module M3: Quản lý danh mục Nhà hàng, Nhân viên, Loại ca (mở).
- Module M4: Upload Excel (lưu file gốc ngoài public + SHA-256), nhận diện header động, lọc dòng lỗi `#N/A`, màn hình Preview + cảnh báo/lỗi, nhập khoảng ngày tự do + hạn mặc định/riêng, xử lý kỳ chồng lấn (không ghi đè ô `approved`), import qua Queue `database`.
- Module M5: Lịch ca (PC/iPad dạng bảng sticky giống Excel; Mobile dạng thẻ theo nhân viên), bộ lọc nhanh, chọn nhà hàng / xem gộp.
- Nhật ký audit cho login, quản trị, upload/import.
- **Sản phẩm triển khai:** `releases/v0.1.0/` + hướng dẫn cài mới, tạo DB, VirtualHost, Task Scheduler và checklist test.

### Giai đoạn 2 — Giải trình (`v0.2.0`)
- Module M6: Side sheet (PC) / Bottom sheet (Mobile) giải trình 1 ô hoặc chọn nhiều ô cùng lúc (`group_key`), chọn ca đúng (tìm kiếm + gần đây), lý do + mẫu gợi ý, lưu nháp tự động chống mất mạng.
- Xử lý ảnh bằng chứng (0–5 ảnh, không bắt buộc): chụp/chọn, nén Canvas phía client, chuẩn hóa + xoay EXIF + xóa EXIF + thumbnail phía server, lưu ngoài public, controller kiểm quyền xem ảnh.
- Kiểm tra hạn giải trình theo nhà hàng/kỳ, rút giải trình khi `pending`, khóa lạc quan (`version`) + khóa dòng + ràng buộc duy nhất 1 giải trình đang mở.
- Dashboard Nhà hàng (đếm ngược hạn, ô chờ duyệt / bị từ chối cần bổ sung) & trang "Giải trình của tôi".
- **Sản phẩm triển khai:** `releases/v0.2.0/` + migration bổ sung + hướng dẫn cập nhật & rollback.

### Giai đoạn 3 — Xét duyệt & Thông báo (`v0.3.0`)
- Module M7: Hàng đợi duyệt HR, màn hình chi tiết đối chiếu ca cũ → ca mới + zoom ảnh + timeline nhiều vòng, Đồng ý / Từ chối (bắt buộc lý do), duyệt/từ chối hàng loạt, HR sửa trực tiếp (bắt buộc lý do), ghi chú nội bộ HR.
- Gia hạn / mở lại hạn giải trình theo từng nhà hàng, khóa/mở kỳ.
- Module M8: Thông báo Email (SMTP + Queue + Digest) & Trong app (chuông, chưa đọc) tuân thủ cài đặt riêng từng user (`notify_email`, `notify_inapp`); Scheduler tự động nhắc hạn (2 ngày, 1 ngày) & tự chuyển `expired` khi quá hạn.
- Module M11 & M12: Màn hình tra cứu Audit Log đầy đủ, lịch sử từng ô, trang Cấu hình hệ thống (`settings`).
- **Sản phẩm triển khai:** `releases/v0.3.0/` + migration + hướng dẫn cập nhật & rollback.

### Giai đoạn 4 — Báo cáo & Xuất Excel (`v0.4.0`)
- Module M9: Dashboard HR (tiến độ theo nhà hàng, nhà hàng trễ hạn, tỷ lệ duyệt/từ chối), báo cáo ca điều chỉnh lọc theo ngày/nhà hàng/nhân viên/user/loại ca, xuất báo cáo dạng bảng.
- Module M10: Tích hợp `ExcelXmlPatcher` vào Laravel (`ExportExcelService`), hỗ trợ chọn phạm vi (toàn kỳ / theo nhà hàng), tô màu theo loại thay đổi (vàng / xanh dương / cam tùy chọn ô chờ duyệt), chèn comment hợp nhất VML, chế độ dự phòng sheet `Lịch sử điều chỉnh`, cảnh báo xuất tạm khi còn ô chờ duyệt, lưu lịch sử xuất (`export_logs`).
- Bộ test tự động so sánh Import → Export.
- **Sản phẩm triển khai:** `releases/v0.4.0/` + migration + hướng dẫn cập nhật & rollback.

### Giai đoạn 5 — Hoàn thiện, bảo mật & Thí điểm (`v1.0.0`)
- [x] Hoàn thiện PWA (`manifest.json`, Service Worker `sw.js`, trang `offline.html`, bộ icon PNG, nút cài đặt & banner mất mạng).
- [x] Rà soát & tăng cường bảo mật toàn diện (`SecurityHeaders` CSP/XFO/HSTS/no-store, tự đăng xuất khi không hoạt động `EnforceSessionIdleTimeout`, chống IDOR/CSRF/XSS/upload giả MIME, khóa truy cập `backups/`).
- [x] Tối ưu hiệu năng truy vấn (7 composite index DB), cache danh mục & cấu hình (`Setting`, `ShiftCode`) tự làm mới, màn hình giám sát sức khỏe & hàng đợi (`/admin/system-health`), tác vụ dọn dẹp hàng tuần (`shift:cleanup-storage`).
- [x] Bộ script sao lưu tự động & diễn tập khôi phục sandbox trên Windows Server 2016 + XAMPP (`scripts/backup-system.bat`, `scripts/restore-drill.bat`) — đã chạy diễn tập đạt 100%.
- [x] Tài liệu hướng dẫn sử dụng 3 vai trò (`docs/USER_GUIDE.md`) & kế hoạch thí điểm Go-live (`docs/PILOT_UAT_CHECKLIST.md`).
- [x] **Sản phẩm triển khai:** `releases/v1.0.0/` sẵn sàng thí điểm 2–3 nhà hàng & Go-live chính thức.

### Giai đoạn 6 — Mở rộng sau Go-live (`v1.1.0+`)
- Tự động gắn cờ ô nghi sai so với lịch xếp ca dự kiến.
- Đẩy thông báo Web Push / Zalo OA.
- Dashboard KPI chất lượng giải trình, tích hợp phần mềm chấm công/tính lương, lưu trữ lạnh (archive) kỳ cũ.
