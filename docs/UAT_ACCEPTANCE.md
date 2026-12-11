# Biên bản Kiểm thử Chấp nhận Người dùng (UAT) & Nghiệm thu

## 1. Thông tin chung
- **Dự án:** Hệ thống Điểm danh QR và Quản lý Lớp học phần (`DiemDanhQR`)
- **Product Owner / Giảng viên hướng dẫn:** ...........................................
- **Nhóm thực hiện:** Nam (Backend), Linh (Frontend), Ngân (QA/DevOps)

## 2. Kịch bản kiểm thử UAT
| STT | Vai trò | Kịch bản thao tác thực tế | Tiêu chí chấp nhận | Kết quả |
| :---: | :--- | :--- | :--- | :---: |
| 1 | Admin | Tạo lớp học phần mới, phân công giảng viên và import danh sách sinh viên từ Excel. | Dữ liệu hiển thị đầy đủ, không trùng lặp, đúng ràng buộc. | [ ] Đạt |
| 2 | Giảng viên | Mở lớp được phân công, tạo mã QR điểm danh buổi 1 (hiệu lực 90 giây). | Mã QR sinh thành công, đếm ngược đúng 90 giây. | [ ] Đạt |
| 3 | Sinh viên | Quét mã QR trên điện thoại trong 90 giây và kiểm tra lại kết quả điểm danh. | Điểm danh thành công 1 lần; quét lại hoặc quá 90s bị từ chối. | [ ] Đạt |
| 4 | Giảng viên | Nhập điểm thành phần cho sinh viên (kiểm tra chặn điểm < 0 hoặc > 10) và xem thống kê. | Lưu điểm chính xác, thống kê khớp với số lượt điểm danh. | [ ] Đạt |

## 3. Xác nhận nghiệm thu
- **Kết luận của Product Owner:** [ ] Đồng ý nghiệm thu   [ ] Yêu cầu chỉnh sửa bổ sung

**Đại diện Product Owner** *(Ký, ghi rõ họ tên)* &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; **Đại diện Nhóm (QA Lead - Ngân)** *(Ký, ghi rõ họ tên)*
