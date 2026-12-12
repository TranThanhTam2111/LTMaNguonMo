<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý điểm</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<nav class="navbar navbar-dark bg-primary">
    <div class="container">
        <span class="navbar-brand">Hệ thống quản lý sinh viên</span>
        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button class="btn btn-outline-light">Đăng xuất</button>
        </form>
    </div>
</nav>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="text-primary">Quản lý điểm</h3>
            <p class="text-muted mb-0">
                Xin chào, {{ auth()->user()->name }}
            </p>
        </div>
        <a href="{{ url('/teacher') }}" class="btn btn-secondary">
            Về trang chủ
        </a>
    </div>

    <div class="card shadow-sm">
        <div class="card-header bg-white">
            <strong>Danh sách lớp và môn học được phân công</strong>
        </div>

        <div class="card-body">
            @if($schedules->isEmpty())
                <div class="alert alert-info mb-0">
                    Hiện chưa có lớp và môn học được phân công.
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle">
                        <thead class="table-primary">
                            <tr>
                                <th>STT</th>
                                <th>Lớp</th>
                                <th>Môn học</th>
                                <th>Phòng học</th>
                                <th>Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($schedules->unique(fn($item) => $item->class_id . '-' . $item->subject_id) as $schedule)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>{{ $schedule->schoolClass?->class_name ?? 'Chưa có' }}</td>
                                    <td>{{ $schedule->subject?->subject_name ?? 'Chưa có' }}</td>
                                    <td>{{ $schedule->room }}</td>
                                    <td>
                                        <a href="{{ route('teacher.grades.show', [$schedule->class_id, $schedule->subject_id]) }}"
                                           class="btn btn-sm btn-primary">
                                            Xem điểm
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>

</body>
</html>
