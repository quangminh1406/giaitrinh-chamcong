# HƯỚNG DẪN SỬ DỤNG HỆ THỐNG QUẢN LÝ & GIẢI TRÌNH CA LÀM VIỆC

Tài liệu dành cho 3 nhóm người dùng chính: **Quản lý Nhà hàng**, **Nhân sự (HR)** và **Quản trị hệ thống (Admin/IT)**.

---

## PHẦN 1 — DÀNH CHO QUẢN LÝ NHÀ HÀNG

### 1.1. Đăng nhập & Cài ứng dụng lên màn hình chính (PWA)
1. Mở trình duyệt trên điện thoại (Safari trên iPhone / Chrome trên Android) hoặc PC, truy cập địa chỉ website nội bộ.
2. Đăng nhập bằng tên đăng nhập (hoặc email) và mật khẩu được cấp. Lần đầu đăng nhập, hệ thống yêu cầu đổi mật khẩu mới (tối thiểu 8 ký tự).
3. **Cài biểu tượng ra màn hình chính (khuyến nghị):**
   - **Android / PC Chrome:** Nhấn nút **Cài ứng dụng** trên thanh đầu trang (hoặc menu `⋮` → *Thêm vào màn hình chính*).
   - **iPhone Safari:** Nhấn nút **Chia sẻ** (`↑`) ở thanh dưới → chọn **Thêm vào Màn hình chính** → **Thêm**.

### 1.2. Xem Lịch ca làm việc
- Vào **Lịch ca làm việc** (`/roster`):
  - **Trên PC/iPad:** Dạng bảng giống file Excel gốc, cố định cột nhân viên và dòng ngày.
  - **Trên Điện thoại:** Tự động chuyển sang dạng thẻ từng nhân viên dễ chạm.
- Nếu phụ trách nhiều nhà hàng, chọn 1 nhà hàng cụ thể hoặc xem gộp tất cả bằng bộ lọc trên cùng.
- Màu sắc ô ca:
  - **Trắng/Xám nhạt (`OK`):** Ca theo dữ liệu vân tay gốc.
  - **Vàng nhạt (`Chờ duyệt`):** Đã gửi giải trình, đang chờ HR xử lý.
  - **Đỏ nhạt (`Từ chối`):** HR từ chối, cần bấm vào để xem lý do và gửi bổ sung.
  - **Xanh lá (`Đã duyệt`):** HR đã đồng ý và cập nhật ca mới.
  - **Xám đậm (`Quá hạn`):** Đã hết hạn giải trình.

### 1.3. Gửi giải trình 1 ô hoặc nhiều ô cùng lúc
1. **Giải trình 1 ô:** Nhấn trực tiếp vào ô có mã ca cần sửa (lưu ý: ô trống không giải trình được) → khung **Giải trình** mở ra bên phải (PC) hoặc trượt từ dưới lên (Mobile).
   - Chọn **Mã ca đúng** (khác ca hiện tại; có ô tìm nhanh và danh sách mã vừa dùng).
   - Nhập **Lý do giải trình** (bắt buộc — có thể chọn nhanh từ mẫu gợi ý).
   - **Ảnh bằng chứng (không bắt buộc, tối đa 5 ảnh):** Có thể chụp trực tiếp từ camera hoặc chọn từ thư viện; hệ thống tự động nén ảnh ngay trên điện thoại trước khi tải lên.
   - Nếu đang nhập dở bị mất mạng/tắt trang, hệ thống tự **lưu nháp** trên thiết bị và khôi phục lại khi mở lại ô đó.
2. **Giải trình nhiều ô cùng lúc:** Bật nút **Chọn nhiều ô**, tích chọn các ô `OK` cần đổi chung một mã ca/lý do/ảnh bằng chứng → nhấn **Gửi giải trình nhóm**.

