# KIỂM THỬ VÀ NGHIỆM THU (TESTING)

Tài liệu này quản lý chiến lược kiểm thử, bộ kịch bản kiểm thử theo từng giai đoạn và nhật ký kết quả chạy test thực tế.

> **Quy tắc:** Không đánh dấu một chức năng hay giai đoạn là hoàn thành nếu chưa có kiểm thử chạy và đạt.

---

## 1. Chiến lược kiểm thử

| Lớp kiểm thử | Công cụ | Phạm vi |
|---|---|---|
| **Unit Test** | PHPUnit | Máy trạng thái giải trình, quy tắc nghiệp vụ (ô trống, ca mới ≠ ca cũ, hạn), `ExcelXmlPatcher`, phân tích header Excel |
| **Feature Test** | PHPUnit / Laravel HTTP Test | Đăng nhập, 2FA, phân quyền & chống IDOR (đổi ID URL), luồng gửi → duyệt → từ chối → gửi lại → rút, khóa lạc quan/đồng thời, upload kỳ chồng lấn |
| **Excel Integrity Test** | `verify_poc.php` + PHPUnit + **Microsoft Excel thật trên Windows** | Kiểm tra XML well-formed, bảo toàn byte-for-byte `connections.xml`, `customXml`, `ctrlProps`, Form Control trong VML, diff đúng các ô sửa, mở bằng Excel không báo lỗi repair |
| **Security Test** | Checklist + Feature Test | IDOR chéo nhà hàng, truy cập trực tiếp ảnh/Excel qua URL, upload file giả mạo MIME, XSS/CSRF, brute-force rate limit |
| **UI / Device Test** | PC Chrome/Edge, iPad Safari, iPhone/Android | Lịch ca dạng bảng/thẻ, side sheet/bottom sheet, chụp ảnh & nén trên điện thoại, chạm ≥ 44px |
| **Deployment Smoke Test** | Checklist sau triển khai | Kiểm tra cả website mới **và** xác nhận IC Checklist không bị ảnh hưởng |

---

## 2. Kết quả kiểm thử Giai đoạn 0 (Ngày 04/12/2026)

### 2.1. Kiểm tra cú pháp Script kiểm tra máy chủ
- **Lệnh:** `[System.Management.Automation.Language.Parser]::ParseFile('D:\giaitrinh-chamcong\scripts\check-server-env.ps1', ...)`
- **Kết quả:** `SYNTAX_OK` (tương thích Windows PowerShell 5.1 trên Windows Server 2016).

### 2.2. Kiểm chứng POC xử lý Excel (`poc/excel-patch/`)
- **Môi trường chạy:** PHP 8.2.4 (XAMPP Win64), extensions `zip`, `dom`, `xml`, `mbstring`.
- **File đầu vào:** `poc/excel-patch/input/sample_DLVT_realistic.xlsx` (mô phỏng sát Phụ lục A: sheet `Vân tay`, merge `E1:U1`, header dòng 2, 31 cột ngày, freeze pane `H3`, dòng lỗi `#N/A` + công thức rác, `connections.xml`, `customXml/item1.xml`, `ctrlProps/ctrlProp1.xml`, `vmlDrawing1.vml` chứa Form Control Button, `calcChain.xml`).
- **Tốc độ xử lý:**
  - Chế độ Full (giá trị + tô màu + comment hợp nhất VML): **58.2 ms**.
  - Chế độ Fallback (giá trị + tô màu + sheet `Lịch sử điều chỉnh`, không sửa VML): **54.2 ms**.

