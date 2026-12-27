# Hệ thống điểm danh học phần

Ứng dụng PHP và MySQL quản lý tài khoản quản trị/giảng viên/sinh viên, lớp học phần, danh sách sinh viên, lịch 15 buổi, điểm danh, mã QR và điểm thành phần.

## Yêu cầu

- PHP 8.1 trở lên; môi trường local dùng XAMPP, hosting cần bật PHP.
- Extension PHP: `pdo_mysql` (bắt buộc), `mbstring` (bắt buộc), `SimpleXML` và `zip` (cần để nhập Excel `.xlsx`).
- MySQL hoặc MariaDB có InnoDB và hỗ trợ `utf8mb4`.
- HTTPS và quyền camera của trình duyệt để quét QR. Nếu không dùng camera, sinh viên có thể nhập mã điểm danh.

## Database chuẩn

- `database/schema.sql` là file SQL duy nhất để tạo **đầy đủ cấu trúc mới**. Tệp tạo 8 bảng có khóa ngoại, chỉ mục và `utf8mb4`; đã bao gồm trường mật khẩu/trạng thái tài khoản của sinh viên.
- `database/seed.sql` chỉ tạo dữ liệu mẫu phục vụ thử nghiệm local. Không chạy trên website thật.

Các bảng: `users`, `course_sections`, `students`, `enrollments`, `course_sessions`, `attendance_records`, `attendance_qr_tokens`, `grade_records`.

## Chạy mới trên XAMPP

1. Chép thư mục dự án vào `C:\xampp\htdocs\DiemDanhQR`.
2. Trong XAMPP Control Panel, khởi động Apache và MySQL.
3. Mở `http://localhost/phpmyadmin`, tạo database trống `diemdanh_qr_v2` với collation `utf8mb4_unicode_ci`.
4. Chọn database vừa tạo, vào **Import**, chọn `database/schema.sql` rồi chạy. Sau khi nhập, kiểm tra đã có đủ 8 bảng.
5. Sao chép `.env.example` thành `.env` ở thư mục gốc (cùng cấp `db.php`). Dùng thông tin local tương ứng:

   ```env
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_NAME=diemdanh_qr_v2
   DB_USER=root
   DB_PASSWORD=
   APP_ENV=development
   APP_TIMEZONE=Asia/Ho_Chi_Minh
   ```

6. Mở `http://localhost/DiemDanhQR/setup.php`, tạo tài khoản quản trị đầu tiên rồi đăng nhập. Sau khi tạo thành công, hệ thống tự tạo `setup.lock` và khóa trang thiết lập; không xóa file khóa khi hệ thống đang vận hành.
7. Chỉ để thử nghiệm, có thể chọn database local và import thêm `database/seed.sql`. File này thêm lớp mẫu và 5 tài khoản sinh viên có mật khẩu ban đầu là mã sinh viên; tuyệt đối không dùng trên website thật.

## Deploy mới lên InfinityFree

### A. Sao lưu và tạo database trống

1. Nếu đang có website/database cũ, dùng phpMyAdmin **Export** để sao lưu trước. Giữ nguyên database cũ cho đến khi website mới đã được kiểm tra.
2. Trong InfinityFree Control Panel, tạo một MySQL database mới/trống. Ghi chính xác database name, username và hostname do hosting cấp.
3. Mở phpMyAdmin từ chính mục **MySQL Databases** của hosting đó, chọn đúng database vừa tạo rồi **Import** `database/schema.sql`.
4. Xác nhận import thành công và thấy đủ 8 bảng. Nếu database đã có bảng trùng tên, dừng lại: không import đè lên database cũ; hãy chọn database trống.

### B. Upload mã nguồn

1. Mở thư mục `htdocs` của đúng domain/subdomain bằng File Manager hoặc FTP.
2. Upload nội dung dự án để các file như `index.php`, `login.php`, `admin-teachers.php`, `db.php`, `.htaccess` nằm trực tiếp trong `htdocs`; thư mục `assets` nằm ngay cạnh chúng. Không tạo thêm lớp `DiemDanhQR` bên trong `htdocs`.
3. Không upload `.env` từ máy local. Có thể bỏ qua thư mục `database` trên hosting vì import SQL được thực hiện trực tiếp trong phpMyAdmin; nếu upload, `.htaccess` chặn truy cập web vào thư mục này.

### C. Cấu hình database và khởi tạo quản trị

