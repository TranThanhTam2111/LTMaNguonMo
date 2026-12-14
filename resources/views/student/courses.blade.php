@extends('student.layout')
@section('title', 'Đăng ký môn học')

@section('content')
    <section class="panel">
        <p class="muted">Bạn được giữ chỗ theo thứ tự đăng ký. Lịch học chính thức sẽ hiển thị sau khi lớp được duyệt mở.</p>
        @if ($classes->isEmpty())
            <p class="empty">Ngành của bạn chưa có lớp học phần được xếp lịch.</p>
        @else
            <div class="table-scroll">
                <table>
                    <thead><tr><th>Mã môn</th><th>Môn học</th><th>Lớp học phần</th><th>Tín chỉ</th><th>Chỗ đã giữ</th><th>Đăng ký</th></tr></thead>
                    <tbody>
                        @foreach ($classes as $class)
                            @php
                                $subject = $class->subject;
                                $offering = $offerings->get($class->class_id.':'.$subject->id);
                                $registration = $enrolled->get($subject->id);
                            @endphp
                            <tr>
                                <td>{{ $subject->subject_code }}</td>
                                <td><strong>{{ $subject->subject_name }}</strong>
                                    @if ($subject->description)
                                        <div class="muted">{{ $subject->description }}</div>
                                    @endif
                                </td>
                                <td>{{ $class->schoolClass->class_code }}</td>
                                <td>{{ $subject->credits }}</td>
                                <td>{{ $offering?->capacity === null ? 'Chưa đặt giới hạn' : $offering->occupied_count.'/'.$offering->capacity }}</td>
                                <td>
                                    @if ($offering?->status === \App\Models\CourseOffering::CANCELLED)
                                        <span class="muted">Lớp đã hủy</span>
                                    @elseif ($registration && $registration->courseOffering?->status !== \App\Models\CourseOffering::CANCELLED)
                                        <a href="{{ route('student.enrollments') }}">{{ ($registration->courseOffering?->class_id ?? auth()->user()->student->class_id) === $class->class_id ? 'Đã đăng ký' : 'Đã đăng ký lớp khác' }}</a>
                                    @elseif ($offering?->capacity !== null && $offering->occupied_count >= $offering->capacity)
                                        <span class="muted">Lớp đã đầy</span>
                                    @else
                                        <form method="post" action="{{ route('student.enrollments.store', $subject) }}">
                                            @csrf
                                            <input type="hidden" name="class_id" value="{{ $class->class_id }}">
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
