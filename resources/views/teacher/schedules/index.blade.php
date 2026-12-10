<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lịch giảng dạy</title>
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
            <h3 class="text-primary">Lịch giảng dạy</h3>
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
            <strong>Danh sách lịch giảng dạy của tôi</strong>
        </div>

        <div class="card-body">
            @if($schedules->isEmpty())
                <div class="alert alert-info mb-0">
                    Hiện chưa có lịch giảng dạy được phân công.
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle">
                        <thead class="table-primary">
                            <tr>
                                <th>Thứ</th>
                                <th>Tiết học</th>
                                <th>Giờ học</th>
                                <th>Lớp</th>
                                <th>Môn học</th>
                                <th>Loại giờ</th>
                                <th>Phòng</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($schedules as $schedule)
                                <tr>
                                    <td>Thứ {{ $schedule->day_of_week }}</td>
                                    <td>
                                        Tiết {{ $schedule->start_period }}
                                        - {{ $schedule->end_period }}
                                    </td>
                                    <td>
                                        {{ substr($schedule->start_time, 0, 5) }}
                                        -
                                        {{ substr($schedule->end_time, 0, 5) }}
                                    </td>
                                    <td>
                                        {{ $schedule->schoolClass?->class_name ?? 'Chưa có' }}
                                    </td>
                                    <td>
                                        {{ $schedule->subject?->subject_name ?? 'Chưa có' }}
                                    </td>
                                    <td>
                                        {{ $schedule->type === 'theory' ? 'Lý thuyết' : ($schedule->type === 'practice' ? 'Thực hành' : 'Chưa xác định') }}
                                    </td>
                                    <td>{{ $schedule->room }}</td>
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