1. Tạo `.env` trong `htdocs`, cùng cấp với `db.php`. Thay các giá trị dưới đây bằng thông tin thật trong Control Panel:

   ```env
   DB_HOST=sql###.infinityfree.com
   DB_PORT=3306
   DB_NAME=if0_XXXXXXXX_diemdanh
   DB_USER=if0_XXXXXXXX
   DB_PASSWORD=MAT_KHAU_DATABASE
   APP_ENV=development
   APP_TIMEZONE=Asia/Ho_Chi_Minh
   ```

   `DB_PORT=3306` là cổng MySQL thông dụng, nhưng hãy dùng cổng được hosting chỉ định nếu Control Panel hiển thị cổng khác. `DB_HOST`, `DB_NAME`, `DB_USER` và mật khẩu phải lấy từ thông tin database của chính tài khoản hosting; không dùng `localhost`, `127.0.0.1` hay thông tin XAMPP.

2. Mở HTTPS của website và truy cập `/setup.php`. Tạo quản trị viên đầu tiên; sau khi thành công, hệ thống tự tạo `setup.lock` và khóa trang thiết lập.
3. Xóa `setup.php` hoặc đổi tên thành một tên không thể đoán được, sau đó đổi `APP_ENV=production` trong `.env`. Không xóa `setup.lock`.
4. Đăng nhập, vào **Tài khoản giảng viên**, tạo tài khoản mới. Sau khi thành công, trang phải trở về **Tài khoản giảng viên** và hiện thông báo thành công; không nên chuyển sang tổng quan.
5. Tạo một lớp học phần, phân công giảng viên, tạo/nhập sinh viên và kiểm tra đăng nhập theo từng vai trò.

Không dùng `seed.sql` trên hosting thật. File `.htaccess` chặn truy cập trực tiếp `.env` và `database/`; không tắt các quy tắc này.

## Checklist kiểm tra chức năng sau deploy

1. **Kết nối và khởi tạo:** trang đăng nhập mở được; tạo quản trị viên một lần; đăng xuất và đăng nhập lại. Xác nhận `setup.php` bị từ chối khi `APP_ENV=production` hoặc khi `setup.lock` tồn tại; file `setup.php` đã được xóa hoặc đổi tên trên production.
2. **Giảng viên:** quản trị viên tạo giảng viên; tạo xong vẫn ở trang tài khoản giảng viên và thấy thông báo; giảng viên đăng nhập được; kiểm tra sửa thông tin, khóa/mở khóa và đặt lại mật khẩu.
3. **Lớp học phần:** tạo lớp có 15 buổi, phân công giảng viên; giảng viên chỉ thấy lớp được phân công; thử xóa lớp mẫu và xác nhận lớp cùng dữ liệu ghi danh/điểm/lịch liên quan đã biến mất.
4. **Sinh viên:** tạo tài khoản và ghi danh; sinh viên đăng nhập bằng mã sinh viên/mật khẩu ban đầu, đổi mật khẩu, xem lịch và kết quả.
5. **Sổ học phần:** nhập ngày buổi học, lưu điểm danh và điểm, tải lại trang để xác nhận dữ liệu còn.
6. **Excel:** dùng file `.xlsx` thử nghiệm; cần `zip` và `SimpleXML`. Xác nhận lớp, tài khoản sinh viên và ghi danh được tạo.
7. **QR:** tạo mã bằng tài khoản giảng viên rồi thử quét/nhập mã bằng tài khoản sinh viên đã ghi danh. Hệ thống tự tạo mã mới sau 60 giây; mã cũ bị vô hiệu hóa. Camera cần HTTPS và quyền truy cập.

## Cấu trúc chính

- Trang PHP ở thư mục gốc để giữ đường dẫn triển khai ổn định.
- `assets/css/` và `assets/js/`: giao diện và mã JavaScript.
- `database/schema.sql`: schema chuẩn duy nhất cho cài mới.
- `database/seed.sql`: dữ liệu mẫu local.
- `.env.example`: mẫu cấu hình; `.env` chứa thông tin riêng và không được đưa lên Git/chia sẻ.

## Tự kiểm tra cú pháp

Trong PowerShell tại thư mục dự án:

```powershell
Get-ChildItem -Filter *.php -Recurse | ForEach-Object { php -l $_.FullName }
Get-ChildItem assets\js\*.js | ForEach-Object { node --check $_.FullName }
```

## Kiểm thử xác thực và phân quyền

Chạy unit test backend bằng PHP:

```powershell
& C:\xampp\php\php.exe tests\backend_auth_test.php
& C:\xampp\php\php.exe tests\course_service_test.php
& C:\xampp\php\php.exe tests\attendance_service_test.php
```

Ghi chú session, cookie và phân quyền nằm tại [docs/AUTH_SESSION_PERMISSIONS.md](docs/AUTH_SESSION_PERMISSIONS.md).