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

## 4. Tạo cơ sở dữ liệu và nạp dữ liệu mẫu

Mở **Database** trong Laragon để vào HeidiSQL. Kết nối MySQL rồi chạy câu lệnh sau trong tab **Query**:

```sql
CREATE DATABASE IF NOT EXISTS quan_ly_sinh_vien
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
```

Mở file `.env` và kiểm tra các dòng sau. Điền cổng, tên tài khoản và mật khẩu theo cấu hình MySQL trên máy.

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=quan_ly_sinh_vien
DB_USERNAME=root
DB_PASSWORD=
```

Nếu database `quan_ly_sinh_vien` đã có dữ liệu cần giữ, hãy tạo database mới với tên khác và sửa `DB_DATABASE` cho khớp.

Quay lại terminal VS Code rồi chạy:

```powershell
php artisan config:clear
php artisan migrate --seed
```

Lệnh `php artisan migrate --seed` tạo bảng và nạp dữ liệu mẫu, bao gồm tài khoản đăng nhập. Bước nạp sinh viên có thể mất vài phút. Đợi terminal báo hoàn tất trước khi chạy web.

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

## Lỗi thường gặp

- **Terminal chưa nhận `php` hoặc `composer`.** Kiểm tra bước **Add Laragon to Path** rồi thoát và mở lại VS Code.
- **MySQL báo `SQLSTATE[HY000] [2002]`.** Kiểm tra MySQL đã chạy và cổng trong `.env` khớp với cổng MySQL.
- **Cổng 8000 đang được dùng.** Chạy `php artisan serve --port=8001` rồi mở [trang đăng nhập ở cổng 8001](http://localhost:8001/login).