### 1.4. Rút giải trình & Gửi bổ sung vòng mới
- **Rút giải trình:** Khi giải trình đang ở trạng thái **Chờ duyệt** (HR chưa xử lý), vào ô đó hoặc trang **Giải trình của tôi** (`/my-explanations`) → nhấn **Rút giải trình**. Ô sẽ quay lại trạng thái gốc.
- **Gửi bổ sung (nhiều vòng):** Khi bị HR từ chối, xem lý do từ chối của HR trong dòng thời gian → nhấn **Gửi bổ sung** để cập nhật mã ca/lý do/ảnh mới (miễn còn trong hạn hoặc đã được HR gia hạn).

### 1.5. Cài đặt thông báo cá nhân
- Vào **Cài đặt thông báo** (`/profile/notification-settings`) để bật/tắt độc lập:
  - Thông báo trong ứng dụng (biểu tượng chuông).
  - Thông báo qua Email (gửi ngay hoặc gộp theo giờ).

---

## PHẦN 2 — DÀNH CHO BỘ PHẬN NHÂN SỰ (HR)

### 2.1. Bật xác thực 2 lớp (2FA)
- Tài khoản HR/Admin bắt buộc bật 2FA bằng ứng dụng **Google Authenticator** hoặc **Microsoft Authenticator** ngay lần đăng nhập đầu tiên.

### 2.2. Upload file Excel dữ liệu vân tay & Mở kỳ mới
1. Vào **Kỳ dữ liệu & Excel** (`/periods`) → chọn file `.xlsx` dữ liệu vân tay → nhấn **Tải lên & Xem trước**.
2. Kiểm tra màn hình **Xem trước**:
   - Hệ thống tự nhận diện sheet `Vân tay`, dòng tiêu đề, các cột ngày, tự lọc dòng lỗi `#N/A` (có nút tải file CSV lỗi nếu cần rà soát).
   - Nhập **Tên kỳ**, **Khoảng ngày thực tế (`Từ ngày → Đến ngày`)**, và **Hạn giải trình mặc định**.
   - Nếu có ngày trùng với kỳ trước, chọn chính sách xử lý chồng lấn (**Bỏ qua ô đã tồn tại** hoặc **Cập nhật ô chưa giải trình** — ô đã `approved` **không bao giờ bị ghi đè**).
3. Nhấn **Xác nhận nhập kỳ** → hệ thống tự mở kỳ và gửi thông báo cho các nhà hàng liên quan.

### 2.3. Xét duyệt giải trình & HR sửa trực tiếp
1. Vào **Hàng đợi duyệt** (`/approvals`): danh sách sắp xếp ưu tiên theo thứ tự gửi trước (FIFO), có bộ lọc theo kỳ, nhà hàng, số vòng, nhân viên.
2. Nhấn vào từng dòng để đối chiếu `Ca gốc → Ca hiện hành → Ca đề nghị`, xem ảnh bằng chứng (bấm vào ảnh để phóng to), xem dòng thời gian các vòng trước.
   - **Đồng ý duyệt:** Hệ thống tự cập nhật `Ca hiện hành` ngay lập tức và giữ nguyên `Ca gốc`.
   - **Từ chối:** Bắt buộc nhập lý do rõ ràng để nhà hàng biết cần bổ sung gì.
   - **Ghi chú nội bộ HR:** Chỉ HR và Admin nhìn thấy, nhà hàng không thấy.
   - **Duyệt / Từ chối hàng loạt:** Tích nhiều dòng trên hàng đợi để xử lý nhanh (từ chối hàng loạt bắt buộc nhập lý do chung).
3. **HR sửa trực tiếp:** Tại **Lịch ca làm việc** (`/roster`), nhấn vào ô bất kỳ → chọn tab **HR sửa trực tiếp**, chọn mã ca mới và nhập lý do (bắt buộc). Ô sửa trực tiếp sẽ được tô **màu xanh dương nhạt** khi xuất Excel để phân biệt với ô nhà hàng giải trình (**màu vàng nhạt**).

