# KẾ HOẠCH PHÁT TRIỂN WEBSITE QUẢN LÝ VÀ GIẢI TRÌNH CA LÀM VIỆC

> Mô hình tham chiếu: IC Checklist (giao diện dạng checklist, thao tác nhanh, dùng tốt trên PC / iPad / điện thoại).
> Phiên bản: 1.0 – bản tổng hợp sau khi đã chốt các câu hỏi nghiệp vụ.

---

## MỤC LỤC

0. Tóm tắt điều hành và các quyết định đã chốt
1. Phân tích nghiệp vụ và quy trình
2. Thiết kế giao diện và trải nghiệm người dùng (UI/UX)
3. Thiết kế cơ sở dữ liệu
4. Các chức năng và module
5. Quy trình giải trình và xét duyệt nhiều vòng
6. Xử lý Excel đầu vào và xuất Excel giữ nguyên định dạng
7. Hệ thống phân quyền
8. Công nghệ, kiến trúc và triển khai (máy chủ nội bộ)
9. Lộ trình triển khai theo giai đoạn
10. Tính năng đảm bảo vận hành ổn định và mở rộng
11. Kiểm thử và nghiệm thu
12. Rủi ro và biện pháp giảm thiểu
13. Các vấn đề còn mở
- Phụ lục A: Phân tích file Excel mẫu
- Phụ lục B: Ma trận phân quyền chi tiết
- Phụ lục C: Danh sách màn hình
- Phụ lục D: Danh sách tuyến (route) chính

---

## 0. TÓM TẮT ĐIỀU HÀNH VÀ CÁC QUYẾT ĐỊNH ĐÃ CHỐT

### 0.1 Mục tiêu
Xây dựng website giúp **bộ phận Nhân sự (HR)** và **các nhà hàng** phối hợp kiểm tra, giải trình, phê duyệt và quản lý dữ liệu ca làm việc (dữ liệu vân tay/chấm công) nhanh, minh bạch, có lưu vết đầy đủ, và xuất lại file Excel đúng form gốc.

### 0.2 Luồng tổng quát

```
HR upload Excel ──► Hệ thống đọc & hiển thị ──► HR đặt khoảng ngày + hạn giải trình
        │
        ▼
Nhà hàng xem lịch ca ──► chọn ô sai ──► nhập lý do (+ ảnh tùy chọn) + chọn ca đúng ──► Gửi
        │
        ▼
HR xem xét ──► Đồng ý  ──► ca được cập nhật tự động
           └─► Từ chối (+ lý do) ──► nhà hàng giải trình bổ sung ──► (lặp lại)
        │
        ▼
Hoàn tất ──► HR xuất Excel (giữ form gốc, tô màu + ghi chú các ô đã sửa) ──► lưu lịch sử
```

### 0.3 Bảng quyết định đã chốt

| # | Nội dung | Quyết định |
|---|----------|-----------|
| 1 | Mã ca (S/P/N/T…) | Tạm giữ nguyên, **không diễn giải/hạn chế**. Coi là danh mục mở, tự nạp từ file upload; khi giải trình có thể chọn bất kỳ mã nào trong danh mục |
| 2 | Ô trống (không có ca) | **Không** được giải trình |
| 3 | Ảnh bằng chứng | **Không bắt buộc**; có thể chỉ nhập lý do. Đính kèm 0–N ảnh, ảnh tự nén |
| 4 | Phạm vi user nhà hàng | 1 user phụ trách **1 hoặc nhiều** nhà hàng |
| 5 | Người duyệt | **Chỉ một vai trò HR duyệt**, không có luồng nhiều HR/nhiều cấp duyệt |
| 6 | Thông báo | Mỗi user tự chọn: **không nhận / email / trong app** (có thể chọn cả hai) |
| 7 | Quy mô | ~**150 tài khoản** |
| 8 | Tần suất upload | **Không cố định**: có thể theo tuần, 2 tuần hoặc tháng → kỳ dữ liệu có khoảng ngày tự do |
| 9 | File xuất | **Giữ form gốc** và **phân biệt ô đã sửa** (tô màu + ghi chú ô) |
| 10 | Máy chủ | **Nội bộ (on-premises)** |

### 0.4 Tóm tắt giải pháp kỹ thuật
- **Laravel (PHP 8.2+)** theo kiểu *modular monolith*, giao diện **Blade + Livewire + Alpine.js**, **Bootstrap 5 hoặc Tailwind**, làm **PWA**.
- **MariaDB/MySQL**, hàng đợi (queue) dùng driver database.
- **PhpSpreadsheet** để đọc Excel; **vá trực tiếp XML của file gốc** (ZipArchive) để xuất, nhằm giữ nguyên mọi thành phần của file.
- Ảnh: **nén ở trình duyệt + chuẩn hóa lại ở máy chủ**, lưu ngoài thư mục public.
- Triển khai trên máy chủ nội bộ, ưu tiên **Linux (Nginx + PHP-FPM)**, truy cập từ ngoài qua **HTTPS + reverse proxy**.

---

## 1. PHÂN TÍCH NGHIỆP VỤ VÀ QUY TRÌNH

### 1.1 Các bên liên quan

| Vai trò | Mô tả | Mục tiêu chính |
|---------|-------|----------------|
| **Admin** | Quản trị hệ thống | Quản lý tài khoản, phân quyền, danh mục, cấu hình, nhật ký |
| **HR (Nhân sự)** | Chủ sở hữu dữ liệu ca làm việc | Upload dữ liệu, đặt hạn, duyệt giải trình, xuất báo cáo/Excel |
| **Nhà hàng** | Người kiểm tra ca của nhân viên tại nhà hàng mình | Phát hiện ca sai, giải trình đúng hạn, bổ sung khi bị từ chối |

### 1.2 Khái niệm cốt lõi

| Khái niệm | Định nghĩa |
|-----------|-----------|
| **Kỳ dữ liệu (Period)** | Một lần upload file Excel, gắn với khoảng ngày `date_from → date_to` do HR nhập (tuần, 2 tuần, tháng…) |
| **Bản ghi ca (Shift record)** | Một ô = (nhân viên, ngày) trong một kỳ. Có `ca gốc` (bất biến) và `ca hiện hành` (đổi sau khi duyệt) |
| **Giải trình (Explanation)** | Yêu cầu điều chỉnh một bản ghi ca. Mỗi bản ghi tối đa 1 giải trình đang mở tại một thời điểm |
| **Vòng (Round)** | Một lần nhà hàng gửi + một lần HR phản hồi. Giải trình bị từ chối thì tạo vòng mới, không ghi đè vòng cũ |
| **Hạn giải trình (Deadline)** | Thời điểm hết hạn gửi giải trình, đặt theo kỳ và có thể gia hạn riêng từng nhà hàng |
| **Loại ca (Shift code)** | Mã ca trong ô Excel (ví dụ `S9`, `P4`, `N10`, `T`). Danh mục mở, không gắn nghĩa |

### 1.3 Vòng đời của một kỳ dữ liệu

```
NHÁP ──(HR xác nhận nhập)──► ĐANG MỞ GIẢI TRÌNH ──(hết hạn / HR đóng)──► ĐÃ KHÓA
                                      │                                        │
                                      └──────(HR gia hạn / mở lại)◄───────────┘
                                                                               │
                                                      (HR duyệt xong) ──► HOÀN TẤT ──► (xuất Excel)
```

Trạng thái được theo dõi **ở hai cấp**: cấp kỳ (`periods.status`) và cấp từng nhà hàng trong kỳ (`period_restaurants.status`), vì mỗi nhà hàng có thể có hạn khác nhau.

### 1.4 Trạng thái của một ô ca (shift record)

| Trạng thái | Ý nghĩa | Màu gợi ý |
|-----------|---------|-----------|
| `OK` | Chưa có giải trình | Trung tính |
| `PENDING` | Đã gửi, chờ HR duyệt | Vàng |
| `REJECTED` | HR từ chối, cần bổ sung | Đỏ |
| `APPROVED` | Đã duyệt, ca đã đổi | Xanh lá |
| `EXPIRED` | Quá hạn, không còn giải trình được | Xám đậm |
| `EMPTY` | Ô trống – không giải trình | Xám nhạt |

### 1.5 Quy tắc nghiệp vụ

**Dữ liệu**
1. Ca gốc (`original_code`) **không bao giờ bị sửa**; mọi thay đổi chỉ tác động `current_code`.
2. Ô trống trong file gốc **không được giải trình** (không tạo bản ghi có thể chỉnh sửa; hiển thị xám).
3. Chỉ các ngày nằm trong `date_from → date_to` của kỳ mới được giải trình (file có thể chứa cột ngày 1–31 nhưng chỉ một phần có dữ liệu).
4. Mã ca lạ gặp khi import: tự thêm vào danh mục (trạng thái hoạt động), có ghi chú trong báo cáo import.