| # | Kịch bản kiểm chứng tự động (`verify_poc.php`) | Kết quả |
|---|---|---|
| TC-P0-01 | Đọc động sheet `Vân tay`, nhận diện header dòng 2, ánh xạ 31 cột ngày, lọc dòng `#N/A` | **PASS** |
| TC-P0-02 | Toàn bộ XML/RELS/VML trong file xuất chế độ FULL đều hợp lệ (well-formed) | **PASS** |
| TC-P0-03 | Bảo toàn byte-for-byte (SHA-256) `xl/ctrlProps/ctrlProp1.xml` | **PASS** |
| TC-P0-04 | Bảo toàn byte-for-byte (SHA-256) `xl/connections.xml` (Power Query) | **PASS** |
| TC-P0-05 | Bảo toàn byte-for-byte (SHA-256) `xl/calcChain.xml` | **PASS** |
| TC-P0-06 | Bảo toàn byte-for-byte (SHA-256) `customXml/item1.xml` | **PASS** |
| TC-P0-07 | Form Control Button gốc (`ObjectType="Button"`) trong `vmlDrawing1.vml` còn nguyên vẹn | **PASS** |
| TC-P0-08 | Thêm đủ 3 shape Note (`ObjectType="Note"`) cho 3 comment mới không trùng `spid` | **PASS** |
| TC-P0-09 | Tạo `xl/comments1.xml` hợp lệ và có đủ comment cho 3 ô `E3`, `E4`, `E5` | **PASS** |
| TC-P0-10 | So sánh toàn bộ ô: 0 ô ngoài danh sách patch bị thay đổi giá trị hoặc style | **PASS** |
| TC-P0-11 | 3 ô patch (`E3`, `E4`, `E5`) nhận đúng giá trị mới và style tô màu nhân bản riêng | **PASS** |
| TC-P0-12 | Thứ tự thẻ con trong `<worksheet>` tuân thủ đúng chuẩn ECMA-376 | **PASS** |
| TC-P0-13 | Chế độ Fallback: toàn bộ XML hợp lệ, `vmlDrawing1.vml` giữ nguyên 100% từng byte, tạo thành công sheet `Lịch sử điều chỉnh` | **PASS** |
| **Tổng** | **22/22 assertions** | **PASS (0 FAIL)** |

### 2.3. Kiểm thử thủ công còn chờ thực hiện (người dùng xác nhận GĐ 0)
- [ ] **TC-P0-MANUAL-01:** Chạy `poc\excel-patch\run_poc.bat "input\DLVT_từ_1_11_đến_hết_17_11.xlsx"` trên file Excel thật của công ty.
- [ ] **TC-P0-MANUAL-02:** Mở cả 2 file output (`*_patched_full.xlsx` và `*_patched_fallback_audit.xlsx`) bằng **Microsoft Excel trên Windows**, xác nhận:
  1. Không hiện hộp thoại cảnh báo sửa file ("We found a problem with some content...").
  2. Màu tô 3 trạng thái hiển thị rõ ràng, không mất viền/font gốc.
  3. Di chuột vào ô có comment hiện đúng nội dung tiếng Việt có dấu (bản `full`), và sheet `Lịch sử điều chỉnh` đọc tốt (bản `fallback`).
  4. Freeze pane `H3`, tiêu đề gộp `E1:U1`, Form Control và Power Query gốc còn nguyên.

---

## 3. Kết quả kiểm thử Giai đoạn 1 (`v0.1.0` — Ngày 04/12/2026)

- **Lệnh chạy:** `C:\xampp\php\php.exe artisan test`
- **Môi trường:** PHP 8.2.4 (XAMPP Win64), Laravel 12.75.0, Livewire 3.8.13, PhpSpreadsheet 2.4.10, SQLite in-memory.
- **Kết quả tổng:** **13/13 PASS (92 assertions, 0 FAIL, 34.83s)**.

| Nhóm kiểm thử | Test Case | Kết quả |
|---|---|---|
| `Tests\Unit\TotpServiceTest` | Sinh Base32 secret, mã 6 số RFC 6238, kiểm chứng dung sai ±30s, URI `otpauth://`, render QR SVG | **PASS** |
| `Tests\Unit\AuditLogImmutabilityTest` | Chặn tuyệt đối thao tác `update` và `delete` trên `audit_logs` (ném `LogicException`) | **PASS** |
| `Tests\Feature\AuthAndSecurityTest` | Đăng nhập email/username, chặn tài khoản bị khóa, khóa tạm sau 5 lần sai, ép đổi mật khẩu lần đầu, 2FA bắt buộc cho Admin/HR + challenge OTP, cấu hình kênh thông báo cá nhân (tắt cả 2 kênh) | **PASS** |
| `Tests\Feature\RbacAndIdorTest` | Phân quyền 3 vai trò Admin/HR/Nhà hàng; **Chống IDOR:** user Nhà hàng A đổi URL sang Nhà hàng B nhận `403 Forbidden`; kiểm tra Query Scope `accessibleBy()` | **PASS** |
| `Tests\Feature\ExcelImportAndOverlapTest` | Upload file mẫu mô phỏng Phụ lục A (50 NV, 4 nhà hàng, 2 dòng lỗi `#N/A`), lưu file gốc ngoài `public/`, tải CSV lỗi có BOM, nhập kỳ & tự tạo mã ca/nhà hàng/nhân viên, phát hiện trùng SHA-256, chồng lấn `update_ok` **tuyệt đối không ghi đè ô `approved`**, cập nhật đổi tên nhân viên kèm Audit Log | **PASS** |
| `Tests\Feature\ExampleTest` | Chuyển hướng `/` sang `/login` khi chưa đăng nhập | **PASS** |