### 2.4. Quản lý hạn giải trình, Gia hạn & Khóa kỳ
- Vào chi tiết kỳ (`/periods/{id}`):
  - Gia hạn riêng từng nhà hàng (hoặc mở lại nhà hàng đã quá hạn để nhà hàng bổ sung).
  - Đóng/khóa kỳ khi đã hoàn tất đối soát.

### 2.5. Báo cáo & Xuất Excel giữ nguyên định dạng gốc
1. **Báo cáo & Thống kê (`/reports`):** Lọc theo kỳ, nhà hàng, khoảng ngày, loại ca, trạng thái, nhân viên; nhấn **Xuất báo cáo (.xlsx)** để tải bảng tổng hợp.
2. **Xuất Excel gốc (`/exports`):**
   - Chọn kỳ và phạm vi (**Toàn bộ kỳ** hoặc **1 nhà hàng**).
   - Nếu còn ô đang chờ duyệt, hệ thống hiện cảnh báo và tự gắn hậu tố `_BAN_TAM` nếu bạn chọn xuất sớm.
   - Tùy chọn:
     - **Gồm cả ô Đang chờ duyệt:** Giữ nguyên ca gốc, tô cam nhạt + ghi chú đề nghị.
     - **Chèn ghi chú ô (Comment hợp nhất VML):** Bật mặc định; bảo toàn Form Control, Power Query, merge cells và định dạng gốc.
     - **Thêm sheet phụ "Lịch sử điều chỉnh":** Tắt mặc định để giữ đúng số sheet gốc; bật khi muốn có thêm bảng liệt kê thay đổi.
   - Nhấn **Xuất Excel giữ nguyên định dạng gốc** → tải file về và mở trực tiếp bằng Microsoft Excel.

---

## PHẦN 3 — DÀNH CHO QUẢN TRỊ HỆ THỐNG (ADMIN / IT)

1. **Tài khoản & Phân quyền (`/admin/users`):** Tạo tài khoản Admin / HR / Nhà hàng, gán 1 hoặc nhiều nhà hàng cho mỗi user nhà hàng, khóa tài khoản nghỉ việc, reset 2FA khi người dùng đổi điện thoại.
2. **Cấu hình hệ thống (`/admin/settings`):** Thiết lập hạn mặc định, số ảnh/dung lượng tối đa, thời gian tự đăng xuất khi không hoạt động (phút), thời gian lưu trữ ảnh (tháng), chế độ xuất Excel mặc định và mẫu lý do gợi ý.
3. **Giám sát sức khỏe hệ thống (`/admin/system-health`):** Theo dõi dung lượng ổ đĩa, dung lượng kho tệp riêng (`excel_originals`, `excel_exports`, `evidence`), hàng đợi `jobs` / `failed_jobs` (chạy lại hoặc xóa job lỗi), làm mới cache danh mục, chạy quét/dọn dẹp lưu trữ và xem lịch sử sao lưu.
4. **Nhật ký hệ thống (`/admin/audit`):** Tra cứu toàn bộ thao tác bất biến (đăng nhập, upload, duyệt, từ chối, HR sửa trực tiếp, xuất Excel, xem ảnh bằng chứng, thay đổi cấu hình).
5. **Sao lưu & Diễn tập khôi phục trên Windows Server 2016 + XAMPP:**
   - Sao lưu hằng ngày (Task Scheduler): `scripts\backup-system.bat` (hỗ trợ đồng bộ ra NAS qua tham số `-OffsiteDir "\\NAS\Backups\giaitrinh"`).
   - Diễn tập kiểm chứng khôi phục hằng quý (an toàn 100%, không ảnh hưởng hệ thống đang chạy): `scripts\restore-drill.bat`.
   - Cập nhật mã nguồn an toàn từ GitHub: `DEPLOY_UPDATE.bat` (xem chi tiết tại [DEPLOYMENT.md](file:///D:/giaitrinh-chamcong/DEPLOYMENT.md)).