**Giải trình**
5. Mỗi ô tại một thời điểm có **tối đa 1 giải trình đang mở** (`PENDING` hoặc `REJECTED`).
6. Bắt buộc: **lý do** + **ca đúng** (khác ca hiện tại). **Ảnh không bắt buộc** (0–5 ảnh/lần gửi).
7. Chỉ gửi/gửi lại được khi kỳ và nhà hàng còn trong hạn (hoặc HR đã gia hạn).
8. Nhà hàng có thể **rút** giải trình khi đang `PENDING` (chưa được xử lý).
9. Một lần có thể giải trình **nhiều ô** cùng lý do/bằng chứng (hệ thống tạo giải trình riêng cho từng ô nhưng dùng chung lý do và ảnh).

**Xét duyệt**
10. Chỉ HR/Admin được duyệt. Từ chối **bắt buộc** nhập lý do.
11. Duyệt xong thì `current_code` cập nhật ngay, trong cùng một giao dịch DB.
12. HR có thể **sửa trực tiếp** một ô (bắt buộc ghi lý do, vào nhật ký, ghi nhận như một thay đổi do HR).
13. Mọi thao tác đều ghi nhật ký; **không xóa cứng** dữ liệu nghiệp vụ.

**Upload lại / chồng lấn**
14. Upload kỳ có khoảng ngày trùng kỳ trước: hệ thống cảnh báo và cho HR chọn xử lý (xem mục 6.3). **Không bao giờ ghi đè ô đã `APPROVED`**.

### 1.6 Các tình huống ngoại lệ cần xử lý

| Tình huống | Cách xử lý |
|-----------|-----------|
| Nhân viên chuyển nhà hàng giữa các kỳ | `shift_records.restaurant_id` lưu theo từng kỳ |
| Nhân viên mới/không có trong danh mục | Tự tạo từ file upload (theo mã chấm công/mã NV) |
| Cùng mã chấm công nhưng đổi tên | Cập nhật tên, ghi nhật ký, không tạo bản ghi trùng |
| Hết hạn nhưng chưa gửi kịp | HR gia hạn theo nhà hàng |
| Giải trình hết hạn khi đang `REJECTED` | Chuyển `EXPIRED`, HR có thể mở lại |
| Hai tab/thiết bị cùng thao tác 1 ô | Khóa lạc quan (version) – báo "dữ liệu đã thay đổi" |
| HR duyệt đúng lúc nhà hàng rút | Khóa dòng khi duyệt; trạng thái nào tới trước thắng |
| Ảnh quá lớn/sai định dạng | Từ chối với thông báo rõ, gợi ý chụp lại |
| Mất mạng khi gửi | Giữ nội dung form trong trình duyệt, cho phép gửi lại |

---

## 2. THIẾT KẾ GIAO DIỆN VÀ TRẢI NGHIỆM (UI/UX)

### 2.1 Nguyên tắc
- **Mobile-first**, đồng thời tối ưu cho iPad và PC.
- Thao tác chính tối đa **3 chạm**; nút bấm lớn (≥ 44px).
- Màu theo trạng thái nhất quán toàn hệ thống; không chỉ dựa vào màu (kèm biểu tượng/nhãn chữ).
- Tải nhanh, phản hồi tức thời; hiển thị trạng thái đang xử lý.
- Ngôn ngữ giao diện: tiếng Việt, định dạng ngày `dd/MM/yyyy`.

### 2.2 Bố cục theo thiết bị

| Thiết bị | Bố cục |
|----------|--------|
| PC (≥ 1200px) | Thanh bên trái + vùng nội dung; lịch ca dạng bảng đầy đủ |
| iPad (768–1199px) | Thanh bên thu gọn (icon); bảng lịch có cuộn ngang, cột cố định |
| Điện thoại (< 768px) | Thanh điều hướng dưới (bottom nav); lịch ca chuyển sang **dạng thẻ theo nhân viên** |

### 2.3 Màn hình lịch ca (trọng tâm của hệ thống)

**PC/iPad – dạng bảng giống Excel gốc**
- Hàng = nhân viên, cột = ngày trong kỳ.
- Cố định (sticky) cột họ tên và hàng ngày; có hiển thị thứ trong tuần.
- Ô hiển thị mã ca, viền/màu theo trạng thái.
- Bộ lọc nhanh: tìm nhân viên, trạng thái, chỉ hiển thị ô có giải trình.
- Chạm/bấm vào ô → mở **ngăn trượt (side/bottom sheet)** giải trình.

**Điện thoại – dạng thẻ**
- Mỗi nhân viên là một thẻ; bên trong là dải ngày cuộn ngang theo tuần.
- Chạm vào ngày → mở bottom sheet.

**Ngăn giải trình gồm:**
1. Thông tin: nhân viên, ngày, ca hiện tại.
2. Chọn **ca đúng** (danh sách có ô tìm kiếm; các ca dùng gần đây hiển thị trước).
3. **Lý do** (ô văn bản, kèm gợi ý mẫu lý do thường dùng).
4. **Ảnh** (tùy chọn): nút *Chụp ảnh* và *Chọn từ thư viện*; hiển thị ảnh thu nhỏ, bấm để xóa.
5. Nút **Gửi**; nếu đã có vòng trước thì hiển thị lịch sử (lý do từ chối của HR).

**Chọn nhiều ô:** chế độ "Chọn nhiều" cho phép tick nhiều ô rồi nhập lý do/ảnh một lần.

### 2.4 Màn hình theo vai trò

**Nhà hàng**
- *Trang chủ:* kỳ đang mở, **đếm ngược hạn**, số ô đã giải trình / chờ duyệt / **bị từ chối cần bổ sung**.
- *Chọn nhà hàng* (nếu phụ trách nhiều): bộ chọn ở đầu trang, có chế độ xem gộp.
- *Lịch ca*, *Danh sách giải trình của tôi*, *Thông báo*, *Cài đặt thông báo*.

**HR**
- *Dashboard:* tiến độ theo nhà hàng (bảng/biểu đồ), nhà hàng trễ hạn, số giải trình chờ duyệt.
- *Hàng đợi duyệt:* danh sách giải trình chờ, lọc theo nhà hàng/nhân viên/ngày.
- *Màn hình duyệt:* ca cũ → ca mới, lý do, ảnh phóng to (zoom), lịch sử các vòng; nút **Đồng ý / Từ chối** (từ chối bắt buộc nhập lý do); duyệt hàng loạt.
- *Quản lý kỳ:* upload, xem trước, đặt khoảng ngày, hạn, gia hạn, đóng/mở lại.
- *Báo cáo*, *Xuất Excel*.

**Admin**
- Tài khoản & phân quyền, gán nhà hàng cho user, danh mục nhà hàng/ca/nhân viên, cấu hình hệ thống, nhật ký.

### 2.5 Thành phần giao diện dùng chung
Thanh tìm kiếm/bộ lọc nhất quán; huy hiệu trạng thái (badge); chuông thông báo; hộp xác nhận cho thao tác quan trọng; trạng thái rỗng (empty state) có hướng dẫn; thông báo lỗi dễ hiểu bằng tiếng Việt.

### 2.6 Khả năng tiếp cận và hiệu năng
- Độ tương phản đủ; cỡ chữ tối thiểu 14px trên điện thoại.
- Tải phân trang/lazy cho danh sách dài; lịch ca tải theo nhà hàng + kỳ (mỗi nhà hàng khoảng 30–50 dòng nên rất nhẹ).
- PWA: cài lên màn hình chính, có biểu tượng, chạy toàn màn hình.

---

## 3. THIẾT KẾ CƠ SỞ DỮ LIỆU

### 3.1 Sơ đồ quan hệ (rút gọn)

```
users ─┬─< restaurant_user >─ restaurants
       │
       └─< notification_settings
periods ─< period_restaurants >─ restaurants
periods ─< import_batches
periods ─< shift_records >─ employees
shift_records ─< explanations ─< explanation_rounds ─< evidence_files
shift_codes (danh mục)           audit_logs (mọi bảng)        notifications
```

### 3.2 Danh sách bảng và ý nghĩa

#### `users`
| Cột | Kiểu | Ghi chú |
|-----|------|---------|
| id | BIGINT PK | |
| name | VARCHAR(150) | |
| email | VARCHAR(190) UNIQUE | Dùng đăng nhập và gửi thông báo |
| username | VARCHAR(60) UNIQUE NULL | Tùy chọn |
| password | VARCHAR(255) | Băm bcrypt/argon2 |
| role | ENUM('admin','hr','restaurant') | Hoặc dùng bảng roles |
| is_active | TINYINT(1) | Khóa tài khoản |
| two_factor_secret | TEXT NULL | Cho Admin/HR |
| last_login_at | DATETIME NULL | |
| notify_email | TINYINT(1) DEFAULT 1 | Cho phép email |
| notify_inapp | TINYINT(1) DEFAULT 1 | Cho phép thông báo trong app |
| created_at / updated_at | DATETIME | |

