# YÊU CẦU CHỨC NĂNG VÀ NGHIỆP VỤ (REQUIREMENTS)

Tài liệu này cụ thể hóa đầy đủ các yêu cầu từ `PLAN.md` và không đơn giản hóa hay lược bỏ bất kỳ quy tắc nghiệp vụ nào đã chốt.

---

## 1. Mục tiêu và phạm vi

Xây dựng **Website Quản lý và Giải trình Ca làm việc** phục vụ ~150 tài khoản gồm 3 nhóm vai trò (**Admin**, **HR**, **Nhà hàng**), hoạt động độc lập trên máy chủ nội bộ Windows Server 2016 + XAMPP, đáp ứng đầy đủ chu trình:

1. HR upload file Excel dữ liệu vân tay → hệ thống đọc, kiểm tra, xem trước, tạo kỳ dữ liệu với khoảng ngày tự do (`date_from → date_to`) và đặt hạn giải trình.
2. Nhà hàng đăng nhập (PC / iPad / điện thoại), xem đúng lịch ca của các nhà hàng mình phụ trách, chọn 1 hoặc nhiều ô sai, nhập lý do + chọn ca đúng (+ ảnh bằng chứng tùy chọn) và gửi giải trình.
3. HR xét duyệt (đồng ý / từ chối bắt buộc lý do / duyệt hàng loạt / sửa trực tiếp bắt buộc lý do). Giải trình bị từ chối cho phép nhà hàng bổ sung nhiều vòng và lưu toàn bộ lịch sử.
4. Hệ thống gửi thông báo qua Email và/hoặc trong ứng dụng theo tùy chọn của từng user, tự động nhắc hạn và khóa khi quá hạn (HR có thể gia hạn/mở lại theo từng nhà hàng).
5. HR xem báo cáo, thống kê và **xuất lại file Excel đúng form gốc**, tô màu và ghi chú rõ các ô đã điều chỉnh.

---

## 2. Các quy tắc nghiệp vụ bất biến (KHÔNG ĐƯỢC THAY ĐỔI)

| Mã | Quy tắc bất biến | Cơ chế đảm bảo |
|---|---|---|
| BR-01 | **Ca gốc (`original_code`) không bao giờ bị sửa** (trừ trường hợp HR chọn ghi đè ô `ok` chưa giải trình khi upload kỳ chồng lấn). | Cột `original_code` tách biệt với `current_code`; mọi thao tác duyệt/sửa trực tiếp chỉ cập nhật `current_code`. |
| BR-02 | **Ca hiện hành (`current_code`) chỉ thay đổi khi được HR duyệt** (hoặc HR sửa trực tiếp có ghi lý do). | Cập nhật trong cùng DB transaction với hành động `approve` hoặc `direct_edit`. |
| BR-03 | **Ô trống không được giải trình.** | Chỉ ô có `original_code IS NOT NULL` và nằm trong `[date_from, date_to]` mới mở được form giải trình (kiểm tra cả UI và Backend). |
| BR-04 | **Mỗi ô có tối đa 1 giải trình đang mở** (`draft`, `pending`, `rejected`) tại một thời điểm. | Khóa dòng (`SELECT ... FOR UPDATE`) + ràng buộc duy nhất ở tầng DB (xem `DATABASE.md`). |
| BR-05 | **Giải trình bị từ chối phải lưu lịch sử và cho phép gửi lại nhiều vòng.** | Mỗi lần gửi/phản hồi là một bản ghi riêng trong `explanation_rounds`, không bao giờ ghi đè vòng cũ. |
| BR-06 | **Bắt buộc lý do + ca đúng (≠ ca hiện tại); ảnh bằng chứng không bắt buộc (0–5 ảnh).** | Form validation + Server request validation. |
| BR-07 | **Từ chối giải trình và HR sửa trực tiếp bắt buộc ghi lý do.** | Server validation bắt buộc `decision_reason` / `reason` không rỗng. |
| BR-08 | **Nhà hàng chỉ xem và thao tác dữ liệu thuộc phạm vi được phân quyền.** | Ép phạm vi ở tầng truy vấn (Query Scope) + Policy trên mọi endpoint, chặn IDOR qua URL/ID. |
| BR-09 | **Mọi thao tác nghiệp vụ quan trọng đều có Audit Log bất biến.** | Bảng `audit_logs` chỉ cho phép `INSERT`, lưu `old_values`, `new_values`, `user_id`, `ip`, `user_agent`. |
| BR-10 | **Không xóa cứng dữ liệu nghiệp vụ.** | Chỉ dùng xóa mềm (`deleted_at`) cho danh mục (`users`, `restaurants`, `employees`); bảng giao dịch không xóa. |
| BR-11 | **Upload chồng lấn không bao giờ ghi đè ô đã `approved`.** | Kiểm tra trạng thái từng ô trong import batch theo lựa chọn của HR (bỏ qua / chỉ cập nhật ô `ok` / hủy). |
| BR-12 | **Mã ca là danh mục mở, tự nạp từ Excel.** | Không hard-code danh sách mã ca hay ràng buộc chuyển đổi; mã lạ tự thêm vào `shift_codes` (`auto_created=1`). |

