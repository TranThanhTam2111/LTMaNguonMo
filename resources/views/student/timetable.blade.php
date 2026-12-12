@extends('student.layout')
@section('title', 'Thời khóa biểu')

@section('content')
    <section class="panel">
        <div class="section-top">
            <p>Lịch học hằng tuần của lớp <strong>{{ $student->schoolClass->class_code }}</strong></p>
            <form method="get" action="{{ route('student.timetable') }}" class="filters">
                <label>Ngày trong tuần
                    <select name="day">
                        <option value="">Cả tuần</option>
                        @foreach ($days as $number => $label)
                            <option value="{{ $number }}" @selected((string) $day === (string) $number)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <button class="button" type="submit">Xem lịch</button>
            </form>
        </div>
        @if ($schedules->isEmpty())
            <p class="empty">Không có lịch học trong khoảng đã chọn.</p>
        @else
            <div class="table-scroll">
                <table>
                    <thead><tr><th>Ngày</th><th>Môn học</th><th>Tiết</th><th>Giờ</th><th>Phòng</th><th>Giảng viên</th></tr></thead>
                    <tbody>
                        @foreach ($schedules as $schedule)
                            <tr>
                                <td>{{ $days[$schedule->day_of_week] }}</td>
                                <td>{{ $schedule->subject->subject_name }}
                                    @if ($schedule->type)<div class="muted">{{ $schedule->type }}</div>@endif
                                </td>
                                <td>{{ $schedule->start_period }}–{{ $schedule->end_period }}</td>
                                <td>{{ substr($schedule->start_time, 0, 5) }}–{{ substr($schedule->end_time, 0, 5) }}</td>
                                <td>{{ $schedule->room }}</td>
                                <td>{{ $schedule->teacher->user->name }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