> Tùy chọn "không nhận thông báo" = cả `notify_email` và `notify_inapp` đều tắt. Thông báo bắt buộc (ví dụ đặt lại mật khẩu) vẫn gửi.

#### `restaurants`
| Cột | Kiểu | Ghi chú |
|-----|------|---------|
| id | BIGINT PK | |
| code | VARCHAR(60) UNIQUE | Ví dụ `WL05-HN.05` |
| name | VARCHAR(190) | Tên hiển thị |
| is_active | TINYINT(1) | |

#### `restaurant_user` (nhiều-nhiều)
| Cột | Kiểu |
|-----|------|
| user_id | BIGINT FK |
| restaurant_id | BIGINT FK |
| PRIMARY KEY (user_id, restaurant_id) | |

#### `employees`
| Cột | Kiểu | Ghi chú |
|-----|------|---------|
| id | BIGINT PK | |
| att_code | VARCHAR(30) UNIQUE | Mã chấm công (cột A) |
| emp_code | VARCHAR(30) NULL | Mã nhân viên (cột B) |
| full_name | VARCHAR(190) | |
| is_active | TINYINT(1) | |

#### `shift_codes` (danh mục loại ca)
| Cột | Kiểu | Ghi chú |
|-----|------|---------|
| id | BIGINT PK | |
| code | VARCHAR(20) UNIQUE | `S9`, `P4`, `T`… |
| label | VARCHAR(190) NULL | Mô tả (HR điền sau, không bắt buộc) |
| sort_order | INT | |
| is_active | TINYINT(1) | Ẩn mã không còn dùng khi chọn |
| auto_created | TINYINT(1) | Tạo tự động từ import |

#### `periods` (kỳ dữ liệu)
| Cột | Kiểu | Ghi chú |
|-----|------|---------|
| id | BIGINT PK | |
| name | VARCHAR(190) | Ví dụ "Vân tay 01/11–17/11/2026" |
| date_from | DATE | Do HR nhập |
| date_to | DATE | |
| status | ENUM('draft','open','locked','completed') | |
| default_deadline | DATETIME NULL | Hạn mặc định |
| created_by | BIGINT FK | |
| created_at / updated_at | DATETIME | |

#### `period_restaurants`
| Cột | Kiểu | Ghi chú |
|-----|------|---------|
| id | BIGINT PK | |
| period_id | BIGINT FK | |
| restaurant_id | BIGINT FK | |
| deadline | DATETIME NULL | Hạn riêng (ghi đè mặc định) |
| status | ENUM('not_started','in_progress','submitted','completed') | |
| UNIQUE (period_id, restaurant_id) | | |

#### `import_batches`
| Cột | Kiểu | Ghi chú |
|-----|------|---------|
| id | BIGINT PK | |
| period_id | BIGINT FK | |
| file_name | VARCHAR(255) | |
| file_hash | CHAR(64) | SHA-256, phát hiện upload trùng |
| stored_path | VARCHAR(500) | **File gốc**, dùng làm khuôn khi xuất |
| sheet_name | VARCHAR(100) | |
| header_row | INT | Dòng tiêu đề đã nhận diện |
| row_count / cell_count | INT | |
| warnings / errors | JSON | Báo cáo kiểm tra |
| status | ENUM('uploaded','previewed','imported','failed') | |
| uploaded_by | BIGINT FK | |
| created_at | DATETIME | |

#### `shift_records` (bảng lớn nhất)
| Cột | Kiểu | Ghi chú |
|-----|------|---------|
| id | BIGINT PK | |
| period_id | BIGINT FK | |
| import_batch_id | BIGINT FK | |
| employee_id | BIGINT FK | |
| restaurant_id | BIGINT FK | Theo kỳ |
| work_date | DATE | |
| original_code | VARCHAR(20) NULL | **Bất biến**; NULL = ô trống |
| current_code | VARCHAR(20) NULL | Sau khi duyệt |
| status | ENUM('ok','pending','rejected','approved','expired') | |
| src_row | INT | Vị trí dòng trong file gốc |
| src_col | INT | Vị trí cột trong file gốc |
| version | INT DEFAULT 1 | Khóa lạc quan |
| UNIQUE (period_id, employee_id, work_date) | | |
| INDEX (restaurant_id, period_id) | | |
| INDEX (status) | | |
| INDEX (work_date) | | |

> Quy mô tham khảo: ~1.100 nhân viên × tối đa 31 ngày ≈ 34.000 ô/kỳ; chỉ ô có ca (~21.000 ở file mẫu) mới giải trình được. Hoàn toàn nhẹ với MariaDB.

#### `explanations`
| Cột | Kiểu | Ghi chú |
|-----|------|---------|
| id | BIGINT PK | |
| shift_record_id | BIGINT FK | |
| status | ENUM('draft','pending','rejected','approved','withdrawn','expired') | |
| current_round | INT | Số vòng hiện tại |
| requested_code | VARCHAR(20) | Ca đang đề nghị |
| group_key | CHAR(26) NULL | Gom các ô gửi cùng lúc (ULID) |
| created_by | BIGINT FK | |
| created_at / updated_at | DATETIME | |
| **Ràng buộc:** chỉ 1 giải trình đang mở trên mỗi `shift_record_id` (kiểm tra ở tầng ứng dụng + khóa dòng khi gửi) | | |

#### `explanation_rounds`
| Cột | Kiểu | Ghi chú |
|-----|------|---------|
| id | BIGINT PK | |
| explanation_id | BIGINT FK | |
| round_no | INT | 1, 2, 3… |
| requested_code | VARCHAR(20) | |
| reason | TEXT | Lý do của nhà hàng |
| submitted_by | BIGINT FK | |
| submitted_at | DATETIME | |
| decision | ENUM('pending','approved','rejected') | |
| decision_reason | TEXT NULL | Bắt buộc khi từ chối |
| decided_by | BIGINT FK NULL | |
| decided_at | DATETIME NULL | |
| UNIQUE (explanation_id, round_no) | | |

#### `evidence_files`
| Cột | Kiểu | Ghi chú |
|-----|------|---------|
| id | BIGINT PK | |
| round_id | BIGINT FK | Gắn vào vòng nào |
| path | VARCHAR(500) | Ngoài thư mục public |
| thumb_path | VARCHAR(500) | |
| original_size / stored_size | INT | Theo dõi hiệu quả nén |
| mime | VARCHAR(60) | |
| width / height | INT | |
| sha256 | CHAR(64) | Phát hiện trùng/toàn vẹn |
| uploaded_by | BIGINT FK | |
| created_at | DATETIME | |

#### `audit_logs`
| Cột | Kiểu | Ghi chú |
|-----|------|---------|
| id | BIGINT PK | |
| user_id | BIGINT NULL | |
| action | VARCHAR(60) | `explanation.submit`, `explanation.approve`, `period.import`… |
| entity_type / entity_id | VARCHAR / BIGINT | |
| old_values / new_values | JSON | |
| ip / user_agent | VARCHAR | |
| created_at | DATETIME | |
| INDEX (entity_type, entity_id), INDEX (user_id), INDEX (created_at) | | Bảng chỉ thêm, không sửa/xóa |

#### `notifications`
| Cột | Kiểu | Ghi chú |
|-----|------|---------|
| id | CHAR(36) PK | |
| user_id | BIGINT FK | |
| type | VARCHAR(60) | |
| data | JSON | |
| read_at | DATETIME NULL | |
| created_at | DATETIME | |

#### `settings`
Khóa-giá trị cho cấu hình (số ảnh tối đa, giới hạn dung lượng, giờ nhắc hạn, SMTP…).

### 3.3 Nguyên tắc dữ liệu
- Khóa ngoại + ràng buộc UNIQUE đầy đủ; bảng chính dùng `utf8mb4_unicode_ci`.
- **Xóa mềm** (`deleted_at`) cho `users`, `restaurants`, `employees`; dữ liệu nghiệp vụ không xóa.
- Lịch sử nằm ở `explanation_rounds` và `audit_logs`; **không ghi đè**.
- Dùng giao dịch (transaction) cho các thao tác: gửi giải trình, duyệt/từ chối, import.
- Sao lưu hằng ngày (xem mục 8.6).

---

## 4. CÁC CHỨC NĂNG VÀ MODULE

