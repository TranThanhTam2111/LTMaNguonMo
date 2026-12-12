@extends('student.layout')
@section('title', 'Kết quả học tập')

@section('content')
    <div class="metrics">
        <div class="panel metric">
            <span>Điểm trung bình tích lũy (thang 10)</span>
            <strong>{{ $average === null ? '—' : number_format($average, 2, ',', '.') }}</strong>
        </div>
        <div class="panel metric"><span>Tín chỉ đã có điểm tổng kết</span><strong>{{ $credits }}</strong></div>
    </div>
    <section class="panel">
        @if ($semesters->isNotEmpty())
            <form method="get" action="{{ route('student.grades') }}" class="filters">
                <label>Học kỳ
                    <select name="semester">
                        <option value="">Tất cả học kỳ</option>
                        @foreach ($semesters as $option)
                            <option value="{{ $option }}" @selected($semester === $option)>{{ $option }}</option>
                        @endforeach
                    </select>
                </label>
                <button class="button" type="submit">Xem kết quả</button>
            </form>
        @endif
        @if ($grades->isEmpty())
            <p class="empty">Chưa có kết quả học tập trong học kỳ đã chọn.</p>
        @else
            <div class="table-scroll">
                <table>
                    <thead><tr><th>Học kỳ</th><th>Môn học</th><th>Tín chỉ</th><th>Chuyên cần</th><th>Giữa kỳ</th><th>Cuối kỳ</th><th>Tổng kết</th></tr></thead>
                    <tbody>
                        @foreach ($grades as $grade)
                            <tr>
                                <td>{{ $grade->semester }}</td>
                                <td>{{ $grade->subject->subject_name }}</td>
                                <td>{{ $grade->subject->credits }}</td>
                                @foreach ([$grade->attendance_score, $grade->midterm_score, $grade->final_score, $grade->overall_score] as $score)
                                    <td>{{ $score === null ? '—' : number_format($score, 2, ',', '.') }}</td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
