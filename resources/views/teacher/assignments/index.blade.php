@extends('teacher.layout')
@section('title', 'Lớp học và môn học phụ trách')

@section('content')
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
                                <th scope="col">Nhập điểm</th>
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
                                    <td>
                                        @if ($gradableSubjects->contains($subject->id))
                                            <a href="{{ route('teacher.grades.index', $subject) }}">Chọn lớp</a>
                                        @else
                                            <span class="text-secondary">Chưa có lớp mở</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
@endsection