| # | Module | Chức năng chính | Vai trò |
|---|--------|-----------------|---------|
| M1 | Xác thực & tài khoản | Đăng nhập, đổi/đặt lại mật khẩu, 2FA (Admin/HR), khóa tài khoản, hết phiên tự đăng xuất | Tất cả |
| M2 | Phân quyền | Vai trò, policy, gán nhà hàng cho user | Admin |
| M3 | Danh mục | Nhà hàng, nhân viên, loại ca (tự nạp + HR ẩn/hiện, thêm mô tả) | Admin/HR |
| M4 | Kỳ dữ liệu & Upload | Upload Excel, kiểm tra, xem trước, đặt khoảng ngày + hạn, gia hạn, đóng/mở lại, xử lý chồng lấn | HR |
| M5 | Lịch ca | Hiển thị theo kỳ/nhà hàng/nhân viên, giống Excel gốc; chế độ thẻ trên điện thoại | Tất cả (theo quyền) |
| M6 | Giải trình | Form giải trình, chọn nhiều ô, ảnh (chụp/chọn/nén), rút giải trình, xem lịch sử | Nhà hàng |
| M7 | Xét duyệt | Hàng đợi, xem chi tiết, đồng ý/từ chối, duyệt hàng loạt, sửa trực tiếp | HR |
| M8 | Thông báo | Email + trong app, người dùng tự chọn, nhắc hạn | Tất cả |
| M9 | Báo cáo | Báo cáo ca chỉnh sửa, thống kê, bộ lọc, xuất | HR/Admin (+ nhà hàng xem phạm vi mình) |
| M10 | Xuất Excel | Xuất giữ form gốc, tô màu/ghi chú ô đã sửa | HR |
| M11 | Nhật ký & lịch sử | Xem audit log, lịch sử từng ô | Admin/HR |
| M12 | Cấu hình hệ thống | SMTP, giới hạn ảnh, mẫu lý do, giờ nhắc | Admin |

### 4.1 Chi tiết các module quan trọng

**M4 – Upload & kỳ dữ liệu**
1. HR chọn file → hệ thống lưu file gốc, tính hash, phát hiện trùng.
2. Phân tích: nhận diện sheet/dòng tiêu đề, cột ngày, danh sách nhà hàng, nhân viên, mã ca.
3. Hiển thị **bản xem trước**: số nhà hàng/nhân viên/ô, mã ca mới, cảnh báo, dòng lỗi.
4. HR nhập tên kỳ, **khoảng ngày** (gợi ý từ tên file), hạn mặc định, tùy chọn hạn riêng từng nhà hàng.
5. Xác nhận → nhập bằng hàng đợi nền, có thanh tiến độ; xong thì chuyển `open` và thông báo.

**M6 – Giải trình**
- Chỉ ô có ca mới bấm được; ô trống bị vô hiệu hóa.
- Kiểm tra: còn hạn, đúng phạm vi nhà hàng, ca mới ≠ ca hiện tại, lý do không rỗng.
- Lưu nháp tự động (tránh mất nội dung khi mất mạng).

**M7 – Xét duyệt**
- Hàng đợi sắp theo thời gian gửi; hiển thị số vòng.
- Duyệt hàng loạt chỉ áp dụng cho các giải trình HR đã chọn; từ chối hàng loạt vẫn phải nhập lý do chung.
- Có ghi chú nội bộ của HR (nhà hàng không thấy) – tùy chọn.

**M8 – Thông báo (người dùng tự chọn)**

| Sự kiện | Người nhận | Kênh |
|---------|-----------|------|
| Kỳ mở giải trình | Nhà hàng được gán | Theo cài đặt user |
| Sắp hết hạn (2 ngày, 1 ngày) | Nhà hàng chưa xong | Theo cài đặt |
| Có giải trình mới | HR | Theo cài đặt |
| Giải trình được duyệt | Người gửi | Theo cài đặt |
| Giải trình bị từ chối | Người gửi | Theo cài đặt |
| Hết hạn / được gia hạn | Nhà hàng liên quan | Theo cài đặt |

- Email gửi qua hàng đợi, có thử lại; hỗ trợ **gửi gộp (digest)** để tránh spam.
- Thông báo trong app: biểu tượng chuông, đếm chưa đọc, đánh dấu đã đọc.

---

## 5. QUY TRÌNH GIẢI TRÌNH VÀ XÉT DUYỆT NHIỀU VÒNG

### 5.1 Máy trạng thái của giải trình

```
            gửi                      HR đồng ý
 [draft] ───────► [pending] ───────────────────► [approved]  (current_code = requested_code)
                     │  ▲
        HR từ chối   │  │ nhà hàng gửi lại (vòng n+1)
                     ▼  │
                 [rejected] ──── hết hạn ──► [expired]
                     │
 [pending] ── rút ──► [withdrawn]
```

### 5.2 Bảng chuyển trạng thái

| Từ | Sang | Ai thực hiện | Điều kiện | Hệ quả |
|----|------|-------------|-----------|--------|
| (không có) | pending | Nhà hàng | Còn hạn; ô có ca; chưa có giải trình mở | Tạo `explanation` + round 1; ô → `pending` |
| pending | approved | HR | Đúng quyền | `current_code` = ca mới; ô → `approved`; thông báo |
| pending | rejected | HR | Có lý do từ chối | Ô → `rejected`; thông báo nhà hàng |
| rejected | pending | Nhà hàng | Còn hạn | Tạo round n+1; ô → `pending` |
| pending | withdrawn | Nhà hàng | Chưa được xử lý | Ô trở về `ok` |
| pending/rejected | expired | Hệ thống | Quá hạn | Ô → `expired` |
| expired | pending | Nhà hàng | HR đã gia hạn/mở lại | Tiếp tục vòng mới |

### 5.3 Xử lý đồng thời
- Khi gửi/duyệt: khóa dòng (`SELECT … FOR UPDATE`) trên `shift_records`/`explanations` trong transaction.
- Kiểm tra `version` – nếu đã đổi, báo "Dữ liệu đã thay đổi, vui lòng tải lại".

### 5.4 Thao tác duyệt (trong một transaction)
1. Khóa bản ghi, kiểm tra trạng thái vẫn là `pending`.
2. Cập nhật `explanation_rounds` (decision, người, thời điểm, lý do nếu từ chối).
3. Cập nhật `explanations.status`.
4. Nếu duyệt: cập nhật `shift_records.current_code`, `status`, `version`.
5. Ghi `audit_logs` (giá trị cũ/mới).
6. Đẩy thông báo vào hàng đợi.

### 5.5 Hạn giải trình
- Hạn đặt theo kỳ và có thể ghi đè theo nhà hàng.
- Tác vụ định kỳ (scheduler, mỗi 5–15 phút): chuyển giải trình quá hạn sang `expired`, đóng nhà hàng/kỳ, gửi nhắc hạn.
- HR có thể **gia hạn** hoặc **mở lại** cho một nhà hàng; hành động được ghi nhật ký.

### 5.6 Lịch sử trao đổi
Mỗi giải trình hiển thị dạng dòng thời gian: *Nhà hàng gửi (lý do, ảnh) → HR phản hồi (đồng ý/từ chối + lý do) → Nhà hàng gửi lại …*. Lịch sử này hiển thị cho cả HR và nhà hàng liên quan.

---

## 6. XỬ LÝ EXCEL ĐẦU VÀO VÀ XUẤT EXCEL GIỮ NGUYÊN ĐỊNH DẠNG

### 6.1 Cấu trúc file mẫu (xem chi tiết ở Phụ lục A)
- Sheet `Vân tay`; dòng 1 là tiêu đề "DỮ LIỆU VÂN TAY" (gộp ô), **dòng 2 là header**.
- Cột A–D: Mã chấm công, Mã nhân viên, Họ tên, Nhà hàng; cột E–AI: ngày 1–31.
- Cố định khung tại `H3`; file chứa **form control ẩn**, **kết nối Power Query**, `customXml`, `vmlDrawing`.

### 6.2 Quy trình nhập (import)

1. **Lưu file gốc** vào thư mục lưu trữ riêng (ngoài public), tính SHA-256.
2. **Đọc chỉ-dữ-liệu** bằng PhpSpreadsheet ở chế độ đọc tối ưu (`setReadDataOnly`, đọc theo khối/chunk) để tiết kiệm bộ nhớ.
3. **Nhận diện header:** tìm dòng có nhãn "Mã chấm công", "Họ tên", "Nhà hàng"; ánh xạ cột ngày theo số 1–31.
4. **Làm sạch & kiểm tra:**
   - Bỏ qua dòng có giá trị lỗi (`#N/A`), dòng trống, dòng công thức rác (như các dòng cuối file mẫu).
   - Nhà hàng không có trong danh mục → tạo mới (hoặc cảnh báo để HR xác nhận).
   - Nhân viên trùng mã chấm công nhưng khác nhà hàng trong cùng kỳ → cảnh báo.
   - Mã ca lạ → thêm vào `shift_codes`.
5. **Ánh xạ vị trí:** lưu `src_row`, `src_col` của từng ô để xuất chính xác.
6. **Xem trước** và báo cáo lỗi/cảnh báo cho HR (tải được báo cáo lỗi).
7. **Nhập chính thức** qua hàng đợi nền, trong transaction theo lô; có thể chạy lại an toàn (idempotent).

