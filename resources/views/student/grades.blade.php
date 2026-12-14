@extends('student.layout')
@section('title', 'Kết quả học tập')

@section('content')
    <div class="metrics">
        <div class="panel metric">
            <span>Điểm trung bình tích lũy (thang 10)</span>
            <strong>{{ $summary['average'] === null ? '—' : number_format($summary['average'], 2, ',', '.') }}</strong>
        </div>
        <div class="panel metric"><span>Tín chỉ đã có điểm tổng kết</span><strong>{{ $summary['credits'] }}</strong></div>
        <div class="panel metric">
            <span>GPA tích lũy (thang 4)</span>
            <strong>{{ $summary['gpa'] === null ? '—' : number_format($summary['gpa'], 2, ',', '.') }}</strong>
        </div>
    </div>
    @forelse ($semesters as $label => $semester)
        <section class="panel">
            <h2>{{ $label }}</h2>
            <div class="table-scroll">
                <table>
                    <thead>
                        <tr><th scope="col">Môn học</th><th scope="col">Tín chỉ</th><th scope="col">Chuyên cần</th><th scope="col">Giữa kỳ</th><th scope="col">Cuối kỳ</th><th scope="col">Tổng kết</th><th scope="col">Kết quả</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($semester['records'] as $grade)
                            <tr @class(['grade-failed' => $grade->overall_score !== null && $grade->overall_score < 4])>
                                <td>{{ $grade->subject->subject_name }}</td>
                                <td>{{ $grade->subject->credits }}</td>
                                @foreach ([$grade->attendance_score, $grade->midterm_score, $grade->final_score, $grade->overall_score] as $score)
                                    <td>
                                        {{ $score === null ? '—' : number_format($score, 2, ',', '.') }}
                                    </td>
                                @endforeach
                                <td>
                                    @if ($grade->overall_score === null)
                                        —
                                    @elseif ($grade->overall_score < 4)
                                        <strong>Rớt</strong>
                                    @else
                                        Đạt
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="7">
                                <strong>Điểm trung bình học kỳ</strong>
                                {{ $semester['average'] === null ? '—' : number_format($semester['average'], 2, ',', '.') }}
                                · <strong>GPA học kỳ</strong>
                                {{ $semester['gpa'] === null ? '—' : number_format($semester['gpa'], 2, ',', '.') }}
                                · <strong>Tín chỉ đã có điểm tổng kết</strong> {{ $semester['credits'] }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </section>
    @empty
        <p class="panel empty">Chưa có kết quả học tập.</p>
    @endforelse
@endsection
