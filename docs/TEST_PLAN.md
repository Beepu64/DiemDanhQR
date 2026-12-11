# Kế hoạch Kiểm thử (Test Plan) — Hệ thống DiemDanhQR

## 1. Mục tiêu & Phạm vi kiểm thử
- **Mục tiêu:** Đảm bảo hệ thống điểm danh QR hoạt động chính xác theo phân quyền (Admin, Giảng viên, Sinh viên), bảo mật phiên đăng nhập, ràng buộc thời hạn mã QR 90 giây và toàn vẹn dữ liệu CSDL MySQL.
- **Phạm vi kiểm thử:**
  - Xác thực & Phân quyền (`login.php`, `logout.php`, `auth.php`, `*-change-password.php`).
  - Quản trị lớp, giảng viên, sinh viên & import Excel (`admin.php`, `admin-sections.php`, `admin-students.php`, `admin-teachers.php`, `import_excel.php`).
  - Tạo & quét mã QR điểm danh (`teacher-workbench.php`, `student-attendance.php`, `api.php`).
  - Quản lý điểm, thống kê & xem kết quả (`teacher-workbench.php`, `student-results.php`, `student-courses.php`).

## 2. Môi trường & Dữ liệu kiểm thử
- **Local:** Windows + XAMPP/Laragon (PHP 8.2, MySQL/MariaDB), trình duyệt Chrome/Edge.
- **Staging:** Hosting/Server có bật **HTTPS** (bắt buộc để điện thoại cấp quyền Camera quét QR).
- **Dữ liệu test:** Dùng dữ liệu giả lập (100 – 1.000 sinh viên ảo cho test hiệu năng), không dùng dữ liệu thật.

## 3. Phân loại mức độ lỗi (Severity)
- **Critical:** Lộ `.env`/mật khẩu, sinh viên vào được trang Admin, điểm danh qua mặt thời hạn 90s.
- **High:** Lỗi chức năng chính (không tạo được QR, không lưu được điểm, lỗi khóa ngoại khi xóa lớp).
- **Medium:** Thông báo lỗi chưa rõ ràng, nhập Excel sai định dạng không cảnh báo.
- **Low:** Lỗi chính tả, lệch giao diện nhỏ trên điện thoại.

## 4. Tiêu chí hoàn thành
- Thực thi 100% Test Case bắt buộc (`TC-01` đến `TC-12`), tỷ lệ đạt (Pass) tối thiểu **95%**, không còn lỗi Critical hoặc High.