### 6.3 Xử lý kỳ chồng lấn

Khi khoảng ngày của kỳ mới trùng kỳ cũ cho cùng nhân viên/ngày, HR chọn một trong:

| Lựa chọn | Hành vi |
|----------|---------|
| **Bỏ qua ô đã tồn tại** (mặc định) | Chỉ thêm ô mới |
| **Cập nhật ô chưa giải trình** | Ghi đè `original_code` ở ô `ok`; ô đã `pending/approved/rejected` giữ nguyên |
| **Hủy** | Không nhập |

Hệ thống hiển thị trước số ô sẽ thêm/đổi/bỏ qua. **Không bao giờ ghi đè ô `approved`.**

### 6.4 Quy trình xuất Excel (giữ form gốc, phân biệt ô đã sửa)

**Nguyên tắc: không dựng lại workbook – chỉ vá file gốc.** Lý do: file mẫu có form control, kết nối Power Query, customXml…; thư viện ghi lại workbook từ đầu (PhpSpreadsheet/openpyxl) rất dễ làm mất hoặc biến đổi các thành phần này.

**Các bước:**
1. Lấy file gốc đã lưu (`import_batches.stored_path`) và mở như một gói ZIP.
2. Với từng ô đã sửa (theo `src_row/src_col`): thay giá trị trong `xl/worksheets/sheetN.xml`.
   - Giá trị là chuỗi: ghi dạng *inline string* (`t="inlineStr"`) hoặc thêm vào `sharedStrings.xml` và cập nhật chỉ số, tùy cách an toàn hơn khi thử nghiệm.
   - Giữ nguyên các thuộc tính khác của ô (kiểu, định dạng).
3. **Tô màu ô đã sửa:** với mỗi style gốc đang dùng ở ô cần tô, tạo một style mới trong `xl/styles.xml` (copy style gốc + fill mới), rồi gán chỉ số style mới cho ô. Các ô khác giữ style cũ.
4. **Ghi chú ô (comment):** nội dung gồm `ca cũ → ca mới`, ngày duyệt, mã giải trình, người duyệt. Cần tạo/ cập nhật `comments*.xml` và liên kết với bản vẽ VML; file mẫu đã có `vmlDrawing1.vml` nên phải thử kỹ để không phá đối tượng sẵn có.
5. Đóng gói lại ZIP, xóa `calcChain` nếu cần (theo cách an toàn) để Excel không báo lỗi.
6. **Kiểm tra sau xuất:** đọc lại file đã vá, so sánh với file gốc – chỉ được khác đúng các ô đã sửa (giá trị + style + comment); các phần còn lại giống từng byte khi có thể.

**Quy ước tô màu (chọn khi xuất):**

| Trạng thái | Màu gợi ý | Khi nào xuất |
|-----------|-----------|--------------|
| Đã duyệt, ca đã đổi | Vàng nhạt | Luôn |
| Đang chờ duyệt (tùy chọn) | Cam nhạt | Khi chọn "Gồm cả ô chờ duyệt" (giữ ca gốc, chỉ tô + ghi chú) |
| HR sửa trực tiếp | Xanh dương nhạt | Luôn |

**Tùy chọn khi xuất:**
- Phạm vi: toàn kỳ / theo nhà hàng.
- Gồm hoặc không gồm ô đang chờ duyệt.
- Có/không có sheet phụ "Lịch sử điều chỉnh" (tắt mặc định để giữ đúng form).
- **Chống xuất sớm:** nếu còn giải trình chưa xử lý, hiện cảnh báo và cho phép "xuất tạm" (ghi rõ là bản tạm).

**Phương án dự phòng:** nếu chèn comment làm hỏng thành phần sẵn có của file, giữ phần tô màu và đưa chi tiết thay đổi sang sheet phụ "Lịch sử điều chỉnh" (vẫn giữ nguyên sheet gốc).

### 6.5 Kiểm thử Excel (bắt buộc làm sớm)
- Bộ file mẫu: file thực tế, file nhiều nhà hàng, file có ô lỗi, file tháng 31 ngày/tháng 2, file có mã ca lạ.
- Test tự động: nhập → xuất → so sánh với file gốc (chỉ các ô mong đợi thay đổi).
- Test thủ công: mở file xuất bằng **Excel thật** (Windows, và nếu được trên macOS/Excel online) kiểm tra không báo lỗi "sửa chữa" và các thành phần còn nguyên.
- Hiệu năng: nhập file ~1.100 dòng trong vài giây đến vài chục giây (chạy nền); xuất trong vài giây.

---

## 7. HỆ THỐNG PHÂN QUYỀN

### 7.1 Mô hình
- **RBAC** theo 3 vai trò + **phạm vi dữ liệu** theo nhà hàng (`restaurant_user`).
- Cài đặt bằng **Policy/Gate** của Laravel (hoặc gói spatie/laravel-permission nếu cần mở rộng).
- Quyền phạm vi được ép **ở tầng truy vấn** (global scope): user nhà hàng luôn bị giới hạn `restaurant_id IN (được gán)`, không chỉ ẩn ở giao diện.

### 7.2 Tóm tắt ma trận quyền (chi tiết ở Phụ lục B)

| Chức năng | Admin | HR | Nhà hàng |
|-----------|:----:|:--:|:--------:|
| Quản lý tài khoản, phân quyền, gán nhà hàng | ✔ | | |
| Danh mục nhà hàng, nhân viên | ✔ | ✔ (xem/sửa nhân viên) | |
| Danh mục loại ca | ✔ | ✔ | |
| Upload, đặt hạn, gia hạn, đóng/mở kỳ | ✔ | ✔ | |
| Xem lịch ca | Tất cả | Tất cả | **Nhà hàng được gán** |
| Giải trình / rút / bổ sung | | | ✔ (trong hạn) |
| Duyệt / từ chối / sửa trực tiếp | ✔ | ✔ | |
| Báo cáo | Tất cả | Tất cả | Phạm vi nhà hàng mình |
| Xuất Excel | ✔ | ✔ | |
| Nhật ký hệ thống | ✔ | Xem | |
| Cấu hình hệ thống | ✔ | | |

### 7.3 Bảo mật tài khoản và dữ liệu
- Mật khẩu: băm mạnh, chính sách độ dài tối thiểu; bắt đổi mật khẩu lần đầu.
- **2FA** (TOTP) bắt buộc cho Admin/HR, tùy chọn cho nhà hàng.
- Giới hạn đăng nhập sai (rate limit), khóa tạm; tự đăng xuất khi không hoạt động.
- Chống CSRF, XSS (escape đầu ra), SQL injection (Eloquent/prepared statement), mass-assignment.
- Header bảo mật (CSP, HSTS, X-Frame-Options…), cookie `Secure/HttpOnly/SameSite`.
- **Ảnh bằng chứng:** không public; truy cập qua controller kiểm quyền và ghi nhật ký truy cập; đặt tên ngẫu nhiên.
- Upload: kiểm tra MIME thật, kích thước tối đa, đuôi tệp; quét/loại bỏ dữ liệu EXIF.
- Nhật ký thao tác bất biến (chỉ thêm).

---

## 8. CÔNG NGHỆ, KIẾN TRÚC VÀ TRIỂN KHAI (MÁY CHỦ NỘI BỘ)

### 8.1 Lựa chọn công nghệ

| Thành phần | Đề xuất | Lý do |
|-----------|---------|-------|
| Backend | PHP 8.2+, **Laravel** (bản ổn định mới nhất tại thời điểm bắt đầu) | Hệ sinh thái đầy đủ (auth, queue, policy, scheduler), dễ bảo trì |
| Giao diện | Blade + **Livewire** + Alpine.js | Ít JavaScript phức tạp, phát triển nhanh |
| CSS | Bootstrap 5 hoặc Tailwind (+ template dạng Tabler nếu muốn) | Responsive sẵn |
| CSDL | MariaDB / MySQL | Phù hợp quy mô; dễ vận hành |
| Hàng đợi | Queue driver `database` | Đủ cho 150 user; không cần Redis lúc đầu |
| Excel đọc | PhpSpreadsheet | Đọc ổn định |
| Excel ghi | ZipArchive + chỉnh XML | Giữ nguyên form (xem mục 6) |
| Ảnh | Intervention Image (GD/Imagick) + nén phía client | Giảm dung lượng |
| Email | SMTP của công ty | Gửi thông báo |
| PWA | Manifest + Service Worker | Cài lên màn hình, dùng camera |
| Web server | **Nginx + PHP-FPM** (Linux) | Hiệu năng/bảo mật tốt hơn XAMPP |

> Có thể dùng chung stack với các hệ thống nội bộ khác (cùng Laravel/MariaDB) để giảm chi phí vận hành, và dùng lại cơ chế đăng nhập nếu cần.

