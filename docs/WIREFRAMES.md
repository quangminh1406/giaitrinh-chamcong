# WIREFRAME GIAO DIỆN CHÍNH (Giai đoạn 0 — Chờ duyệt)

> Phong cách tham chiếu: **IC Checklist** — rõ ràng, mật độ thông tin hợp lý, màu trạng thái nhất quán kèm nhãn chữ/biểu tượng, thao tác nhanh tối đa **3 chạm**, nút cảm ứng ≥ `44×44 px`, tiếng Việt 100%, ngày `dd/MM/yyyy`.

---

## 1. Hệ thống màu & Huy hiệu trạng thái dùng chung

| Trạng thái | Nhãn tiếng Việt | Biểu tượng | Màu nền / Viền | Ghi chú |
|---|---|---|---|---|
| `OK` | Bình thường | — | Trắng / Viền xám nhạt | Bấm được để giải trình nếu còn hạn |
| `PENDING` | Chờ duyệt | ⏳ | Vàng nhạt (`#FFF3CD`) / Viền vàng | Đang chờ HR xử lý; nhà hàng có thể rút |
| `REJECTED` | Bị từ chối | ❗ | Đỏ nhạt (`#F8D7DA`) / Viền đỏ | Cần nhà hàng xem lý do & gửi lại |
| `APPROVED` | Đã duyệt | ✔ | Xanh lá nhạt (`#D1E7DD`) / Viền xanh | `current_code` đã cập nhật |
| `EXPIRED` | Quá hạn | 🔒 | Xám đậm (`#E2E3E5`) / Chữ xám | Không còn gửi được (trừ khi HR gia hạn) |
| `EMPTY` | Trống | — | Xám rất nhạt (`#F8F9FA`) | Vô hiệu hóa, không giải trình được |

---

## 2. Màn hình S04 — Lịch ca làm việc (Trọng tâm hệ thống)

### 2.1. Phiên bản PC (≥ 1200px) — Dạng bảng giống Excel + Side Sheet bên phải

```text
+---------------------------------------------------------------------------------------------------+
| [LOGO] Giải trình Ca   | Kỳ: [Vân tay 01/11 - 17/11/2026 v] | Nhà hàng: [WL05-HN.05 v]  🔔(3) [NV]|
+--------------+------------------------------------------------------------------------------------+
| Sidebar      | ⏱ Hạn giải trình: 20/11/2026 23:59 (Còn 1 ngày 04 giờ)   [✓ Chế độ chọn nhiều ô]  |
|              +------------------------------------------------------------------------------------+
| > Trang chủ  | Tìm NV: [Nhập tên / mã...    ] | Trạng thái: [Tất cả v] | [ ] Chỉ ô có giải trình |
| > Lịch ca *  +------------------------------------------------------------------------------------+
| > Giải trình | (Cột cố định)        | 01/11 | 02/11 | 03/11 | 04/11 | 05/11 | ... | 17/11 |       |
|   của tôi    | Mã CC | Họ tên       |  T7   |  CN   |  T2   |  T3   |  T4   |     |  T2   |       |
| > Báo cáo    +----------------------+-------+-------+-------+-------+-------+-----+-------+       |
| > Thông báo  | 10001 | Nguyễn Văn A |  S9   |[⏳P4] |  S9   | (---) |[✔S10] | ... |  P4   |       |
|              | 10002 | Trần Thị B   |  P4   |  P4   |[❗S8] |  S9   |  S9   | ... | (---) |       |
|              | 10003 | Lê Hoàng C   |  S8   | (---) |  T    |  T    |  S8   | ... |  S9   |       |
|              +----------------------+-------+-------+-------+-------+-------+-----+-------+       |
|              | Chú thích: [ ] Bình thường  [⏳] Chờ duyệt  [❗] Từ chối  [✔] Đã duyệt  [---] Trống |
+--------------+------------------------------------------------------------------------------------+

Khi bấm vào ô [❗S8] của Trần Thị B ngày 03/11 -> Trượt ra SIDE SHEET (420px) bên phải:
+------------------------------------------+
| Giải trình ca làm việc              [X]  |
+------------------------------------------+
| Nhân viên : Trần Thị B (10002)           |
| Nhà hàng  : WL05-HN.05                   |
| Ngày      : 03/11/2026 (Thứ 2)           |
| Ca gốc    : S8   | Trạng thái: [❗Từ chối]|
+------------------------------------------+
| LỊCH SỬ VÒNG 1 (Bị từ chối)              |
| • Nhà hàng (04/11 10:15): Đề nghị S9     |
|   "Quên chấm vân tay lúc về" [Ảnh 1]     |
| • HR từ chối (04/11 14:20):              |
|   "Ảnh bị mờ, vui lòng chụp rõ bảng ca"  |
+------------------------------------------+
| GỬI BỔ SUNG (VÒNG 2)                     |
| Ca đúng (*): [ S9 - (gần đây)        v ] |
| Lý do (*):                               |
| [ Gợi ý nhanh: Quên chấm | Lỗi máy | ...]|
| +--------------------------------------+ |
| | Đã chụp lại rõ lịch phân ca có ký... | |
| +--------------------------------------+ |
| Ảnh bằng chứng (không bắt buộc, 0-5 ảnh):|
| [ 📷 Chụp ảnh ]  [ 🖼 Chọn từ thư viện ]  |
| [Thumb1 x] [Thumb2 x] (Đã nén: 210 KB)   |
|                                          |
| [        Gửi giải trình vòng 2         ] |
+------------------------------------------+
```