---

## 3. Danh sách 14 nhóm chức năng / 12 module triển khai

| Module | Tên module | Phạm vi chi tiết | Giai đoạn |
|---|---|---|---|
| M1 | Xác thực & tài khoản | Đăng nhập (email/username), đổi & đặt lại mật khẩu, bắt đổi mật khẩu lần đầu, 2FA TOTP (bắt buộc Admin/HR, tùy chọn Nhà hàng), khóa tài khoản, giới hạn đăng nhập sai, tự hết phiên | GĐ 1 |
| M2 | Phân quyền (RBAC + Scope) | 3 vai trò (`admin`, `hr`, `restaurant`), gán 1 hoặc nhiều nhà hàng cho user (`restaurant_user`), Policy/Gate + Global/Query Scope | GĐ 1 |
| M3 | Danh mục | Quản lý Nhà hàng, Nhân viên (mã chấm công, mã NV, họ tên), Loại ca (tự nạp, ẩn/hiện, nhãn mô tả, thứ tự) | GĐ 1 |
| M4 | Kỳ dữ liệu & Upload Excel | Upload `.xlsx`, lưu file gốc ngoài public + SHA-256 phát hiện trùng, nhận diện header động, lọc dòng lỗi `#N/A`, xem trước + báo cáo cảnh báo/lỗi, đặt khoảng ngày tự do + hạn mặc định/hạn riêng, xử lý chồng lấn, import nền | GĐ 1 |
| M5 | Lịch ca làm việc | Bảng giống Excel trên PC/iPad (sticky họ tên + header ngày + thứ), dạng thẻ theo nhân viên trên Mobile, lọc nhân viên/trạng thái/có giải trình, chọn nhà hàng hoặc xem gộp | GĐ 1 |
| M6 | Giải trình & Ảnh bằng chứng | Side sheet (PC) / Bottom sheet (Mobile), chọn ca đúng (tìm kiếm + gần đây), lý do + gợi ý mẫu, chọn nhiều ô cùng lúc (`group_key`), đính kèm 0–5 ảnh (chụp/chọn, nén client + chuẩn hóa/xóa EXIF server, lưu ngoài public), lưu nháp tự động, rút giải trình khi `pending`, gửi lại khi `rejected`, kiểm tra hạn & khóa lạc quan (`version`) | GĐ 2 |
| M7 | Xét duyệt nhiều vòng | Hàng đợi duyệt (lọc nhà hàng/nhân viên/ngày/vòng), chi tiết đối chiếu ca cũ → ca mới + zoom ảnh + timeline lịch sử vòng, đồng ý / từ chối (bắt buộc lý do), duyệt/từ chối hàng loạt, HR sửa trực tiếp (bắt buộc lý do), ghi chú nội bộ HR, khóa dòng tránh race condition | GĐ 3 |
| M8 | Thông báo & Nhắc hạn | Kênh Email (SMTP qua queue + digest) & Trong ứng dụng (chuông, đếm chưa đọc), mỗi user tự bật/tắt độc lập từng kênh (`notify_email`, `notify_inapp`), scheduler nhắc hạn (trước 2 ngày, 1 ngày) & tự động đóng hạn chuyển `expired` | GĐ 3 |
| M9 | Báo cáo & Thống kê | Dashboard HR (tiến độ theo nhà hàng, trễ hạn, chờ duyệt), Dashboard Nhà hàng (đếm ngược hạn, thống kê ô bị từ chối cần bổ sung), báo cáo danh sách ca điều chỉnh lọc đa chiều, xuất bảng báo cáo | GĐ 4 |
| M10 | Xuất Excel giữ form gốc | Vá trực tiếp XML file gốc (`ZipArchive`), tô màu ô đã duyệt (vàng), HR sửa trực tiếp (xanh dương), tùy chọn ô chờ duyệt (cam), chèn ghi chú ô (comment hợp nhất VML), phương án dự phòng sheet phụ `Lịch sử điều chỉnh`, cảnh báo xuất tạm nếu còn ô chờ duyệt | GĐ 4 |
| M11 | Nhật ký & Lịch sử | Xem `audit_logs` toàn hệ thống (Admin/HR), xem lịch sử thay đổi chi tiết của từng ô ca và từng giải trình | GĐ 1 → GĐ 3 |
| M12 | Cấu hình hệ thống | Quản lý `settings`: giới hạn số ảnh, dung lượng ảnh, mẫu lý do gợi ý, giờ nhắc hạn, cấu hình SMTP (lưu an toàn), chính sách lưu trữ ảnh | GĐ 3 → GĐ 5 |
| — | PWA & Tối ưu vận hành | Web App Manifest, Service Worker cơ bản (icon màn hình chính, hỗ trợ trải nghiệm di động), sao lưu & khôi phục, rà soát bảo mật | GĐ 5 |

