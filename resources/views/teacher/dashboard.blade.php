<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trang giảng viên</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<nav class="navbar navbar-dark bg-primary">
    <div class="container">
        <span class="navbar-brand">Hệ thống quản lý sinh viên</span>

        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit" class="btn btn-outline-light">
                Đăng xuất
            </button>
        </form>
    </div>
</nav>

<div class="container py-5">
    <div class="card shadow-sm border-0">
        <div class="card-body p-4">
            <h3 class="text-primary">
                Xin chào, {{ auth()->user()->name }}!
            </h3>

            <p class="text-muted">
                Chào mừng bạn đến với khu vực dành cho giảng viên.
            </p>

            <hr>

            <h5>Thông tin tài khoản</h5>

            <p>
                <strong>Họ và tên:</strong>
                {{ auth()->user()->name }}
            </p>

            <p>
                <strong>Email:</strong>
                {{ auth()->user()->email }}
            </p>

            <p>
                <strong>Vai trò:</strong>
                {{ auth()->user()->role?->name }}
            </p>

            <hr>

            <h5 class="mb-3">Chức năng giảng viên</h5>

            <a href="{{ route('teacher.schedules.index') }}"
               class="btn btn-primary">
                <i class="bi bi-calendar-week"></i>
                Xem lịch giảng dạy
            </a>
        </div>
    </div>
</div>

</body>
</html>