### 8.2 Kiến trúc tổng thể

```
 Điện thoại / iPad / PC  (trình duyệt, PWA)
              │  HTTPS (443)
              ▼
     ┌─────────────────────┐
     │  Reverse proxy/WAF  │  (Nginx; tường lửa chỉ mở 443)
     └──────────┬──────────┘
                ▼
     ┌─────────────────────┐        ┌──────────────┐
     │  Laravel app (PHP-FPM) │────►│  MariaDB     │
     └───┬───────────┬───────┘      └──────────────┘
         │           │
         ▼           ▼
  Queue worker   Scheduler (cron)
  (import/export/  (nhắc hạn, đóng hạn,
   email/ảnh)      dọn dẹp, sao lưu)
         │
         ▼
  Kho tệp riêng: file Excel gốc + ảnh bằng chứng (ngoài public)
```

Cấu trúc mã nguồn dạng module:

```
app/
  Domain/ (hoặc Modules/)
    Auth/  Catalog/  Periods/  Import/  Roster/
    Explanations/  Approvals/  Notifications/  Reports/  Export/  Audit/
resources/views/...   routes/...   database/migrations/...
tests/ (Unit, Feature, Excel fixtures)
```

### 8.3 Xử lý ảnh bằng chứng

**Phía trình duyệt:**
- Chụp trực tiếp: `<input type="file" accept="image/*" capture="environment">`; hoặc chọn từ thư viện.
- Nén bằng Canvas: cạnh dài tối đa ~1600px, JPEG/WebP chất lượng ~75% → thường còn 150–400 KB.
- Hiển thị thanh tiến độ tải lên, cho phép xóa/chụp lại trước khi gửi.

**Phía máy chủ:**
- Kiểm tra MIME thật, kích thước tối đa (ví dụ 5 MB trước khi nén), giới hạn số ảnh (tối đa 5/lần gửi).
- Chuẩn hóa lại: xoay đúng chiều theo EXIF rồi **xóa EXIF**, đổi sang WebP/JPEG, nén lần hai nếu vẫn lớn, tạo thumbnail.
- Lưu ngoài thư mục public, đường dẫn theo `năm/tháng/<uuid>`; phục vụ qua controller có kiểm quyền.
- Chính sách lưu trữ: đề xuất giữ 12–24 tháng (có thể cấu hình), có tác vụ dọn dẹp.

> Ước lượng dung lượng: ~300 KB/ảnh, vài nghìn ảnh mỗi tháng vẫn chỉ vài GB.

### 8.4 Tác vụ nền (queue) và định kỳ (scheduler)

| Tác vụ | Loại | Tần suất |
|--------|------|----------|
| Nhập Excel | Queue | Khi upload |
| Xuất Excel | Queue (nếu nặng) | Khi yêu cầu |
| Gửi email thông báo/digest | Queue | Liên tục |
| Nén ảnh phía máy chủ | Đồng bộ nhỏ / Queue | Khi gửi giải trình |
| Nhắc hạn (2 ngày, 1 ngày) | Scheduler | Hằng ngày/giờ |
| Đóng hạn, chuyển `expired` | Scheduler | 5–15 phút |
| Dọn tệp tạm, ảnh quá hạn lưu trữ | Scheduler | Hằng tuần |
| Sao lưu | Cron | Hằng ngày |

### 8.5 Triển khai trên máy chủ nội bộ

Nhà hàng ở nhiều địa điểm nên hệ thống phải **truy cập được từ ngoài mạng công ty**.

**Cách khuyến nghị:** reverse proxy + tên miền + HTTPS
- Tên miền (ví dụ `giaitrinh.tencongty.vn`) + chứng chỉ Let's Encrypt (tự gia hạn).
- Đặt máy chủ web trong vùng DMZ hoặc VLAN riêng; tường lửa chỉ mở cổng 443 (và 80 để chuyển hướng/gia hạn chứng chỉ).
- Chặn truy cập trực tiếp tới CSDL từ ngoài; CSDL chỉ lắng nghe localhost/mạng nội bộ.
- Bật `fail2ban`/giới hạn tốc độ; nếu có, dùng WAF.

**Cách thay thế:** VPN cho từng điểm – an toàn hơn nhưng vận hành nặng với 150 tài khoản và điện thoại cá nhân.

**Bắt buộc HTTPS** vì camera trình duyệt và PWA chỉ chạy trên kết nối bảo mật.

**Hệ điều hành:** ưu tiên **Linux (Ubuntu LTS) + Nginx + PHP-FPM + MariaDB**. Nếu bắt buộc dùng Windows Server: dùng Apache/Nginx cho Windows + PHP, **không nên** để XAMPP mặc định phục vụ trực tiếp ra Internet (XAMPP chỉ phù hợp phát triển/thử nghiệm).

**Môi trường:** tách `dev` / `staging` (thử nghiệm với dữ liệu mẫu) / `production`. Triển khai bằng script có thể lặp lại (git pull + `composer install --no-dev` + `php artisan migrate --force` + build tài nguyên + khởi động lại queue).

### 8.6 Sao lưu và khôi phục
- **CSDL:** dump hằng ngày (giữ 30 ngày) + bản cuối tuần/tháng dài hạn hơn.
- **Tệp:** thư mục file gốc Excel và ảnh bằng chứng đồng bộ hằng ngày.
- **Bản sao ngoài máy chủ:** NAS/ổ rời/đám mây (ít nhất một bản không nằm trên cùng máy).
- **Thử khôi phục định kỳ** (mỗi quý) để đảm bảo bản sao dùng được.
- Có UPS cho máy chủ; tài liệu hóa quy trình khôi phục sự cố (RTO/RPO mục tiêu: ví dụ mất tối đa 24 giờ dữ liệu, khôi phục trong vài giờ).

### 8.7 Giám sát
Theo dõi dung lượng đĩa, tình trạng queue (job lỗi), lỗi ứng dụng (log tập trung, có cảnh báo), thời gian phản hồi, hạn chứng chỉ HTTPS.

### 8.8 Hiệu năng và quy mô
- 150 tài khoản, tải đỉnh gần hạn chót là mức nhẹ cho 1 máy chủ vừa phải (ví dụ 4 vCPU/8 GB RAM, SSD).
- Index phù hợp; tải dữ liệu theo nhà hàng + kỳ; cache cấu hình/danh mục.
- Có thể nâng cấp lên Redis (cache/queue) khi cần.

---

## 9. LỘ TRÌNH TRIỂN KHAI THEO GIAI ĐOẠN

> Ước tính cho 1–2 lập trình viên; tổng khoảng **10–13 tuần**. Con số mang tính tham khảo, sẽ điều chỉnh sau giai đoạn 0.

### Giai đoạn 0 – Chốt yêu cầu & chuẩn bị (≈ 1 tuần)
- Chốt các vấn đề còn mở (mục 13); thu thêm 2–3 file Excel mẫu (nhiều kỳ, nhiều dạng).
- Wireframe/prototype các màn hình chính; duyệt luồng.
- Chuẩn bị hạ tầng: máy chủ thử nghiệm, tên miền, SMTP.
- **Thử nghiệm sớm phần rủi ro:** vá file Excel gốc (đổi giá trị + tô màu + thêm comment) và mở bằng Excel thật.
- **Kết quả:** tài liệu yêu cầu chốt, wireframe, kết quả thử nghiệm xuất Excel.

### Giai đoạn 1 – Nền tảng & dữ liệu (≈ 2–3 tuần)
- Khởi tạo dự án, cấu trúc module, CI cơ bản, môi trường dev/staging.
- Đăng nhập, vai trò, phân quyền, gán nhà hàng; 2FA cho Admin/HR.
- Danh mục: nhà hàng, nhân viên, loại ca.
- Upload & đọc Excel, xem trước, báo cáo lỗi, kỳ dữ liệu linh hoạt, xử lý chồng lấn.
- Lịch ca (bảng + dạng thẻ trên điện thoại), phân quyền dữ liệu theo nhà hàng.
- **Kết quả:** HR upload được file thật; nhà hàng đăng nhập và xem đúng lịch ca của mình.

### Giai đoạn 2 – Giải trình (≈ 2–3 tuần)
- Form giải trình (chọn ca, lý do), chọn nhiều ô.
- Ảnh: chụp/chọn, nén client + server, lưu an toàn, xem ảnh.
- Hạn giải trình, khóa khi quá hạn, rút giải trình, lưu nháp.
- Trang "Giải trình của tôi"; dashboard nhà hàng.
- **Kết quả:** nhà hàng gửi được giải trình đầy đủ trên cả điện thoại.

