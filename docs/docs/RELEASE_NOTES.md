# RELEASE NOTES – DIEMDANHQR v1.0.0

- **Ngày phát hành:** 18/12/2026
- **Repository:** `Beepu64/DiemDanhQR`

## 1. Tính năng chính đã hoàn thiện
- **Quản trị viên (Admin):** Quản lý học phần, lớp học phần, phân công giảng viên, quản lý tài khoản giảng viên/sinh viên, xóa lớp an toàn (xóa kèm dữ liệu liên quan).
- **Giảng viên:** Xem danh sách lớp được phân công, tạo mã QR điểm danh theo buổi, theo dõi và lưu điểm danh/điểm số (có kiểm tra ràng buộc `0–10`).
- **Sinh viên:** Quét/nhập mã QR điểm danh trực tuyến, kiểm tra trạng thái ghi danh và thời hạn mã.

## 2. Cải tiến DevOps & Kiểm thử (QA/CI)
- Thiết lập **GitHub Actions CI Pipeline** (`.github/workflows/ci.yml`) tự động chạy khi `push` / `pull_request` vào nhánh `main`:
  - Kiểm tra cú pháp toàn bộ file **PHP 8.2** (`print0 | xargs -0 -r -n1 php -l`) — tự động báo lỗi đỏ nếu phát hiện lỗi cú pháp.
  - Kiểm tra cú pháp toàn bộ file **JavaScript** trong `assets/js/` (`node --check`).
  - Chạy unit test xác thực và phân quyền (`php tests/backend_auth_test.php`).
  - Quét bảo mật đảm bảo không để lộ file `.env` trong repository.
- Hoàn tất kiểm thử **12/12 Test Case bắt buộc** (`TC-01` → `TC-12`).

## 3. Hạn chế đã biết (Known Issues)
- Đã ghi nhận lỗi trắng trang ở **`TC-02`** trên GitHub Issues (đang chờ bản vá).
- Khuyến nghị xóa/vô hiệu hóa `setup.php` sau khi triển khai thực tế (tham chiếu Issue `#3`).
