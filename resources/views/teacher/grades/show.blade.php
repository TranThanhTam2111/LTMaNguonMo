<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Danh sách điểm</title>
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
            <h3 class="text-primary">Quản lý điểm sinh viên</h3>
            <p class="text-muted mb-0">
                Lớp: {{ $schedule->schoolClass?->class_name }}
                | Môn học: {{ $schedule->subject?->subject_name }}
            </p>
        </div>

        <a href="{{ route('teacher.grades.index') }}" class="btn btn-secondary">
            Quay lại
        </a>
    </div>

    @if(session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card shadow-sm">
        <div class="card-header bg-white">
            <strong>Danh sách sinh viên và điểm</strong>
        </div>

        <div class="card-body">
            @if($students->isEmpty())
                <div class="alert alert-info mb-0">
                    Lớp hiện chưa có sinh viên.
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle">
                        <thead class="table-primary text-center">
                            <tr>
                                <th>STT</th>
                                <th>Mã sinh viên</th>
                                <th>Họ và tên</th>
                                <th>Chuyên cần</th>
                                <th>Giữa kỳ</th>
                                <th>Cuối kỳ</th>
                                <th>Tổng kết</th>
                                <th>Thao tác</th>
                            </tr>
                        </thead>

                        <tbody>
                            @foreach($students as $student)
                                @php
                                    $grade = $student->grades->first();
                                    $formId = 'grade-form-' . $student->id;
                                @endphp

                                <tr>
                                    <td class="text-center">{{ $loop->iteration }}</td>

                                    <td>{{ $student->student_code }}</td>

                                    <td>{{ $student->user?->name ?? 'Chưa có tên' }}</td>

                                    <td>
                                        <input type="number"
                                            form="{{ $formId }}"
                                            name="attendance_score"
                                            class="form-control"
                                            min="0" max="10" step="0.01"
                                            value="{{ $grade?->attendance_score }}"
                                            placeholder="0 - 10">
                                    </td>

                                    <td>
                                        <input type="number"
                                            form="{{ $formId }}"
                                            name="midterm_score"
                                            class="form-control"
                                            min="0" max="10" step="0.01"
                                            value="{{ $grade?->midterm_score }}"
                                            placeholder="0 - 10">
                                    </td>

                                    <td>
                                        <input type="number"
                                            form="{{ $formId }}"
                                            name="final_score"
                                            class="form-control"
                                            min="0" max="10" step="0.01"
                                            value="{{ $grade?->final_score }}"
                                            placeholder="0 - 10">
                                    </td>

                                    <td class="text-center">
                                        {{ $grade?->total_score ?? 'Chưa có' }}
                                    </td>

                                    <td class="text-center">
                                        <form id="{{ $formId }}"
                                            action="{{ route('teacher.grades.save', [
                                                $schedule->class_id,
                                                $schedule->subject_id,
                                                $student->id
                                            ]) }}"
                                            method="POST">

                                            @csrf

                                            <button type="submit" class="btn btn-sm btn-primary">
                                                {{ $grade ? 'Sửa điểm' : 'Nhập điểm' }}
                                            </button>
                                        </form>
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