### Giai đoạn 3 – Xét duyệt & thông báo (≈ 2 tuần)
- Hàng đợi duyệt, màn hình duyệt, đồng ý/từ chối, duyệt hàng loạt, sửa trực tiếp.
- Nhiều vòng, dòng thời gian lịch sử, xử lý đồng thời.
- Thông báo email/trong app theo lựa chọn người dùng; nhắc hạn; gia hạn/mở lại.
- Nhật ký (audit log) hoàn chỉnh.
- **Kết quả:** vòng giải trình → duyệt → từ chối → bổ sung chạy trọn vẹn.

### Giai đoạn 4 – Báo cáo & xuất Excel (≈ 2 tuần)
- Báo cáo ca chỉnh sửa; bộ lọc theo ngày/nhà hàng/nhân viên/user/loại ca.
- Thống kê: số ca lệch, đã giải trình, được duyệt, bị từ chối; dashboard HR.
- Xuất Excel giữ form gốc, tô màu + ghi chú ô đã sửa; xuất báo cáo dạng bảng.
- Bộ test so sánh nhập–xuất.
- **Kết quả:** file xuất đúng form, mở được trong Excel, phân biệt rõ ô đã sửa.

### Giai đoạn 5 – Hoàn thiện, bảo mật, thí điểm (≈ 1–2 tuần)
- Tối ưu hiệu năng, rà soát bảo mật, kiểm thử trên iPad/điện thoại thật.
- Dựng production: Linux, HTTPS, reverse proxy, sao lưu ngoài máy chủ, giám sát.
- **Thí điểm** 2–3 nhà hàng + HR; thu phản hồi, sửa lỗi.
- Tài liệu hướng dẫn (HR, nhà hàng, Admin), buổi đào tạo.
- **Kết quả:** go-live.

### Giai đoạn 6 – Mở rộng sau go-live (liên tục)
Xem mục 10.2 (gắn cờ sai lệch tự động, đẩy thông báo ra điện thoại, tích hợp…).

### Bảng mốc

| Mốc | Tuần (ước tính) | Tiêu chí hoàn thành |
|-----|----------------|---------------------|
| M0 | 1 | Chốt yêu cầu + thử xuất Excel thành công |
| M1 | 4 | Upload & xem lịch ca đúng theo quyền |
| M2 | 7 | Giải trình + ảnh hoạt động |
| M3 | 9 | Duyệt nhiều vòng + thông báo |
| M4 | 11 | Báo cáo + xuất Excel đạt chuẩn |
| M5 | 12–13 | Thí điểm xong, go-live |

---

## 10. TÍNH NĂNG ĐẢM BẢO VẬN HÀNH ỔN ĐỊNH VÀ MỞ RỘNG

### 10.1 Cần có ngay từ đầu
- Sao lưu tự động ra ngoài máy chủ và thử khôi phục.
- Nhật ký thao tác bất biến, xem lịch sử từng ô.
- Giới hạn dung lượng/số lượng ảnh; chính sách lưu trữ ảnh.
- Giám sát hàng đợi và lỗi; cảnh báo khi job lỗi.
- 2FA cho Admin/HR; khóa tài khoản; giới hạn đăng nhập sai.
- Gia hạn/mở lại theo nhà hàng; khóa chống thao tác đồng thời.
- Phiên bản hóa cấu hình và migration CSDL có kiểm soát.
- Bộ test tự động cho import/export Excel.

### 10.2 Mở rộng sau go-live

| Tính năng | Giá trị |
|-----------|--------|
| **Tự động gắn cờ ô nghi sai** (so với lịch xếp ca dự kiến nếu nhập thêm) | Giảm công nhà hàng tự dò |
| Đẩy thông báo ra điện thoại (Web Push) / Zalo OA | Tăng tỷ lệ giải trình đúng hạn |
| Dashboard KPI: nhà hàng trễ hạn, tỷ lệ bị từ chối, lý do phổ biến | Quản trị chất lượng |
| Mẫu lý do và gợi ý thông minh | Thao tác nhanh hơn |
| Quy tắc đổi ca (mã A không được đổi sang B) khi HR hiểu rõ mã | Giảm sai sót |
| API / tích hợp phần mềm chấm công, tính lương | Giảm nhập tay |
| Nhập dữ liệu trực tiếp từ máy chấm công (nếu cho phép) | Bỏ bước Excel |
| Đa ngôn ngữ; đa công ty (multi-tenant) | Mở rộng quy mô |
| Phân HR theo cụm nhà hàng / nhiều cấp duyệt | Khi cơ cấu thay đổi (hiện chưa cần) |
| Lưu trữ lạnh (archive) cho kỳ cũ | Giữ hiệu năng lâu dài |

### 10.3 Nguyên tắc để dễ mở rộng
- Tách module rõ ràng; giao tiếp qua service/event (ví dụ sự kiện `ExplanationApproved`).
- Cấu hình hóa (số ảnh tối đa, kênh thông báo, hạn mặc định) thay vì hard-code.
- Danh mục mở (mã ca, nhà hàng) – không gắn cứng logic vào mã cụ thể.
- Tách lớp lưu trữ tệp (filesystem driver) để có thể chuyển sang NAS/S3 sau.

---

## 11. KIỂM THỬ VÀ NGHIỆM THU

### 11.1 Các loại kiểm thử

| Loại | Phạm vi |
|------|---------|
| Unit test | Máy trạng thái giải trình, quy tắc nghiệp vụ, phân quyền, parser Excel |
| Feature test | Luồng gửi → duyệt → từ chối → gửi lại; phạm vi nhà hàng; hết hạn/gia hạn |
| Test Excel | Nhập/xuất, chồng lấn kỳ, mã ca lạ, dòng lỗi, so sánh file |
| Test bảo mật | Truy cập chéo nhà hàng (IDOR), upload độc hại, CSRF/XSS, rate limit |
| Test thiết bị | iPhone/Android (Safari/Chrome), iPad, PC; camera; mạng yếu |
| Test hiệu năng | 150 user, nhập file lớn, lịch ca 50 nhân viên × 31 ngày |
| UAT | HR + nhà hàng thí điểm chạy dữ liệu thật |

### 11.2 Tiêu chí nghiệm thu chính
1. Upload file mẫu thật: đọc đúng số nhà hàng/nhân viên/ô; xử lý dòng lỗi có báo cáo.
2. User nhà hàng **không** xem được dữ liệu nhà hàng khác (kể cả đổi URL/ID).
3. Ô trống không giải trình được; ô có ca giải trình được với lý do, ảnh tùy chọn.
4. Từ chối bắt buộc có lý do; giải trình lại nhiều vòng; lịch sử đầy đủ.
5. Duyệt xong, ca hiện hành tự cập nhật, báo cáo phản ánh đúng.
6. File Excel xuất mở được trong Excel không báo lỗi, giữ đúng form; ô đã sửa được tô màu + ghi chú.
7. Ảnh chụp từ điện thoại được nén (dung lượng giảm rõ rệt), xem lại được.
8. Thông báo gửi đúng theo lựa chọn từng user.
9. Sao lưu và khôi phục thử thành công.

---

## 12. RỦI RO VÀ BIỆN PHÁP GIẢM THIỂU

| Rủi ro | Mức | Biện pháp |
|--------|-----|-----------|
| Xuất Excel làm hỏng thành phần của file gốc (form control, Power Query, comment) | **Cao** | Vá XML thay vì dựng lại; thử sớm ở giai đoạn 0; test so sánh; phương án dự phòng sheet phụ |
| Định dạng file Excel thay đổi giữa các lần upload | Trung bình | Parser nhận diện header động; báo lỗi rõ; thu nhiều file mẫu |
| Truy cập từ Internet vào máy chủ nội bộ tạo rủi ro bảo mật | Cao | Reverse proxy + HTTPS + tường lửa + 2FA + cập nhật định kỳ; có thể cân nhắc VPN |
| Mất dữ liệu (hỏng máy chủ/đĩa) | Cao | Sao lưu ngoài máy chủ + thử khôi phục + UPS |
| Nhà hàng khó dùng trên điện thoại | Trung bình | Dạng thẻ cho mobile, thử với người dùng thật sớm |
| Ảnh bằng chứng làm đầy dung lượng | Thấp–TB | Nén 2 lớp, giới hạn số ảnh, chính sách lưu trữ |
| Hai bên thao tác trùng ô | Thấp | Khóa lạc quan + khóa dòng khi duyệt |
| Phạm vi thay đổi giữa chừng | Trung bình | Chốt phạm vi sau giai đoạn 0; quy trình quản lý thay đổi |
| Email bị chặn/spam | Thấp–TB | Dùng SMTP công ty, SPF/DKIM; có thông báo trong app dự phòng |
| Phụ thuộc vào một lập trình viên | Trung bình | Tài liệu, mã nguồn rõ ràng theo module, quy trình triển khai bằng script |

---

## 13. CÁC VẤN ĐỀ CÒN MỞ (CẦN XÁC NHẬN TRONG GIAI ĐOẠN 0)

