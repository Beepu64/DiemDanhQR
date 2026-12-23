# BIÊN BẢN NGHIỆM THU NGƯỜI DÙNG CUỐI (UAT MINUTES)

- **Tên dự án:** Hệ thống Điểm danh bằng mã QR (`DiemDanhQR`)
- **Repository:** `Beepu64/DiemDanhQR`
- **Ngày nghiệm thu:** 18/12/2026
- **Môi trường nghiệm thu:** Localhost (`http://localhost:8000`, PHP `8.2.12`)

## 1. Thành phần tham gia
- **Đại diện QA / DevOps & Tài liệu:** Nguyễn Hoàng Ngân (`hoangngan206`)
- **Đại diện Phát triển / Quản trị Repo:** `Beepu64`

## 2. Nội dung nghiệm thu
Nhóm đã tiến hành rà soát và nghiệm thu các chức năng cốt lõi dựa trên 12 Test Case bắt buộc (`TC-01` → `TC-12`) trong `docs/TEST_CASES.md`:
- Phân quyền truy cập giữa Admin, Giảng viên và Sinh viên hoạt động đúng thiết kế (`TC-01`, `TC-03`, `TC-12`).
- Luồng tạo mã QR, tự xoay mã sau 60 giây, điểm danh hợp lệ, chặn mã cũ, chặn điểm danh trùng và chặn sinh viên chưa ghi danh hoạt động chính xác (`TC-05` → `TC-08`).
- Ràng buộc dữ liệu tạo lớp, đổi mật khẩu lần đầu, giới hạn điểm số (`0–10`) và thao tác xóa lớp học phần kèm dữ liệu liên quan an toàn, không lỗi khóa ngoại (`TC-04`, `TC-09` → `TC-11`).
- CI Pipeline trên GitHub Actions (`.github/workflows/ci.yml`) đã được kích hoạt và vượt qua kiểm tra cú pháp PHP/JS, unit test và quét file `.env`.

## 3. Kết luận
- **Trạng thái:** **Đạt điều kiện nghiệm thu có điều kiện (Conditional Pass)**.
- **Hạng mục theo dõi sau UAT:** Khắc phục lỗi hiển thị trắng trang ở `TC-02` (đã mở GitHub Issue) và vô hiệu hóa/xóa file `setup.php` sau khi triển khai thực tế (Issue `#3`).

| Vai trò | Họ tên / Tài khoản | Xác nhận |
| :--- | :--- | :---: |
| QA / DevOps / Tài liệu | Nguyễn Hoàng Ngân (`hoangngan206`) | Đã ký |
| Leader / Developer | `Beepu64` | Đã ký |
