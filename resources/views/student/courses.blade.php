@extends('student.layout')
@section('title', 'Đăng ký môn học')

@section('content')
    <section class="panel">
        <p class="muted">Bạn có thể đăng ký các môn đã được xếp lịch cho lớp của mình.</p>
        @if ($subjects->isEmpty())
            <p class="empty">Lớp chưa có môn học nào được xếp lịch.</p>
        @else
            <div class="table-scroll">
                <table>
                    <thead><tr><th>Mã môn</th><th>Môn học</th><th>Tín chỉ</th><th>Đăng ký</th></tr></thead>
                    <tbody>
                        @foreach ($subjects as $subject)
                            <tr>
                                <td>{{ $subject->subject_code }}</td>
                                <td><strong>{{ $subject->subject_name }}</strong>
                                    @if ($subject->description)
                                        <div class="muted">{{ $subject->description }}</div>
                                    @endif
                                </td>
                                <td>{{ $subject->credits }}</td>
                                <td>
                                    @if (in_array($subject->id, $enrolledIds, true))
                                        <a href="{{ route('student.enrollments') }}">Đã đăng ký</a>
                                    @else
                                        <form method="post" action="{{ route('student.enrollments.store', $subject) }}">
                                            @csrf
                                            <button class="button" type="submit" aria-label="Xác nhận đăng ký {{ $subject->subject_name }}">Xác nhận đăng ký</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