1. **Cách nhận diện ngày của kỳ:** file có tiêu đề ngày 1–31, tên file ghi khoảng ngày thực tế. Xác nhận HR sẽ **tự nhập khoảng ngày** khi upload (hệ thống chỉ gợi ý từ tên file).
2. **Nhân viên đi nhiều nhà hàng trong cùng kỳ:** có xảy ra không? Hiển thị thế nào?
3. **Chi tiết hạn:** hạn tính theo giờ hay theo ngày (ví dụ 23:59)? Hạn mặc định là bao nhiêu ngày?
4. **Giới hạn ảnh:** tối đa bao nhiêu ảnh/lần gửi (đề xuất 5) và dung lượng/ảnh trước khi nén.
5. **Thông tin email:** địa chỉ SMTP, địa chỉ gửi, có cho phép gửi ra ngoài công ty không.
6. **Tên miền và cách truy cập từ ngoài:** tên miền, ai quản lý DNS, chính sách mở cổng của đơn vị IT.
7. **Cấu hình máy chủ:** CPU/RAM/ổ đĩa, hệ điều hành dự kiến (Linux hay Windows Server), có thể cài lại không.
8. **Chính sách lưu trữ ảnh/dữ liệu:** giữ bao lâu; có yêu cầu pháp lý nội bộ nào không.
9. **Nơi lưu bản sao lưu ngoài máy chủ:** NAS, ổ rời hay đám mây.
10. **Mẫu lý do giải trình:** HR có danh sách lý do thường gặp để làm gợi ý nhanh không.
11. **Bố cục file xuất:** màu tô và nội dung ghi chú ô mong muốn (đề xuất ở mục 6.4).
12. **Dữ liệu chuyển đổi ban đầu:** có cần nhập danh sách nhà hàng/nhân viên/tài khoản/gán quyền hàng loạt từ file không.

---

## PHỤ LỤC A – PHÂN TÍCH FILE EXCEL MẪU

File: `DLVT_từ_1_11_đến_hết_17_11.xlsx`

| Thuộc tính | Giá trị |
|-----------|--------|
| Sheet | `Vân tay` (1 sheet) |
| Phạm vi dữ liệu | `A1:AI1091` |
| Dòng 1 | Tiêu đề "DỮ LIỆU VÂN TAY" gộp ô `E1:U1` |
| Dòng 2 (header) | A: Mã chấm công · B: Mã nhân viên · C: Họ tên · D: Nhà hàng · E→AI: ngày 1→31 |
| Số dòng nhân viên | ~1.089 |
| Số nhà hàng | 46 (ví dụ `WL05-HN.05`, `WL01-HN.01`, `KBF05-HN.15`, …); lớn nhất ~50 dòng/nhà hàng |
| Số mã ca khác nhau | 21: `S6–S12`, `P2–P10`, `N8–N11`, `T` |
| Số ô có dữ liệu ca | ~21.500 |
| Mã phổ biến | `S9` (~4.600), `P4` (~4.300), `S8` (~2.900), `S10`, `T`, `P5`, `P8`… |
| Cố định khung | `H3` |
| Màu nền ô ca | Không có (không dùng tô màu) |
| Dòng bất thường | Các dòng cuối có `#N/A` và công thức `="GSF"&RIGHT(A1090,5)` → cần loại khi nhập |
| Thành phần đặc biệt | Form control (nút ẩn, `ctrlProps`, `vmlDrawing`), kết nối Power Query (`connections.xml`), `customXml`, `calcChain` |
| Ô trống | Có nhiều (ngày không có ca) |

**Hệ quả thiết kế:** nhận diện header động; lọc dòng lỗi; mã ca là danh mục mở; ô trống không giải trình; xuất phải **vá file gốc** để bảo toàn các thành phần đặc biệt.

---

## PHỤ LỤC B – MA TRẬN PHÂN QUYỀN CHI TIẾT

| Quyền (permission) | Admin | HR | Nhà hàng |
|--------------------|:----:|:--:|:--------:|
| users.view / create / update / deactivate | ✔ | | |
| users.assign_restaurants | ✔ | | |
| restaurants.view | ✔ | ✔ | (chỉ nhà hàng được gán) |
| restaurants.manage | ✔ | | |
| employees.view | ✔ | ✔ | (chỉ nhân viên nhà hàng được gán) |
| employees.manage | ✔ | ✔ | |
| shift_codes.view | ✔ | ✔ | ✔ |
| shift_codes.manage | ✔ | ✔ | |
| periods.view | ✔ | ✔ | (kỳ có nhà hàng được gán) |
| periods.upload / create | ✔ | ✔ | |
| periods.set_deadline / extend / lock / reopen | ✔ | ✔ | |
| roster.view | ✔ | ✔ | (chỉ nhà hàng được gán) |
| explanations.create / withdraw / resubmit | | | ✔ (trong hạn) |
| explanations.view | ✔ | ✔ | (của nhà hàng được gán) |
| explanations.approve / reject | ✔ | ✔ | |
| roster.direct_edit | ✔ | ✔ | |
| reports.view | ✔ | ✔ | (phạm vi nhà hàng được gán) |
| reports.export_excel | ✔ | ✔ | |
| audit.view | ✔ | ✔ | |
| settings.manage | ✔ | | |
| notifications.configure (của chính mình) | ✔ | ✔ | ✔ |

---

## PHỤ LỤC C – DANH SÁCH MÀN HÌNH

| Mã | Màn hình | Vai trò |
|----|----------|---------|
| S01 | Đăng nhập / quên mật khẩu / 2FA | Tất cả |
| S02 | Trang chủ / Dashboard (theo vai trò) | Tất cả |
| S03 | Chọn nhà hàng (nếu phụ trách nhiều) | Nhà hàng |
| S04 | Lịch ca (bảng/thẻ) + ngăn giải trình | Nhà hàng, HR |
| S05 | Giải trình của tôi (danh sách + chi tiết + dòng thời gian) | Nhà hàng |
| S06 | Hàng đợi duyệt | HR |
| S07 | Chi tiết duyệt (so sánh ca, ảnh, lịch sử vòng) | HR |
| S08 | Quản lý kỳ dữ liệu (danh sách, trạng thái, gia hạn) | HR |
| S09 | Upload & xem trước Excel | HR |
| S10 | Báo cáo & thống kê | HR, Admin (+ nhà hàng phạm vi mình) |
| S11 | Xuất Excel (tùy chọn xuất) | HR |
| S12 | Danh mục: nhà hàng / nhân viên / loại ca | Admin, HR |
| S13 | Quản lý tài khoản & phân quyền | Admin |
| S14 | Nhật ký hệ thống | Admin, HR |
| S15 | Cài đặt hệ thống | Admin |
| S16 | Thông báo + Cài đặt thông báo cá nhân | Tất cả |
| S17 | Hồ sơ cá nhân / đổi mật khẩu | Tất cả |

---

## PHỤ LỤC D – DANH SÁCH TUYẾN (ROUTE) CHÍNH

```
GET   /login                                  POST /login           POST /logout
GET   /dashboard

# Nhà hàng
GET   /roster?period=&restaurant=             Lịch ca
POST  /explanations                           Gửi giải trình (1 hoặc nhiều ô)
POST  /explanations/{id}/resubmit             Gửi lại sau khi bị từ chối
POST  /explanations/{id}/withdraw             Rút giải trình
GET   /my-explanations

# HR
GET   /approvals                              Hàng đợi
GET   /approvals/{explanation}                Chi tiết
POST  /approvals/{explanation}/approve
POST  /approvals/{explanation}/reject         (bắt buộc lý do)
POST  /approvals/bulk
POST  /roster/{record}/direct-edit            HR sửa trực tiếp (bắt buộc lý do)

GET   /periods                                POST /periods/upload
GET   /periods/{id}/preview                   POST /periods/{id}/confirm
POST  /periods/{id}/deadline                  POST /periods/{id}/restaurants/{rid}/extend
POST  /periods/{id}/lock                      POST /periods/{id}/reopen

GET   /reports                                GET  /reports/export
POST  /periods/{id}/export-excel              GET  /exports/{id}/download

# Tệp (có kiểm quyền)
GET   /evidence/{id}                          GET  /evidence/{id}/thumb

# Quản trị
GET/POST /admin/users ...                     GET/POST /admin/restaurants ...
GET/POST /admin/employees ...                 GET/POST /admin/shift-codes ...
GET   /admin/audit                            GET/POST /admin/settings

# Thông báo
GET   /notifications                          POST /notifications/{id}/read
GET/POST /profile/notification-settings
```

---

*Hết tài liệu. Bước tiếp theo đề xuất: (1) thiết kế CSDL chi tiết dạng migration/SQL, (2) wireframe màn hình, (3) thử nghiệm vá file Excel mẫu (đổi giá trị, tô màu, thêm ghi chú) trước khi bắt đầu giai đoạn 1.*