### 2.2. Phiên bản Điện thoại (< 768px) — Dạng thẻ theo nhân viên + Bottom Sheet

```text
+-----------------------------------+
| ☰ Lịch ca              🔔(3) [NH] |
+-----------------------------------+
| Kỳ: [01/11 - 17/11/2026        v] |
| NH: [WL05-HN.05                v] |
| ⏱ Còn 1 ngày 04 giờ  [Chọn nhiều] |
| 🔍 [Tìm tên/mã NV...]  [Lọc (1) ] |
+-----------------------------------+
| +-------------------------------+ |
| | Nguyễn Văn A  (10001)         | |
| | 1 chờ duyệt • 1 đã duyệt      | |
| | <- Cuộn ngang các ngày ->     | |
| | [01/11] [02/11] [03/11][04/11]| |
| | [ S9  ] [⏳P4 ] [ S9  ][ --- ]| |
| +-------------------------------+ |
| +-------------------------------+ |
| | Trần Thị B    (10002)         | |
| | ❗ 1 bị từ chối cần bổ sung   | |
| | [01/11] [02/11] [03/11][04/11]| |
| | [ P4  ] [ P4  ] [❗S8 ][ S9  ]| |
| +-------------------------------+ |
+-----------------------------------+
| [🏠Trang chủ] [📅Lịch] [📝GT] [🔔]|
+-----------------------------------+
  (Chạm ô -> mở BOTTOM SHEET cao 85% màn hình,
   nút Chụp ảnh & Gửi cao ≥ 48px dễ bấm một tay)
```

---

## 3. Màn hình S06 & S07 — Hàng đợi & Chi tiết Xét duyệt (HR)

```text
+---------------------------------------------------------------------------------------------------+
| Hàng đợi duyệt giải trình (24 chờ duyệt)                     [✓ Duyệt đã chọn] [✕ Từ chối đã chọn]|
+---------------------------------------------------------------------------------------------------+
| Lọc: Kỳ [01/11-17/11 v] | Nhà hàng [Tất cả v] | Vòng [Tất cả v] | Tìm NV [            ]           |
+----+------------+--------------+------------+-----------+------+----------------+-----------------+
| [] | Nhà hàng   | Nhân viên    | Ngày       | Ca cũ->Mới| Vòng | Thời gian gửi  | Thao tác        |
+----+------------+--------------+------------+-----------+------+----------------+-----------------+
| [x]| WL05-HN.05 | Trần Thị B   | 03/11/2026 | S8  → S9  |  2   | 04/11 15:02    | [Xem & Duyệt]   |
| [x]| WL01-HN.01 | Nguyễn Văn A | 02/11/2026 | P4  → S9  |  1   | 04/11 15:10    | [Xem & Duyệt]   |
+----+------------+--------------+------------+-----------+------+----------------+-----------------+

Màn hình Chi tiết duyệt (S07):
- Trái: Thông tin ô ca (Ca gốc -> Ca hiện tại -> Ca đề nghị nổi bật), Dòng thời gian các vòng,
        Gallery ảnh có bấm phóng to (Zoom / Lightbox).
- Phải: Ô "Ghi chú nội bộ HR (nhà hàng không thấy)", Ô "Lý do từ chối (bắt buộc khi bấm Từ chối)",
        2 nút lớn rõ ràng: [✔ ĐỒNG Ý DUYỆT] (xanh lá) và [✕ TỪ CHỐI] (đỏ).
```

