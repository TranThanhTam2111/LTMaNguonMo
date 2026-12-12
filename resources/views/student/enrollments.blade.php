@extends('student.layout')
@section('title', 'Môn học của tôi')

@section('content')
    <section class="panel">
        <div class="section-top">
            <p>{{ $enrollments->count() }} môn · {{ $credits }} tín chỉ đã đăng ký</p>
            <a class="button" href="{{ route('student.courses') }}">Đăng ký môn học</a>
        </div>
        @if ($enrollments->isEmpty())
            <p class="empty">Bạn chưa đăng ký môn học nào.</p>
        @else
            <div class="table-scroll">
                <table>
                    <thead><tr><th>Mã môn</th><th>Môn học</th><th>Tín chỉ</th><th>Ngày đăng ký</th><th>Thao tác</th></tr></thead>
                    <tbody>
                        @foreach ($enrollments as $enrollment)
                            <tr>
                                <td>{{ $enrollment->subject->subject_code }}</td>
                                <td>{{ $enrollment->subject->subject_name }}</td>
                                <td>{{ $enrollment->subject->credits }}</td>
                                <td>{{ $enrollment->created_at->format('d/m/Y') }}</td>
                                <td>
                                    <form method="post" action="{{ route('student.enrollments.destroy', $enrollment->subject_id) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button class="button danger" type="submit" aria-label="Hủy đăng ký {{ $enrollment->subject->subject_name }}">Hủy đăng ký</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
