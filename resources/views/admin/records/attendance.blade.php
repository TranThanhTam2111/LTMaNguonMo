@extends('admin.layouts.app')
@section('title', 'Theo dõi điểm danh')
@section('page-title', 'THEO DÕI ĐIỂM DANH')

@section('content')
    @include('shared.flash')
    @include('admin.records.filters', ['report' => 'attendance'])
    <div class="row g-2 mb-3">
        @foreach (\App\Models\StudentAttendance::STATUS_LABELS as $value => $label)
            <div class="col-6 col-md-3">
                <div class="card card-body">
                    <span class="text-secondary">{{ $label }}</span>
                    <strong class="fs-4">{{ $summary->get($value, 0) }}</strong>
                </div>
            </div>
        @endforeach
    </div>
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light"><tr><th>Ngày</th><th>Tiết</th><th>Sinh viên</th><th>Lớp</th><th>Môn</th><th>Trạng thái</th><th>Ghi chú</th></tr></thead>
                <tbody>
                    @forelse ($records as $record)
                        <tr>
                            <td>{{ $record->session_date->format('d/m/Y') }}</td><td>{{ $record->start_period }}</td>
                            <td><a href="{{ route('admin.students.show', $record->student) }}">{{ $record->student->student_code }} · {{ $record->student->user->name }}</a></td>
                            <td>{{ $record->student->schoolClass->class_code }}</td><td>{{ $record->subject->subject_name }}</td>
                            <td>{{ \App\Models\StudentAttendance::STATUS_LABELS[$record->status] }}</td><td>{{ $record->note ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-secondary py-3">Chưa có dữ liệu điểm danh phù hợp.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-3">{{ $records->links('pagination::bootstrap-5') }}</div>
@endsection
