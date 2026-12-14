@extends('admin.layouts.app')

@section('title', 'Lịch đăng ký của sinh viên')
@section('page-title', 'LỊCH ĐĂNG KÝ CỦA SINH VIÊN')

@section('content')
    <a href="{{ route('admin.students.index', request()->only(['keyword', 'page'])) }}" class="btn btn-outline-secondary btn-sm mb-3">
        <i class="bi bi-arrow-left" aria-hidden="true"></i> Danh sách sinh viên
    </a>

    <div class="card mb-4">
        <div class="card-body">
            <h1 class="h4 mb-2">{{ $student->user->name ?? $student->student_code }}</h1>
            <p class="text-secondary mb-0">
                {{ $student->student_code }} · {{ $student->schoolClass->class_code }} · {{ $student->schoolClass->class_name }}
                · Niên khóa {{ $student->cohort ?: 'Chưa có thông tin' }}
            </p>
        </div>
    </div>

    <h2 class="h5 mb-3">Môn học đã đăng ký ({{ $enrollments->count() }})</h2>

    @forelse ($enrollments as $enrollment)
        <section class="card mb-3">
            @php($classStatus = $enrollment->courseOffering?->status ?? \App\Models\CourseOffering::COLLECTING)
            <div class="card-header">
                <h3 class="h6 mb-1">{{ $enrollment->subject->subject_code }} · {{ $enrollment->subject->subject_name }}</h3>
                <p class="small text-secondary mb-0">
                    {{ $enrollment->subject->credits }} tín chỉ · Đăng ký ngày {{ $enrollment->created_at->format('d/m/Y') }} · {{ \App\Models\StudentEnrollment::STATUS_LABELS[$enrollment->status] }}
                </p>
            </div>
            <div class="card-body">
                @if ($classStatus === \App\Models\CourseOffering::CANCELLED)
                    <p class="text-danger mb-0">Lớp học phần đã hủy.</p>
                @elseif ($schedulesBySubject->has($enrollment->subject_id))
                    @if ($classStatus === \App\Models\CourseOffering::COLLECTING)
                        <p class="text-secondary">Lịch dự kiến · Lớp đang chờ xét mở.</p>
                    @endif
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <caption class="visually-hidden">Lịch học hằng tuần của {{ $enrollment->subject->subject_name }}</caption>
                            <thead>
                                <tr>
                                    <th scope="col">Thứ</th>
                                    <th scope="col">Tiết</th>
                                    <th scope="col">Giờ</th>
                                    <th scope="col">Phòng</th>
                                    <th scope="col">Giảng viên</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($schedulesBySubject[$enrollment->subject_id] as $schedule)
                                    <tr>
                                        <td>{{ (int) $schedule->day_of_week === 8 ? 'Chủ nhật' : 'Thứ '.$schedule->day_of_week }}</td>
                                        <td>{{ $schedule->start_period }}–{{ $schedule->end_period }}</td>
                                        <td>{{ substr($schedule->start_time, 0, 5) }}–{{ substr($schedule->end_time, 0, 5) }}</td>
                                        <td>{{ $schedule->room }}</td>
                                        <td>{{ $schedule->teacher->user->name }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="text-secondary mb-0">Môn này hiện chưa có lịch học cho lớp của sinh viên.</p>
                @endif
            </div>
        </section>
    @empty
        <div class="alert alert-light border" role="status">Sinh viên này chưa đăng ký môn học nào.</div>
    @endforelse
@endsection
