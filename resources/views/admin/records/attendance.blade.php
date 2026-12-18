@extends('admin.layouts.app')
@section('title', 'Theo dõi điểm danh')

@section('content')
    <form class="row g-2 align-items-end mb-3" action="{{ route('admin.attendance.index') }}">
        <label class="col-sm">Lớp hành chính
            <select class="form-select" name="class_id" required>
                <option value="">Chọn lớp hành chính</option>
                @foreach ($classes as $class)
                    <option value="{{ $class->id }}" @selected($selectedClass?->id === $class->id)>{{ $class->class_code }} · {{ $class->class_name }}</option>
                @endforeach
            </select>
        </label>
        <label class="col-sm">Ngày điểm danh (tùy chọn)
            <input type="date" class="form-control" name="date" value="{{ $filters['date'] ?? '' }}">
        </label>
        <div class="col-sm-auto d-flex gap-2"><button class="btn btn-primary">Xem sinh viên vắng</button><a class="btn btn-outline-secondary text-nowrap" href="{{ route('admin.attendance.index') }}">Đặt lại</a></div>
    </form>
    @if ($selectedClass)
        <section class="card">
            <div class="card-header bg-white">
                <h2 class="h6 mb-0">
                    Lượt vắng · {{ $selectedClass->class_code }} · {{ isset($filters['date']) ? \Carbon\CarbonImmutable::parse($filters['date'])->format('d/m/Y') : 'Tất cả ngày' }}
                </h2>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr><th scope="col">Ngày</th><th scope="col">Sinh viên vắng</th><th scope="col">Môn học</th><th scope="col">Trạng thái</th><th scope="col">Lý do / Ghi chú</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($records as $record)
                            <tr>
                                <td>{{ $record->session_date->format('d/m/Y') }}</td>
                                <td>{{ $record->student->student_code }} · {{ $record->student->user->name }}</td>
                                <td>
                                    {{ $record->subject->subject_name }}
                                    @if ($record->schedule_session_id === null && $record->course_offering_id === null)
                                        <small class="d-block text-secondary">Chưa gắn với buổi học</small>
                                    @endif
                                </td>
                                <td>{{ $record->status === 'absent' ? 'Vắng không phép' : \App\Models\StudentAttendance::STATUS_LABELS[$record->status] }}</td>
                                <td>{{ filled($record->note) ? $record->note : 'Chưa ghi lý do' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-secondary py-3">Chưa ghi nhận lượt vắng theo bộ lọc này.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
        <div class="mt-3">{{ $records->links('pagination::bootstrap-5') }}</div>
    @else
        <p class="text-secondary">Chọn lớp hành chính để xem các lượt vắng của sinh viên. Để trống ngày để xem tất cả ngày.</p>
    @endif
@endsection
