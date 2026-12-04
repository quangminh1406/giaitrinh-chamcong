# POC Xử lý Excel (Giai đoạn 0) — Direct OOXML Patching

## 1. Mục tiêu POC

Chứng minh phương án **vá trực tiếp file `.xlsx` gốc bằng `ZipArchive` + `DOMDocument`** hoạt động ổn định, bảo toàn 100% cấu trúc gốc của file `DLVT_*.xlsx` (bao gồm Form Control ẩn, Power Query `connections.xml`, `customXml`, `vmlDrawing`, `mergeCells`, freeze pane `H3`, định dạng bảng gốc) mà không cần dùng PhpSpreadsheet để ghi lại toàn bộ workbook.

## 2. Cấu trúc thư mục POC

- `ExcelXmlPatcher.php`: Bộ đọc nhanh cấu trúc và vá trực tiếp XML (giá trị ô, tô màu bằng nhân bản style gốc, chèn comment hợp nhất an toàn vào VML, và chế độ dự phòng).
- `create_sample_fixture.php`: Tạo file mẫu mô phỏng sát Phụ lục A (`PLAN.md`), có đủ `connections.xml`, `customXml`, `ctrlProps`, `vmlDrawing1.vml` chứa Form Control Button, freeze pane `H3`, dòng lỗi `#N/A`.
- `run_poc.php`: Chạy vá file mẫu hoặc **file Excel thực tế** của công ty, sinh ra 2 bản xuất:
  1. `output/*_patched_full.xlsx`: Đổi giá trị + tô màu (3 trạng thái) + chèn ghi chú ô (comment hợp nhất VML giữ nguyên Form Control).
  2. `output/*_patched_fallback_audit.xlsx`: Đổi giá trị + tô màu + **không động chạm VML** + thêm sheet phụ `Lịch sử điều chỉnh` (phương án dự phòng).
- `verify_poc.php`: Kiểm chứng tự động cấu trúc ZIP, tính hợp lệ XML, hash SHA-256 bảo toàn thành phần đặc biệt, so sánh từng ô và thứ tự thẻ ECMA-376.
- `run_poc.bat`: Script chạy nhanh trên Windows.

## 3. Cách chạy kiểm thử trên file Excel thật của công ty

1. Copy file `DLVT_từ_1_11_đến_hết_17_11.xlsx` vào thư mục `poc\excel-patch\input\`.
2. Mở CMD/PowerShell tại `poc\excel-patch\` và chạy:
   ```bat
   run_poc.bat "input\DLVT_từ_1_11_đến_hết_17_11.xlsx"
   ```
3. Mở cả 2 file trong `poc\excel-patch\output\` bằng **Microsoft Excel trên Windows** để kiểm tra:
   - Excel mở mượt, **không hiện cảnh báo sửa lỗi ("We found a problem with some content...")**.
   - 3 ô thử nghiệm hiển thị đúng màu (vàng nhạt / xanh dương nhạt / cam nhạt), đúng giá trị mới, có chấm đỏ comment ở góc trên phải (ở bản `full`) hoặc có sheet `Lịch sử điều chỉnh` (ở bản `fallback`).
   - Toàn bộ dòng, cột, freeze pane `H3`, tiêu đề gộp `E1:U1`, Power Query và Form Control gốc còn nguyên vẹn.