---

## 4. Kết quả kiểm thử Giai đoạn 2 (`v0.2.0` — Ngày 04/12/2026)

- **Lệnh chạy:** `C:\xampp\php\php.exe artisan test`
- **Kết quả tổng toàn hệ thống (GĐ 1 + GĐ 2):** **17/17 PASS (150 assertions, 0 FAIL)**.

| Nhóm kiểm thử mới GĐ 2 | Test Case | Kết quả |
|---|---|---|
| `Tests\Feature\ExplanationWorkflowTest` | Gửi giải trình 1 ô không cần ảnh; chặn gửi trùng khi ô đang mở; rút giải trình khi `pending` giải phóng `open_lock_key`; gửi bổ sung vòng 2 bảo toàn nguyên vẹn vòng 1 | **PASS** |
| `Tests\Feature\ExplanationWorkflowTest` | Gửi hàng loạt nhiều ô chung `group_key` ULID; chặn ô trống (`original_code = null`); chặn `ca mới == ca hiện tại`; chặn khóa lạc quan (`version` cũ); chặn HR gửi thay Nhà hàng (`403`) | **PASS** |
| `Tests\Feature\ExplanationWorkflowTest` | Chặn gửi khi quá hạn; lệnh Scheduler `shift:expire-overdue` chuyển giải trình & ô quá hạn sang `expired` + khóa nhà hàng; HR gia hạn riêng → Nhà hàng gửi bổ sung lại thành công | **PASS** |
| `Tests\Feature\EvidenceAndSecurityTest` | Chặn file giả mạo đuôi `.jpg` (MIME thật `text/html`); nén & resize ảnh thật `2200×1600` xuống `≤ 1600px` + tạo thumbnail lưu ngoài `public/`; **Chống IDOR:** Nhà hàng A & HR xem được ảnh (`200` + AuditLog `evidence.view`), Nhà hàng B truy cập ảnh/chi tiết/rút giải trình của Nhà hàng A bị **`403 Forbidden`** | **PASS** |

---

## 5. Kết quả kiểm thử Giai đoạn 3 (`v0.3.0` — Ngày 04/12/2026)

- **Lệnh chạy:** `C:\xampp\php\php.exe artisan test`
- **Kết quả tổng toàn hệ thống (GĐ 1 + GĐ 2 + GĐ 3):** **24/24 PASS (215 assertions, 0 FAIL, 22.60s)**.

| Nhóm kiểm thử mới GĐ 3 | Test Case | Kết quả |
|---|---|---|
| `Tests\Feature\ApprovalAndDirectEditTest` | Luồng khép kín nhiều vòng: gửi vòng 1 → HR từ chối thiếu lý do bị chặn → HR từ chối có lý do + ghi chú nội bộ (nhà hàng không thấy ghi chú nội bộ) → gửi lại vòng 2 → HR đồng ý duyệt (`current_code` đổi ngay, `original_code` bất biến, `change_source=explanation`, Audit Log đầy đủ) | **PASS** |
| `Tests\Feature\ApprovalAndDirectEditTest` | Chống race condition: Nhà hàng rút giải trình → HR cố duyệt ngay sau đó bị chặn, `current_code` giữ nguyên | **PASS** |
| `Tests\Feature\ApprovalAndDirectEditTest` | Duyệt hàng loạt & Từ chối hàng loạt (từ chối hàng loạt thiếu lý do bị chặn) | **PASS** |
| `Tests\Feature\ApprovalAndDirectEditTest` | HR sửa trực tiếp: Nhà hàng bị `403`, HR thiếu lý do bị chặn, HR nhập lý do cập nhật `current_code`, `change_source=hr_direct`, bảo toàn `original_code`, ghi Audit Log `roster.direct_edit` | **PASS** |
| `Tests\Feature\NotificationsAndSettingsTest` | Tôn trọng cài đặt từng user: cả 2 kênh (`database` + `mail`), chỉ in-app (`database`), tắt cả 2 (0 thông báo), chế độ Digest (`notification_digests` + lệnh `shift:send-email-digests` gửi `DigestSummaryMail`) | **PASS** |
| `Tests\Feature\NotificationsAndSettingsTest` | Lệnh nhắc hạn `shift:send-deadline-reminders` gửi đúng 1 lần không trùng lặp + giao diện `/notifications` đánh dấu đã đọc tất cả | **PASS** |
| `Tests\Feature\NotificationsAndSettingsTest` | Trang `/admin/settings`: HR bị `403`, Admin cập nhật tham số lưu vào `settings` | **PASS** |

