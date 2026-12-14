@extends('student.layout')
@section('title', 'Môn học của tôi')

@section('content')
    <section class="panel">
        <div class="section-top">
            <p>{{ $enrollments->count() }} môn đăng ký · {{ $credits }} tín chỉ ở lớp đã mở</p>
            <a class="button" href="{{ route('student.courses') }}">Đăng ký môn học</a>
        </div>
        @if ($enrollments->isEmpty())
            <p class="empty">Bạn chưa đăng ký môn học nào.</p>
        @else
            <div class="table-scroll">
                <table>
                    <thead><tr><th>Mã môn</th><th>Môn học</th><th>Tín chỉ</th><th>Ngày đăng ký</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
                    <tbody>
                        @foreach ($enrollments as $enrollment)
                            @php($classStatus = $enrollment->courseOffering?->status ?? \App\Models\CourseOffering::COLLECTING)
                            <tr>
                                <td>{{ $enrollment->subject->subject_code }}</td>
                                <td>
                                    {{ $enrollment->subject->subject_name }}
                                    @if ($enrollment->courseOffering)
                                        <div class="muted">{{ $enrollment->courseOffering->schoolClass->class_code }}</div>
                                    @endif
                                </td>
                                <td>{{ $enrollment->subject->credits }}</td>
                                <td>{{ $enrollment->created_at->format('d/m/Y') }}</td>
                                <td>
                                    @if ($classStatus === \App\Models\CourseOffering::COLLECTING)
                                        Đã giữ chỗ · Chờ xét mở
                                    @else
                                        {{ \App\Models\CourseOffering::STATUS_LABELS[$classStatus] }}
                                    @endif
                                    @if ($enrollment->queue_position !== null)
                                        <div class="muted">Lượt #{{ $enrollment->queue_position }}</div>
                                    @endif
                                </td>
                                <td>
                                    @if ($classStatus === \App\Models\CourseOffering::COLLECTING)
                                        <form method="post" action="{{ route('student.enrollments.destroy', $enrollment->subject_id) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button class="button danger" type="submit" aria-label="Hủy đăng ký {{ $enrollment->subject->subject_name }}">Hủy đăng ký</button>
                                        </form>
                                    @elseif ($classStatus === \App\Models\CourseOffering::OPENED)
                                        <span class="muted">Đã khóa hủy đăng ký</span>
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
