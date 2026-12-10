<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lớp học và môn học phụ trách</title>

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

<div class="container py-4">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="text-primary">Lớp học và môn học phụ trách</h3>
            <p class="text-muted mb-0">
                Giảng viên: {{ auth()->user()->name }}
            </p>
        </div>

        <a href="{{ url('/teacher') }}" class="btn btn-secondary">
            Về trang chủ
        </a>
    </div>

    {{-- Danh sách lớp học --}}
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white py-3">
            <h5 class="mb-0">Danh sách lớp học phụ trách</h5>
        </div>

        <div class="card-body">
            @if($classes->isEmpty())
                <div class="alert alert-info mb-0">
                    Hiện chưa có lớp học được phân công.
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle">
                        <thead class="table-primary">
                            <tr>
                                <th>STT</th>
                                <th>Mã lớp</th>
                                <th>Tên lớp</th>
                                <th>Năm học</th>
                            </tr>
                        </thead>

                        <tbody>
                            @foreach($classes as $index => $class)
                                <tr>
                                    <td>{{ $index + 1 }}</td>
                                    <td>{{ $class->class_code }}</td>
                                    <td>{{ $class->class_name }}</td>
                                    <td>{{ $class->school_year ?? 'Chưa cập nhật' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    {{-- Danh sách môn học --}}
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white py-3">
            <h5 class="mb-0">Danh sách môn học được phân công</h5>
        </div>

        <div class="card-body">
            @if($subjects->isEmpty())
                <div class="alert alert-info mb-0">
                    Hiện chưa có môn học được phân công.
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle">
                        <thead class="table-primary">
                            <tr>
                                <th>STT</th>
                                <th>Mã môn học</th>
                                <th>Tên môn học</th>
                                <th>Số tín chỉ</th>
                                <th>Mô tả</th>
                            </tr>
                        </thead>

                        <tbody>
                            @foreach($subjects as $index => $subject)
                                <tr>
                                    <td>{{ $index + 1 }}</td>
                                    <td>{{ $subject->subject_code }}</td>
                                    <td>{{ $subject->subject_name }}</td>
                                    <td>{{ $subject->credits }}</td>
                                    <td>{{ $subject->description ?? 'Chưa có mô tả' }}</td>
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
