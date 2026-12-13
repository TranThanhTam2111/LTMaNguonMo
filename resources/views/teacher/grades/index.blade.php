@extends('teacher.layout')
@section('title', 'Nhập điểm')

@section('content')
    @if ($subject)
        <a class="btn btn-outline-secondary btn-sm mb-3" href="{{ route('teacher.grades.index') }}">Chọn môn khác</a>
        <section class="card card-body">
            <h2 class="h5">{{ $subject->subject_code }} · {{ $subject->subject_name }}</h2>
            <p class="text-secondary">Chọn lớp đang dạy để mở bảng điểm.</p>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead><tr><th scope="col">Mã lớp</th><th scope="col">Tên lớp</th><th scope="col">Bảng điểm</th></tr></thead>
                    <tbody>
                        @foreach ($classes as $schedule)
                            <tr>
                                <td>{{ $schedule->schoolClass->class_code }}</td>
                                <td>{{ $schedule->schoolClass->class_name }}</td>
                                <td>
                                    <a class="btn btn-outline-primary btn-sm" href="{{ route('teacher.records.grades', $schedule) }}"
                                        aria-label="Nhập điểm lớp {{ $schedule->schoolClass->class_code }}">Nhập điểm</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @else
        <section class="card card-body">
            <h2 class="h5">Chọn môn đang dạy</h2>
            @if ($subjects->isEmpty())
                <p class="text-secondary mb-0">Bạn chưa có lớp học phần đã mở để nhập điểm.</p>
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead><tr><th scope="col">Mã môn</th><th scope="col">Môn học</th><th scope="col">Số lớp</th><th scope="col">Nhập điểm</th></tr></thead>
                        <tbody>
                            @foreach ($subjects as $subjectClasses)
                                @php($assignedSubject = $subjectClasses->first()->subject)
                                <tr>
                                    <td>{{ $assignedSubject->subject_code }}</td>
                                    <td><a href="{{ route('teacher.grades.index', $assignedSubject) }}">{{ $assignedSubject->subject_name }}</a></td>
                                    <td>{{ $subjectClasses->count() }}</td>
                                    <td><a class="btn btn-outline-primary btn-sm" href="{{ route('teacher.grades.index', $assignedSubject) }}">Chọn lớp</a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    @endif
@endsection
