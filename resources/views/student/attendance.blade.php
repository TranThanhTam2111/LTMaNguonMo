@extends('student.layout')
@section('title', 'Điểm danh')

@section('content')
    @foreach ($warnings as $warning)
        <p class="message" role="status">{{ $warning->subject->subject_name }} · Vắng không phép {{ $warning->absences }}/{{ $warning->sessions }} buổi đã điểm danh.</p>
    @endforeach
    @foreach ($exclusions as $subjectName)
        <p class="message error" role="alert">{{ $subjectName }} · Giảng viên đã xác nhận cấm thi.</p>
    @endforeach
    <section class="panel">
        @if ($total)
            <p><strong>{{ number_format($attended * 100 / $total, 1, ',', '.') }}%</strong>
                tham gia · {{ $attended }}/{{ $total }} buổi đã điểm danh
            </p>
            <div class="table-scroll">
                <table>
                    <thead><tr><th>Ngày</th><th>Môn học</th><th>Tiết bắt đầu</th><th>Trạng thái</th><th>Ghi chú</th></tr></thead>
                    <tbody>
                        @foreach ($records as $record)
                            <tr>
                                <td>{{ $record->session_date->format('d/m/Y') }}</td>
                                <td>{{ $record->subject->subject_name }}</td>
                                <td>{{ $record->start_period }}</td>
                                <td>{{ \App\Models\StudentAttendance::STATUS_LABELS[$record->status] }}</td>
                                <td>{{ $record->note ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $records->links('student.pagination') }}
        @else
            <p class="empty">Chưa có dữ liệu điểm danh cho tài khoản của bạn.</p>
        @endif
    </section>
@endsection
