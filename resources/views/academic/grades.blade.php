@extends('teacher.layout')
@section('title', 'Nhập điểm')

@section('content')
    <a class="btn btn-outline-secondary btn-sm mb-3" href="{{ route('teacher.grades.index', $schedule->subject) }}">Chọn lớp khác</a>
    <p class="text-secondary">{{ $schedule->subject->subject_name }} · {{ $schedule->schoolClass->class_code }}</p>
    @include('shared.flash')
    @if ($semester !== null)
        @if ($deadline)
            <p class="{{ $locked ? 'alert alert-warning' : 'text-secondary' }}">
                {{ $locked ? 'Bảng điểm đã khóa.' : 'Hạn nhập điểm' }}
                {{ \Carbon\CarbonImmutable::parse($deadline)->format('d/m/Y H:i') }}
            </p>
        @endif
    @endif
    @if ($students->isEmpty())
        <p class="alert alert-light border">Lớp này chưa có sinh viên đăng ký môn học.</p>
    @elseif ($semester !== null)
        @unless ($locked)
            @include('academic.grade-import')
        @endunless
        @php
            $weights = \App\Models\StudentGrade::weightBasisPoints($midtermShare);
        @endphp
        <section class="card card-body">
            <p><strong>{{ $semester }}</strong> · Điểm theo thang 10</p>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>Mã SV</th><th>Sinh viên</th>
                            @foreach (\App\Models\StudentGrade::COMPONENTS as $label)
                                <th scope="col">{{ $label }} ({{ $weights[$loop->index] / 100 }}%)</th>
                            @endforeach
                            <th scope="col">Tổng kết</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($students as $student)
                            @php
                                $grade = $grades->get($student->id);
                                $scores = ($preview['records'][$student->id] ?? [])
                                    + ($grade?->only(array_keys(\App\Models\StudentGrade::COMPONENTS)) ?? []);
                                $overall = $preview
                                    ? \App\Models\StudentGrade::overall($scores, $midtermShare)
                                    : $grade?->overall_score;
                            @endphp
                            <tr @class(['grade-failed' => $overall !== null && $overall < 4])>
                                <td>{{ $student->student_code }}</td><td>{{ $student->user->name }}</td>
                                @foreach (array_keys(\App\Models\StudentGrade::COMPONENTS) as $field)
                                    <td>{{ isset($scores[$field]) ? number_format((float) $scores[$field], 1, ',', '.') : '—' }}</td>
                                @endforeach
                                <td>
                                    {{ $overall === null ? '—' : number_format((float) $overall, 1, ',', '.') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @else
        <p class="alert alert-light border">Lớp học phần chưa có học kỳ xác định. Vui lòng liên hệ quản trị viên để cập nhật lịch học.</p>
    @endif
@endsection