---

## 6. Kết quả kiểm thử Giai đoạn 4 (`v0.4.0` — Ngày 05/12/2026)

- **Lệnh chạy:** `C:\xampp\php\php.exe artisan test`
- **Kết quả tổng toàn hệ thống (GĐ 1 → GĐ 4):** **26/26 PASS (1.141 assertions, 0 FAIL, 8.14s)**.

| Nhóm kiểm thử mới GĐ 4 | Test Case | Kết quả |
|---|---|---|
| `Tests\Feature\ExcelImportExportRoundTripTest` | Luồng đầy đủ Nhập file mẫu Phụ lục A → Giải trình & Duyệt ô 1 (`Z_NEW`) → HR sửa trực tiếp ô 2 (`Z_HR`) → Giải trình chờ duyệt ô 3 (`pending`) → Xuất Excel gốc chế độ FULL: tự đánh dấu `_BAN_TAM`, bảo toàn SHA-256 100% `connections.xml`, `customXml/item1.xml`, `ctrlProps/ctrlProp1.xml`, `calcChain.xml`, Form Control `ObjectType="Button"` trong `vmlDrawing1.vml` còn nguyên bên cạnh 3 Note mới, đúng 3 ô đổi giá trị/style (ô pending giữ ca gốc), **0 ô khác thay đổi** (~900+ assertions); kiểm thử chế độ dự phòng giữ nguyên `vmlDrawing1.vml` byte-for-byte + thêm sheet `"Lịch sử điều chỉnh"`; chặn Nhà hàng xuất/tải (`403`) | **PASS** |
| `Tests\Feature\ReportsAndDashboardTest` | Báo cáo `/reports` lọc đa chiều & KPI chính xác; Dashboard HR hiển thị bảng tiến độ theo nhà hàng & cảnh báo `Trễ hạn`; xuất bảng Excel `/reports/export` trả về `.xlsx` hợp lệ; **Chống IDOR:** Nhà hàng A chỉ thấy dữ liệu của mình và bị `403` khi truy vấn `/reports` hoặc `/reports/export` của Nhà hàng B | **PASS** |

### 6.1. Kiểm thử khắc phục lỗi VML/XML trên file Excel thật (`v0.4.1` — Ngày 05/12/2026)

- **PHPUnit toàn hệ thống:** **29/29 PASS (1.166 assertions, 0 FAIL, 13.27s)** — bổ sung 3 test hồi quy trong `ExcelImportExportRoundTripTest`:
  1. `test_export_handles_real_excel_vml_with_unclosed_html_tags_and_entities`: tái hiện đúng VML thật của Microsoft Excel chứa `<br>`, `<hr>`, `&nbsp;`, `o:idmap data="3"`, `Button 2` (`_x0000_s3074`) ở cả 2 chế độ bật và tắt Comment → **PASS**.
  2. `test_vml_note_dedup_does_not_cross_match_across_different_client_data_blocks`: xác nhận phát hiện trùng tọa độ Note bằng DOM/XPath không khớp chéo giữa 2 khối `<x:ClientData>` → **PASS**.
  3. `test_verify_well_formed_zip_still_rejects_genuinely_corrupted_vml`: xác nhận `verifyWellFormedZip()` vẫn chặn nghiêm ngặt mọi file XML/VML bị hỏng thật sự → **PASS**.
- **Kiểm chứng trực tiếp bằng Microsoft Excel (Office 16/365 COM Automation) trên file công ty thật `DLVT từ 1.11 đến hết 17.11.xlsx`:**
  - Chế độ 1 (Có Comment, giữ đúng 1 sheet): Mở thành công không cảnh báo lỗi; 5 ô vá (3 Đã duyệt vàng `#FFF3CD`, 1 HR sửa trực tiếp xanh `#CFE2FF`, 1 Chờ duyệt cam `#FFE5D0` giữ nguyên ca gốc); 5 Comment tiếng Việt hiển thị đầy đủ; `Button 2` (`Shape Type=8` Form Control), vùng gộp `E1:U1` và `Connections=1` (Power Query) còn nguyên vẹn → **PASS**.
  - Chế độ 2 (Tắt Comment, giữ đúng 1 sheet): Mở thành công không cảnh báo lỗi; 0 Comment, `Button 2` & màu tô 3 trạng thái nguyên vẹn → **PASS**.
  - Chế độ 3 (Có Comment + sheet phụ `Lịch sử điều chỉnh`): Mở thành công 2 sheet (`Vân tay` + `Lịch sử điều chỉnh`), đầy đủ Comment & Form Control → **PASS**.

