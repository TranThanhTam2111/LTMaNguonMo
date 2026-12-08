<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Quản Lý Sinh Viên')</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <style>
        body {
            min-height: 100vh;
            overflow-x: hidden;
        }

        .sidebar {
            width: 250px;
            min-height: 100vh;
            background-color: #1e293b;
        }

        .sidebar .nav-link {
            color: #cbd5e1;
            padding: 12px 20px;
            border-radius: 6px;
            margin: 4px 10px;
        }

        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            background-color: #3b82f6;
            color: #fff;
        }

        .sidebar .nav-link i {
            margin-right: 10px;
        }
    </style>
</head>

<body class="bg-light">
    <div class="d-flex">

        <aside class="sidebar d-flex flex-column flex-shrink-0 text-white">

            <div class="p-3 border-bottom border-secondary">
                <h5 class="mb-0 fw-bold text-center text-info">ADMIN PANEL</h5>
                <small class="d-block text-center text-secondary">
                    Quản lý sinh viên
                </small>
            </div>

            <ul class="nav nav-pills flex-column mb-auto mt-2">
                <li class="nav-item">
                    <a href="/admin" class="nav-link {{ request()->is('admin') ? 'active' : '' }}">
                        <i class="bi bi-speedometer2"></i> Tổng quan
                    </a>
                </li>

                <li>
                    <a href="/admin/schedules" class="nav-link {{ request()->is('admin/schedules*') ? 'active' : '' }}">
                        <i class="bi bi-calendar3"></i> Tạo lịch giảng viên
                    </a>
                </li>

                <li>
                    <a href="/admin/teachers" class="nav-link {{ request()->is('admin/teachers*') ? 'active' : '' }}">
                        <i class="bi bi-person-badge"></i> Quản lý giảng viên
                    </a>
                </li>

                <li>
                    <a href="/admin/students" class="nav-link {{ request()->is('admin/students*') ? 'active' : '' }}">
                        <i class="bi bi-mortarboard"></i> Quản lý sinh viên
                    </a>
                </li>
            </ul>

            <!-- Nút đăng xuất -->
            <div class="p-3 border-top border-secondary">
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-outline-light w-100">
                        <i class="bi bi-box-arrow-right"></i>
                        Đăng xuất
                    </button>
                </form>
            </div>

        </aside>

        <div class="flex-grow-1 d-flex flex-column">

            <header class="bg-white shadow-sm px-4 py-3 d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-bold text-secondary">
                    @yield('page-title', 'Bảng điều khiển')
                </h6>

                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-person-circle text-primary fs-5"></i>
                    <span class="fw-semibold">
                        {{ auth()->user()->name }}
                    </span>
                    <span class="badge bg-primary">
                        {{ auth()->user()->role?->name ?? 'User' }}
                    </span>
                </div>
            </header>

            <main class="p-4">
                @yield('content')
            </main>

        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
