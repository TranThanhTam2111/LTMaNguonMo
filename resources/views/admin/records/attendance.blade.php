@extends('admin.layouts.app')
@section('title', 'Theo dõi điểm danh')

@section('content')
    <form class="row g-2 align-items-end mb-3" action="{{ route('admin.attendance.index') }}">
        <label class="col-sm">Lớp
            <select class="form-select" name="class_id" required>
                <option value="">Chọn lớp</option>
                @foreach ($classes as $class)
                    <option value="{{ $class->id }}" @selected($selectedClass?->id === $class->id)>{{ $class->class_code }} · {{ $class->class_name }}</option>
                @endforeach
            </select>
        </label>
        <label class="col-sm">Ngày
            <input type="date" class="form-control" name="date" value="{{ $filters['date'] ?? '' }}">
        </label>
        <div class="col-sm-auto d-flex gap-2"><button class="btn btn-primary">Xem sinh viên vắng</button><a class="btn btn-outline-secondary text-nowrap" href="{{ route('admin.attendance.index', array_filter(['class_id' => $selectedClass?->id])) }}" title="Xóa bộ lọc">Đặt lại</a></div>
    </form>
    @if ($selectedClass)
        <section class="card">
            <div class="card-header bg-white">
                <h2 class="h6 mb-0">Sinh viên vắng · {{ $selectedClass->class_code }}</h2>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr><th scope="col">Ngày</th><th scope="col">Tiết</th><th scope="col">Sinh viên vắng</th><th scope="col">Môn học</th><th scope="col">Trạng thái</th><th scope="col">Lý do</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($records as $record)
                            <tr>
                                <td>{{ $record->session_date->format('d/m/Y') }}</td>
                                <td>{{ $record->start_period }}</td>
                                <td>{{ $record->student->student_code }} · {{ $record->student->user->name }}</td>
                                <td>{{ $record->subject->subject_name }}</td>
                                <td>{{ \App\Models\StudentAttendance::STATUS_LABELS[$record->status] }}</td>
                                <td>{{ filled($record->note) ? $record->note : 'Chưa ghi lý do' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-secondary py-3">Chưa có bản ghi vắng trong khoảng đã chọn.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
        <div class="mt-3">{{ $records->links('pagination::bootstrap-5') }}</div>
    @else
        <p class="text-secondary">Chọn lớp để xem các trường hợp vắng đã được giảng viên ghi nhận.</p>
    @endif
@endsection
