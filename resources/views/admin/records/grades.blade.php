@extends('admin.layouts.app')
@section('title', 'Theo dõi điểm số')

@section('content')
    @include('shared.flash')
    @unless (isset($selectedStudent))
        @include('admin.records.filters')
    @endunless
    @if ($selectedClass || ($allClasses ?? false))
        <h2 class="h5">{{ $selectedClass ? $selectedClass->class_code.' · '.$selectedClass->class_name : 'Sinh viên tất cả lớp' }}</h2>
        @if (isset($selectedStudent))
            <a href="{{ route('admin.grades.index', array_filter(['class_id' => $selectedClass->id, 'keyword' => $filters['keyword'] ?? null])) }}" class="btn btn-outline-secondary btn-sm mb-3">Về danh sách lớp</a>
            <h2 class="h4">{{ $selectedStudent->user->name }}</h2>
            <p>{{ $selectedStudent->student_code }}</p>
            <form class="d-flex gap-2 align-items-end mb-3" action="{{ route('admin.grades.index') }}">
                <input type="hidden" name="class_id" value="{{ $selectedClass->id }}">
                <input type="hidden" name="student_id" value="{{ $selectedStudent->id }}">
                <input type="hidden" name="keyword" value="{{ $filters['keyword'] ?? '' }}">
                <label>Học kỳ
                    @include('shared.semester-select', ['selected' => $filters['semester'] ?? null, 'existing' => $semesters])
                </label>
                <button class="btn btn-outline-primary">Xem kết quả</button>
            </form>
            <p class="text-secondary">{{ $credits }} tín chỉ đã có điểm tổng kết · Trung bình theo tín chỉ: {{ $average === null ? '—' : number_format($average, 2, ',', '.') }}</p>
            <div class="card">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr><th>Môn học</th><th>Học kỳ</th>
                                @foreach (\App\Models\StudentGrade::SCORE_LABELS as $label)
                                    <th>{{ $label }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($records as $grade)
                                <tr @class(['grade-failed' => $grade->overall_score !== null && $grade->overall_score < 4])>
                                    <td>{{ $grade->subject->subject_name }}</td><td>{{ $grade->semester }}</td>
                                    @foreach (array_keys(\App\Models\StudentGrade::SCORE_LABELS) as $field)
                                        <td>{{ $grade->{$field} === null ? '—' : number_format($grade->{$field}, 1, ',', '.') }}</td>
                                    @endforeach
                                </tr>
                            @endforeach
                            @foreach ($pendingSubjects as $enrollment)
                                <tr>
                                    <td>{{ $enrollment->subject->subject_name }}</td>
                                    <td>{{ $enrollment->courseOffering->registration_semester ?? '—' }}</td>
                                    <td colspan="4">Chưa có điểm</td>
                                </tr>
                            @endforeach
                            @if ($records->isEmpty() && $pendingSubjects->isEmpty())
                                <tr><td colspan="6" class="text-center text-secondary py-3">Chưa có kết quả học tập.</td></tr>
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>
        @else
            <div class="list-group">
                @forelse ($students as $student)
                    <a class="list-group-item list-group-item-action" href="{{ route('admin.grades.index', array_filter(['class_id' => $student->class_id, 'student_id' => $student->id, 'keyword' => $filters['keyword'] ?? null])) }}">
                        {{ $student->student_code }} · {{ $student->user->name }}
                        @if ($allClasses ?? false)
                            <small class="text-secondary">· {{ $student->schoolClass->class_code }}</small>
                        @endif
                    </a>
                @empty
                    <p class="text-secondary">Không tìm thấy sinh viên trong lớp.</p>
                @endforelse
            </div>
            <div class="mt-3">{{ $students->links('pagination::bootstrap-5') }}</div>
        @endif
    @else
        <p class="text-secondary">Chọn lớp để xem điểm.</p>
    @endif
@endsection
