@extends('student.layout')
@section('title', 'Đăng ký môn học')

@section('content')
    <section class="panel">
        <p class="muted">Bạn được giữ chỗ theo thứ tự đăng ký. Lịch học chính thức sẽ hiển thị sau khi lớp được duyệt mở.</p>
        @if ($subjects->isEmpty())
            <p class="empty">Lớp chưa có môn học nào được xếp lịch.</p>
        @else
            <div class="table-scroll">
                <table>
                    <thead><tr><th>Mã môn</th><th>Môn học</th><th>Tín chỉ</th><th>Chỗ đã giữ</th><th>Đăng ký</th></tr></thead>
                    <tbody>
                        @foreach ($subjects as $subject)
                            @php($offering = $offerings->get($subject->id))
                            <tr>
                                <td>{{ $subject->subject_code }}</td>
                                <td><strong>{{ $subject->subject_name }}</strong>
                                    @if ($subject->description)
                                        <div class="muted">{{ $subject->description }}</div>
                                    @endif
                                </td>
                                <td>{{ $subject->credits }}</td>
                                <td>{{ $offering?->capacity === null ? 'Chưa đặt giới hạn' : $offering->occupied_count.'/'.$offering->capacity }}</td>
                                <td>
                                    @if ($offering?->status === \App\Models\CourseOffering::CANCELLED)
                                        <span class="muted">Lớp đã hủy</span>
                                    @elseif ($enrolledStatuses->has($subject->id))
                                        <a href="{{ route('student.enrollments') }}">{{ \App\Models\StudentEnrollment::STATUS_LABELS[$enrolledStatuses[$subject->id]] }}</a>
                                    @elseif ($offering?->capacity !== null && $offering->occupied_count >= $offering->capacity)
                                        <span class="muted">Lớp đã đầy</span>
                                    @else
                                        <form method="post" action="{{ route('student.enrollments.store', $subject) }}">
                                            @csrf
                                            <button class="button" type="submit" aria-label="Đăng ký {{ $subject->subject_name }}">Đăng ký</button>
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
