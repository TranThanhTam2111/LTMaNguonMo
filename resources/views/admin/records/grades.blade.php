@extends('admin.layouts.app')
@section('title', 'Quản lý điểm số')
@section('page-title', 'QUẢN LÝ ĐIỂM SỐ')

@section('content')
    @include('shared.flash')
    <form class="d-flex flex-wrap gap-2 align-items-end mb-3" action="{{ route('admin.grades.schedule') }}">
        <label>Lớp và môn cần nhập điểm
            <select name="schedule_id" class="form-select" required>
                <option value="">Chọn lớp và môn</option>
                @foreach ($schedules as $schedule)
                    <option value="{{ $schedule->id }}">{{ $schedule->schoolClass->class_code }} · {{ $schedule->subject->subject_name }}</option>
                @endforeach
            </select>
        </label>
        <button class="btn btn-success">Nhập điểm</button>
    </form>
    @include('admin.records.filters', ['report' => 'grades'])
    <p class="text-secondary">{{ $records->total() }} bản ghi · Điểm tổng kết trung bình theo bộ lọc: {{ $average === null ? '—' : number_format($average, 2, ',', '.') }}</p>
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr><th>Sinh viên</th><th>Môn học</th><th>Học kỳ</th>
                        @foreach (\App\Models\StudentGrade::SCORE_LABELS as $label)
                            <th>{{ $label }}</th>
                        @endforeach
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($records as $grade)
                        <tr>
                            <td><a href="{{ route('admin.students.show', $grade->student) }}">{{ $grade->student->student_code }} · {{ $grade->student->user->name }}</a></td>
                            <td>{{ $grade->subject->subject_name }}</td><td>{{ $grade->semester }}</td>
                            @foreach (array_keys(\App\Models\StudentGrade::SCORE_LABELS) as $field)
                                <td>{{ $grade->{$field} === null ? '—' : number_format($grade->{$field}, 2, ',', '.') }}</td>
                            @endforeach
                            <td><a class="btn btn-outline-primary btn-sm" href="{{ route('admin.grades.edit', $grade) }}">Sửa điểm</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-secondary py-3">Chưa có điểm phù hợp.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-3">{{ $records->links('pagination::bootstrap-5') }}</div>
@endsection
