# Hệ thống Quản lý Sinh viên và Lớp học

Ứng dụng web dùng Laravel và MySQL với ba vai trò **Admin**, **Giảng viên** và **Sinh viên**. Hướng dẫn này dùng Git, Laragon và VS Code trên Windows.

## 1. Tải mã nguồn

Mở terminal tại thư mục bạn muốn lưu dự án và chạy:

```powershell
git clone --branch main https://github.com/TranThanhTam2111/LTMaNguonMo.git
```

Thư mục `LTMaNguonMo` vừa tải có file `artisan` và `composer.json`.

## 2. Cấu hình Laragon

1. Mở Laragon và bấm biểu tượng **răng cưa**. Tại **Document Root**, chọn thư mục `LTMaNguonMo` vừa clone.
2. Quay lại màn hình chính và bấm **Start All** để khởi động MySQL.
3. Chọn **Menu → Tools → Path → Add Laragon to Path** để terminal nhận lệnh `php` và `composer`.
4. Thoát hẳn VS Code, mở lại và chọn **File → Open Folder** để mở thư mục `LTMaNguonMo`. Sau đó chọn **Terminal → New Terminal**.

Dự án cần PHP 8.3 trở lên, các tiện ích PHP `pdo_mysql`, `zip` (đọc file Excel), Composer 2 và MySQL 8. Có thể kiểm tra phiên bản PHP và Composer bằng `php -v` và `composer -V`.

## 3. Cài thư viện

Trong terminal của VS Code, chạy:

```powershell
composer install
```

Nếu dự án chưa có file `.env`, chạy tiếp:

```powershell
Copy-Item .env.example .env
php artisan key:generate
```

## 4. Nhập dữ liệu MySQL

Bật **Start All** trong Laragon, mở **Database** để vào HeidiSQL rồi chọn một trong hai cách:

### Dùng đúng dữ liệu nhóm đã chỉnh

1. Nhận riêng từ nhóm file `quan_ly_sinh_vien_tu_tao_csdl.sql`.
2. Kết nối MySQL trong HeidiSQL. Chọn **File → Load SQL file…**, mở file vừa nhận rồi nhấn **F9**. File tự tạo database `quan_ly_sinh_vien_nhom` và nạp dữ liệu gốc gồm **601 sinh viên, 12 lớp**.
3. Đặt `DB_DATABASE=quan_ly_sinh_vien_nhom` trong `.env`.

Nếu `quan_ly_sinh_vien_nhom` đã có đúng dữ liệu nhóm trên máy, dùng lại database đó và bỏ qua bước nhập.

### Dùng file SQL có sẵn khi clone

Nếu chưa nhận file tự tạo database, dùng `quan_ly_sinh_vien.sql` ở **thư mục gốc của repo**. File này có 601 sinh viên và 12 lớp, nhưng cần chọn database trống trước khi chạy.

1. Trong HeidiSQL, tạo một database trống, ví dụ `quan_ly_sinh_vien_demo`, rồi chọn database đó ở cột bên trái.
2. Chọn **File → Load SQL file…**, mở `quan_ly_sinh_vien.sql` ở thư mục gốc và nhấn **F9** để thực thi.
3. Đặt `DB_DATABASE=quan_ly_sinh_vien_demo` trong `.env`. Nếu đặt tên khác ở bước 1, dùng đúng tên đó.

File `database/backups/quan_ly_sinh_vien_backup.sql` là bản lưu cũ với **751 sinh viên, 15 lớp**. Cài đặt phiên bản hiện tại theo một trong hai cách ở trên.

### Cấu hình kết nối

Ví dụ cấu hình `.env` khi dùng file gốc của nhóm:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=quan_ly_sinh_vien_nhom
DB_USERNAME=root
DB_PASSWORD=
```

Điền tài khoản, mật khẩu và cổng MySQL theo máy của bạn. Sau khi lưu `.env`, chạy `php artisan config:clear` rồi chạy `php artisan migrate` để áp dụng các cập nhật cấu trúc cơ sở dữ liệu. Dữ liệu đã có trong file SQL.

## 5. Chạy website

```powershell
php artisan serve
```

Mở [trang đăng nhập](http://localhost:8000/login). Giữ terminal mở trong lúc dùng web. Nhấn **Ctrl+C** khi muốn dừng.

Các tài khoản dưới đây áp dụng cho file SQL ở thư mục gốc của repo. Nếu nhập bộ dữ liệu khác, dùng tài khoản của bộ dữ liệu đó.

| Vai trò | Email | Mật khẩu mẫu |
| --- | --- | --- |
| Admin | `admin@huit.edu.vn` | `12345678` |
| Giảng viên | `an.gv@huit.edu.vn` | `12345678` |
| Sinh viên | `sv153@huit.edu.vn` | `12345678` |

## Lỗi thường gặp

- **Terminal chưa nhận `php` hoặc `composer`.** Kiểm tra bước **Add Laragon to Path** rồi thoát và mở lại VS Code.
- **MySQL báo `SQLSTATE[HY000] [2002]`.** Kiểm tra MySQL đã chạy và cổng trong `.env` khớp với cổng MySQL.
- **Cổng 8000 đang được dùng.** Chạy `php artisan serve --port=8001` rồi mở [trang đăng nhập ở cổng 8001](http://localhost:8001/login).