---

## 4. Yêu cầu phi chức năng

1. **Hiệu năng:**
   - Quy mô ~150 tài khoản, tải đỉnh sát hạn giải trình.
   - Tải lịch ca theo `(period_id, restaurant_id)` (~30–50 nhân viên × tối đa 31 ngày): thời gian phản hồi mục tiêu < 1 giây.
   - Import ~1.100 dòng (~21.500 ô có ca): chạy nền qua Queue, hoàn tất trong vài giây đến < 60 giây, có tiến độ hiển thị.
   - Xuất Excel ~1.100 dòng: hoàn tất < 5 giây.
2. **Giao diện & Trải nghiệm (UI/UX):**
   - Tiếng Việt 100%, định dạng ngày `dd/MM/yyyy`, giờ `HH:mm`.
   - Mobile-first, nút thao tác tối thiểu `44×44 px`, cỡ chữ tối thiểu `14px` trên di động.
   - Trạng thái có cả màu sắc, biểu tượng và nhãn chữ nhất quán (`OK`, `PENDING`, `REJECTED`, `APPROVED`, `EXPIRED`, `EMPTY`).
3. **Bảo mật:**
   - Mật khẩu băm `bcrypt`/`argon2id`, CSRF, chống XSS/SQLi, rate limit đăng nhập sai, session timeout.
   - Ảnh bằng chứng và file Excel gốc lưu **ngoài thư mục `public/`**, chỉ truy xuất qua controller có kiểm quyền.
   - Không commit `.env`, mật khẩu SMTP hay thông tin nhạy cảm vào source code.
4. **Tính tương thích hạ tầng:**
   - Chạy ổn định trên **Windows Server 2016 + XAMPP** hiện có mà **không ảnh hưởng IC Checklist**.
   - Có thể triển khai từng phần bằng cách copy gói release lên máy chủ.

---

## 5. Các vấn đề mở từ Mục 13 (`PLAN.md`) cần người dùng xác nhận trong Giai đoạn 0

Trước khi vào Giai đoạn 1, đề nghị xác nhận (có kèm giá trị đề xuất mặc định nếu bạn đồng ý):

| # | Câu hỏi | Giá trị đề xuất mặc định |
|---|---|---|
| Q1 | HR tự nhập khoảng ngày `date_from → date_to` khi upload (hệ thống tự gợi ý từ tên file)? | **Có** (theo đề xuất `PLAN.md`). |
| Q2 | Có xảy ra trường hợp 1 nhân viên làm ở 2 nhà hàng khác nhau trong **cùng một kỳ** không? | Mặc định 1 nhân viên/1 nhà hàng/1 kỳ (nếu file có 2 dòng trùng mã chấm công khác nhà hàng thì cảnh báo khi preview). Nếu thực tế có điều chuyển giữa kỳ, cần đổi khóa duy nhất của `shift_records` sang `(period_id, employee_id, restaurant_id, work_date)`. |
| Q3 | Hạn giải trình mặc định là bao nhiêu ngày và tính theo giờ cụ thể (vd `23:59`)? | Đề xuất mặc định **3 ngày** sau khi mở kỳ, kết thúc lúc `23:59`, HR sửa được từng kỳ và từng nhà hàng. |
| Q4 | Giới hạn ảnh đính kèm mỗi lần gửi? | Đề xuất tối đa **5 ảnh/lần gửi**, dung lượng tối đa **5 MB/ảnh** trước khi nén ở server (client nén xuống ~150–400 KB trước khi upload). |
| Q5 | Thông tin SMTP gửi email thông báo của công ty? | Cần xác nhận khi đến Giai đoạn 3 (có thể thử với Mailpit/log ở GĐ 1–2). |
| Q6 | Tên miền / cổng / cách truy cập từ ngoài (HTTPS) hiện đang dùng cho IC Checklist? | Cần kết quả từ `scripts/check-server-env.bat` và thông tin IT (subdomain mới như `giaitrinh.tencongty.vn` hay cổng riêng). **Lưu ý:** Camera điện thoại & PWA bắt buộc HTTPS. |
| Q7 | Mẫu lý do giải trình thường gặp của HR? | Đề xuất cấu hình động trong `settings` (VD: "Quên chấm vân tay", "Máy vân tay lỗi", "Đổi ca đột xuất", "Đi hỗ trợ nhà hàng khác"). |
| Q8 | File Excel thực tế `DLVT_từ_1_11_đến_hết_17_11.xlsx` (và 1–2 kỳ khác)? | Đề nghị chạy thử `poc\excel-patch\run_poc.bat` trên file thật và mở bằng Microsoft Excel để chốt hoàn toàn rủi ro Excel. |
| Q9 | Dữ liệu chuyển đổi ban đầu (danh sách nhà hàng, user, gán quyền)? | Đề xuất hỗ trợ **import CSV/Excel danh sách tài khoản & gán nhà hàng** ngay trong GĐ 1 hoặc GĐ 2 nếu có ~150 tài khoản. |
