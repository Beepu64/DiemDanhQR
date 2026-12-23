# BÁO CÁO KIỂM THỬ (TEST REPORT) — HỆ THỐNG DIEMDANHQR

- **Dự án:** Hệ thống Điểm danh bằng mã QR (`Beepu64/DiemDanhQR`)
- **Người thực hiện:** Nguyễn Hoàng Ngân (`hoangngan206` – QA / DevOps)
- **Môi trường kiểm thử:** Localhost (`http://localhost:8000`), PHP `8.2.12`, Chrome / Windows
- **Ngày hoàn thành:** 18/12/2026
- **Phạm vi kiểm thử:** 12 Test Case bắt buộc (`TC-01` → `TC-12`) theo `docs/TEST_CASES.md`.

## 1. Tổng quan kết quả
- **Tổng số Test Case:** 12
- **Pass:** 11/12
- **Fail / Ghi nhận lỗi (Bug Issue):** 1/12 (`TC-02` — đã báo cáo trên GitHub Issue)

## 2. Chi tiết kết quả thực thi

| Mã TC | Tên Test Case | URL / File kiểm thử | Trạng thái | Ghi chú thực tế / Minh chứng | Reviewer |
| :--- | :--- | :--- | :---: | :--- | :--- |
| **TC-01** | Đăng nhập sai mật khẩu | `login.php` | **Pass** | Từ chối đăng nhập, hiển thị lỗi, không tạo session. | Nam |
| **TC-02** | Sinh viên truy cập trang quản trị | `admin.php`, `admin-sections.php` | **Fail (Issue)** | Ghi nhận lỗi hiển thị trắng trang khi truy cập trái quyền; đã mở GitHub Issue `[Bug][TC-02]`. | Nam |
| **TC-03** | Giảng viên truy cập lớp không được phân công | `teacher.php`, `teacher-workbench.php` | **Pass** | Khi truyền `class_id=999`, hệ thống bỏ qua và chỉ hiển thị đúng lớp `17423E · N02` của `gv01`. | Nam |
| **TC-04** | Tạo lớp thiếu dữ liệu bắt buộc | `admin-sections.php` | **Pass** | Hệ thống báo lỗi thiếu thông tin, không lưu bản ghi rỗng. | Linh |
| **TC-05** | Điểm danh bằng mã QR hợp lệ | `teacher-workbench.php`, `student-attendance.php`, `api.php` | **Pass** | Ghi nhận trạng thái "Có mặt" hợp lệ. | Nam |
| **TC-06** | Điểm danh bằng mã cũ sau khi xoay | `student-attendance.php`, `api.php` | **Pass** | Hệ thống tự xoay mã sau 60 giây và từ chối mã cũ đã hết hạn. | Nam |
| **TC-07** | Điểm danh hai lần | `student-attendance.php`, `api.php` | **Pass** | Chặn ghi trùng điểm danh trong cùng buổi học. | Nam |
| **TC-08** | Sinh viên chưa ghi danh quét mã | `student-attendance.php`, `api.php` | **Pass** | Từ chối và báo sinh viên không thuộc lớp học phần. | Nam |
| **TC-09** | Đổi mật khẩu lần đầu | `student-change-password.php`, `teacher-change-password.php` | **Pass** | Cập nhật mật khẩu mới thành công, mật khẩu cũ bị từ chối. | Nam |
| **TC-10** | Nhập điểm ngoài khoảng | `teacher-workbench.php`, `api.php` | **Pass** | Chặn lưu điểm ngoài khoảng `0–10` và báo lỗi rõ ràng. | Linh |
| **TC-11** | Xóa lớp và dữ liệu liên quan | `admin-sections.php` | **Pass** | Hiện hộp thoại xác nhận; sau khi xác nhận báo *"Đã xóa học phần và toàn bộ dữ liệu liên quan."* | Nam |
| **TC-12** | Truy cập khi chưa đăng nhập | `admin.php`, `teacher.php`, `student.php` | **Pass** | Tự động chuyển hướng về `login.php`. | Nam |

## 3. Vấn đề tồn đọng & Đề xuất
- Xử lý dứt điểm lỗi trắng trang ở **`TC-02`** (cần chuyển hướng về `student.php` hoặc trả trang lỗi 403 thân thiện).
- Vô hiệu hóa hoặc xóa file `setup.php` sau khi khởi tạo CSDL (theo Issue `#3`).
- **[UI/Bug – Issue `#<số_issue>`]:** Trang **Kết quả học tập** (`student-results.php`) bị cắt chữ tên học phần (`"Lập trình thiết bị di"` thay vì `"Lập trình thiết bị di động"`) và các cột điểm hiển thị thừa 4 chữ số thập phân (`10.0000`, `8.0000`, `9.0000`). Đề xuất kiểm tra lại độ dài cột dữ liệu/CSS và định dạng lại số điểm còn `0–2` chữ số thập phân.
