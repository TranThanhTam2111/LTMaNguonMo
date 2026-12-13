@extends('teacher.layout')
@section('title', 'Điểm danh')

@section('content')
    <a class="btn btn-outline-secondary btn-sm mb-3" href="{{ route('teacher.schedules.index', ['date' => $date]) }}">Quay lại lịch dạy</a>
    <p class="text-secondary">{{ $schedule->subject->subject_name }} · {{ $schedule->schoolClass->class_code }} · Tiết {{ $schedule->start_period }}–{{ $schedule->end_period }}</p>
    @include('shared.flash')
    <form class="d-flex flex-wrap gap-2 align-items-end mb-3" action="{{ route('teacher.attendance.show', $schedule) }}">
        <label>Ngày điểm danh
            <input class="form-control" type="date" name="date" value="{{ $date }}" max="{{ now('Asia/Ho_Chi_Minh')->toDateString() }}" required>
        </label>
        <button class="btn btn-outline-primary">Xem buổi học</button>
    </form>
    @if (! $validDate)
        <p class="alert alert-warning">Chọn một ngày đã đến và đúng thứ của buổi học.</p>
    @elseif ($students->isEmpty())
        <p class="alert alert-light border">Lớp này chưa có sinh viên đăng ký môn học.</p>
    @else
        <form class="card card-body" method="post" action="{{ route('teacher.attendance.store', $schedule) }}">
            @csrf
            <input type="hidden" name="date" value="{{ $date }}">
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead><tr><th>Mã SV</th><th>Sinh viên</th><th>Trạng thái</th><th>Ghi chú</th></tr></thead>
                    <tbody>
                        @foreach ($students as $student)
                            @php($record = $records->get($student->id))
                            <tr>
                                <td>{{ $student->student_code }}</td><td>{{ $student->user->name }}</td>
                                <td>
                                    <select class="form-select" name="records[{{ $student->id }}][status]" aria-label="Trạng thái {{ $student->student_code }}">
                                        <option value="">Chưa điểm danh</option>
                                        @foreach (\App\Models\StudentAttendance::STATUS_LABELS as $value => $label)
                                            <option value="{{ $value }}" @selected(old('records.'.$student->id.'.status', $record?->status) === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td><input class="form-control" name="records[{{ $student->id }}][note]" value="{{ old('records.'.$student->id.'.note', $record?->note) }}" maxlength="255" aria-label="Ghi chú {{ $student->student_code }}"></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div><button class="btn btn-primary">Lưu điểm danh</button></div>
        </form>
    @endif
@endsection