---

## 4. Màn hình S09 — Upload & Xem trước Excel (HR)

```text
Bước 1: Chọn file .xlsx  --->  Bước 2: Xem trước & Đặt khoảng ngày  --->  Bước 3: Nhập nền (Progress)
+---------------------------------------------------------------------------------------------------+
| KẾT QUẢ PHÂN TÍCH FILE: DLVT_từ_1_11_đến_hết_17_11.xlsx                                           |
+---------------------------------------------------------------------------------------------------+
| Sheet: "Vân tay" | Dòng header: 2 | 46 nhà hàng | 1.089 nhân viên | 21.500 ô có ca                |
| ⚠ Cảnh báo:                                                                                       |
|  • Phát hiện 2 dòng lỗi (#N/A) ở dòng 1090, 1091 -> Tự động bỏ qua [Tải báo cáo lỗi]               |
|  • 1 mã ca mới sẽ được tự thêm vào danh mục: N11                                                  |
|  • Phát hiện trùng khoảng ngày với kỳ trước (120 ô):                                              |
|    (•) Bỏ qua ô đã tồn tại (mặc định)   ( ) Cập nhật ô chưa giải trình (OK)   ( ) Hủy             |
+---------------------------------------------------------------------------------------------------+
| Tên kỳ (*)          : [ Vân tay 01/11 - 17/11/2026                  ]                             |
| Khoảng ngày (*)     : Từ [ 01/11/2026 ]  Đến [ 17/11/2026 ]  (Tự gợi ý từ tên file)               |
| Hạn giải trình (*)  : [ 20/11/2026 23:59 ]   [+ Đặt hạn riêng cho từng nhà hàng]                  |
|                                                                                                   |
|                                             [ Hủy ]   [ Xác nhận nhập dữ liệu & Mở kỳ ]           |
+---------------------------------------------------------------------------------------------------+
```

---

## 5. Màn hình S11 — Xuất Excel giữ nguyên định dạng gốc (HR)

```text
+---------------------------------------------------------------------------------------------------+
| XUẤT FILE EXCEL GIỮ NGUYÊN FORM GỐC — Kỳ: Vân tay 01/11 - 17/11/2026                              |
+---------------------------------------------------------------------------------------------------+
| ⚠ CẢNH BÁO XUẤT SỚM: Kỳ này vẫn còn 5 giải trình đang CHỜ DUYỆT. Nếu xuất ngay, file sẽ được      |
|   đánh dấu là BẢN TẠM.                                                                            |
+---------------------------------------------------------------------------------------------------+
| Phạm vi xuất         : (•) Toàn bộ kỳ (46 nhà hàng)   ( ) Chỉ 1 nhà hàng: [Chọn nhà hàng v]       |
| Tùy chọn nội dung    :                                                                            |
|  [x] Tô màu vàng nhạt các ô Đã duyệt (142 ô)                                                      |
|  [x] Tô màu xanh dương nhạt các ô HR sửa trực tiếp (8 ô)                                          |
|  [ ] Gồm cả ô Đang chờ duyệt (tô cam nhạt, giữ nguyên ca gốc)                                     |
|  [x] Chèn ghi chú (Comment) vào từng ô đã sửa (tắt nếu muốn dùng chế độ dự phòng không VML)       |
|  [ ] Thêm sheet phụ "Lịch sử điều chỉnh" (mặc định tắt để giữ nguyên số lượng sheet gốc)          |
|                                                                                                   |
|                                                      [ Tạo file Excel & Tải xuống ]               |
+---------------------------------------------------------------------------------------------------+
```
