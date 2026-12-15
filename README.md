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

## 4. Nhập cơ sở dữ liệu demo vào MySQL

File [quan_ly_sinh_vien_backup.sql](database/backups/quan_ly_sinh_vien_backup.sql) chứa cấu trúc bảng và dữ liệu giả lập cho **601 sinh viên, 12 lớp hành chính**. File cũng có lịch học, lượt đăng ký, điểm và điểm danh để chạy thử.

1. Mở **Database** trong Laragon để vào HeidiSQL, rồi kết nối MySQL.
2. Trong tab **Query**, chạy lệnh dưới đây để tạo database mới. Nếu tên `quan_ly_sinh_vien_demo` đã được dùng, chọn tên khác để database nhập dữ liệu luôn trống.

    ```sql
    CREATE DATABASE quan_ly_sinh_vien_demo
        CHARACTER SET utf8mb4
        COLLATE utf8mb4_unicode_ci;
    ```

3. Chọn database vừa tạo ở cột bên trái. Chọn **File → Load SQL file…**, mở `database/backups/quan_ly_sinh_vien_backup.sql` rồi bấm **F9** để chạy toàn bộ file.
4. Mở `.env` và điền tên database, cổng và thông tin đăng nhập MySQL theo máy của bạn.

    ```dotenv
    DB_CONNECTION=mysql
    DB_HOST=127.0.0.1
    DB_PORT=3306
    DB_DATABASE=quan_ly_sinh_vien_demo
    DB_USERNAME=root
    DB_PASSWORD=
    ```

5. Quay lại terminal của VS Code và chạy `php artisan config:clear`.

File SQL đã bao gồm lịch sử migration và dữ liệu demo. Sau khi nhập thành công, chuyển thẳng sang bước 5. Nếu chạy `php artisan migrate --seed`, Laravel sẽ nạp thêm bộ dữ liệu mẫu từ seeder và số lượng sinh viên có thể thay đổi.

## 5. Chạy website

```powershell
php artisan serve
```

Mở [trang đăng nhập](http://localhost:8000/login). Giữ terminal mở trong lúc dùng web. Nhấn **Ctrl+C** khi muốn dừng.

| Vai trò | Email | Mật khẩu mẫu |
| --- | --- | --- |
| Admin | `admin@huit.edu.vn` | `12345678` |
| Giảng viên | `an.gv@huit.edu.vn` | `12345678` |
| Sinh viên | `sv153@huit.edu.vn` | `12345678` |

Ba tài khoản mẫu ở trên trùng với các tài khoản dùng thử trên trang đăng nhập. Các tài khoản demo còn lại dùng địa chỉ `@example.test`.

## Lỗi thường gặp

- **Terminal chưa nhận `php` hoặc `composer`.** Kiểm tra bước **Add Laragon to Path** rồi thoát và mở lại VS Code.
- **MySQL báo `SQLSTATE[HY000] [2002]`.** Kiểm tra MySQL đã chạy và cổng trong `.env` khớp với cổng MySQL.
- **Cổng 8000 đang được dùng.** Chạy `php artisan serve --port=8001` rồi mở [trang đăng nhập ở cổng 8001](http://localhost:8001/login).