---

## 7. Kết quả kiểm thử Giai đoạn 5 (`v1.0.0` — Ngày 05/12/2026)

- **Lệnh chạy:** `C:\xampp\php\php.exe artisan test`
- **Kết quả tổng toàn hệ thống (GĐ 1 → GĐ 5):** **34/34 PASS (1.212 assertions, 0 FAIL, 9.31s)**.

| Nhóm kiểm thử mới GĐ 5 | Test Case | Kết quả |
|---|---|---|
| `Tests\Feature\Phase5SecurityPwaHealthTest` | Gắn đủ Security Headers (`X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy`, `Content-Security-Policy`) và `Cache-Control: no-store` trên trang đã đăng nhập | **PASS** |
| `Tests\Feature\Phase5SecurityPwaHealthTest` | Tự đăng xuất khi không hoạt động (`EnforceSessionIdleTimeout`): cho qua khi còn hạn hoạt động, tự đăng xuất + ghi `AuditLog` (`auth.idle_logout`) + chuyển về `/login` khi quá hạn | **PASS** |
| `Tests\Feature\Phase5SecurityPwaHealthTest` | Kiểm chứng đủ tài nguyên PWA (`manifest.json`, `sw.js`, `offline.html`, `icon-192.png`, `icon-512.png`, `apple-touch-icon.png`) và xác nhận `sw.js` không cache `/evidence`, `/exports` | **PASS** |
| `Tests\Feature\Phase5SecurityPwaHealthTest` | Cache `Setting::allCached()` và `ShiftCode::activeCached()` tự động xóa & làm mới ngay khi cập nhật | **PASS** |
| `Tests\Feature\Phase5SecurityPwaHealthTest` | Trang `/admin/system-health` chỉ cho Admin (`200`), chặn HR & Nhà hàng (`403`); xóa `failed_jobs`; lệnh `shift:cleanup-storage` (`--dry-run` và chạy thật) dọn batch lỗi quá 7 ngày nhưng **giữ nguyên 100% file Excel gốc đã import** | **PASS** |
| **Diễn tập Sao lưu & Khôi phục thực tế** | Chạy `scripts\backup-system.bat` → `scripts\restore-drill.bat` trên môi trường Windows thật: SHA-256 khớp 3/3 tệp, giải nén 21 tệp từ `storage_private.zip`, kiểm tra toàn vẹn CSDL (`PRAGMA integrity_check = ok`, 21.923 dòng `shift_records`), xuất `restore-drill-report.txt` | **PASS** |

---

## 7. Kế hoạch kiểm thử các giai đoạn tiếp theo

- **Giai đoạn 1 (`v0.1.0`):** Auth, 2FA, RBAC, IDOR test (user nhà hàng A thử gọi URL nhà hàng B → `403`), Upload Excel thật (~1.100 dòng), lọc dòng lỗi, kỳ chồng lấn (không ghi đè ô `approved`), hiển thị lịch ca PC & Mobile.
- **Giai đoạn 2 (`v0.2.0`):** Ô trống bị chặn ở cả UI và POST API, giải trình 1 ô & nhiều ô, nén ảnh client + xóa EXIF server, truy cập ảnh trái phép → `403`, rút giải trình, hết hạn bị chặn, 2 tab cùng gửi (khóa lạc quan).
- **Giai đoạn 3 (`v0.3.0`):** Duyệt cập nhật `current_code`, từ chối thiếu lý do bị chặn, gửi lại vòng 2–3 giữ nguyên lịch sử vòng 1, HR duyệt đúng lúc nhà hàng rút (race condition test), HR sửa trực tiếp, thông báo đúng cài đặt từng user, Audit Log đầy đủ.
- **Giai đoạn 4 (`v0.4.0`):** Độ chính xác số liệu báo cáo, xuất Excel giữ form gốc với nhiều nhà hàng/nhiều ô, cảnh báo xuất tạm khi còn ô `pending`.
- **Giai đoạn 5 (`v1.0.0`):** UAT thí điểm với 2–3 nhà hàng + HR, backup & khôi phục thử, rà soát bảo mật và xác nhận IC Checklist vận hành bình thường.
