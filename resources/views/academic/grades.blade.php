@extends('teacher.layout')
@section('title', 'Nhập điểm')

@push('scripts')
    <script src="{{ asset('js/grade-calculator.js') }}" defer></script>
@endpush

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
        @php
            $presets = \App\Models\GradeWeight::MIDTERM_PRESETS;
            $savedShare = $midtermShare;
            $previousShare = filter_var(old('midterm_share'), FILTER_VALIDATE_INT);
            $selectedShare = in_array($previousShare, $presets, true) ? $previousShare : $savedShare;
            $weightOptions = collect([...$presets, $savedShare])->mapWithKeys(
                fn ($preset) => [$preset => \App\Models\StudentGrade::weightBasisPoints($preset)]
            );
            [$attendanceWeight, $midtermWeight, $finalWeight] = $weightOptions[$selectedShare];
        @endphp
        <form class="card card-body" method="post" action="{{ route('teacher.records.grades.store', $schedule) }}"
            data-grade-form data-saved-share="{{ $savedShare }}" data-weight-options="{{ $weightOptions->toJson() }}">
            @csrf
            <input type="hidden" name="semester" value="{{ $semester }}">
            <p><strong>{{ $semester }}</strong> · Điểm theo thang 10</p>
            <label class="mb-3 align-self-start">Trọng số cuối kỳ
                <select class="form-select" name="midterm_share" data-midterm-share @disabled($locked)>
                    @unless (in_array($savedShare, $presets, true))
                        <option value="" @selected($selectedShare === $savedShare)>{{ $weightOptions[$savedShare][2] / 100 }}% (đã lưu)</option>
                    @endunless
                    @foreach ($presets as $share)
                        <option value="{{ $share }}" @selected($selectedShare === $share)>{{ $weightOptions[$share][2] / 100 }}%</option>
                    @endforeach
                </select>
            </label>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>Mã SV</th><th>Sinh viên</th>
                            <th scope="col">Chuyên cần <span class="d-block small">{{ $attendanceWeight / 100 }}%</span></th>
                            <th scope="col">Giữa kỳ <span class="d-block small" data-midterm-weight>{{ $midtermWeight / 100 }}%</span></th>
                            <th scope="col">Cuối kỳ <span class="d-block small" data-final-weight>{{ $finalWeight / 100 }}%</span></th>
                            <th scope="col">Tổng kết</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($students as $student)
                            @php
                                $grade = $grades->get($student->id);
                                $scores = [];
                                foreach (\App\Models\StudentGrade::COMPONENTS as $field => $label) {
                                    $value = old('records.'.$student->id.'.'.$field, $grade?->{$field});
                                    $scores[$field] = is_numeric($value) ? number_format((float) $value, 1, '.', '') : null;
                                }
                                $overall = \App\Models\StudentGrade::overall($scores, $selectedShare);
                            @endphp
                            <tr data-grade-row>
                                <td>{{ $student->student_code }}</td><td>{{ $student->user->name }}</td>
                                @foreach (\App\Models\StudentGrade::COMPONENTS as $field => $label)
                                    <td>
                                        <input class="form-control" type="number" min="0" max="10" step="0.1"
                                            name="records[{{ $student->id }}][{{ $field }}]"
                                            value="{{ $scores[$field] }}"
                                            data-grade-component="{{ $field }}"
                                            @readonly($locked)
                                            aria-label="{{ $label }} {{ $student->student_code }}">
                                    </td>
                                @endforeach
                                <td>
                                    <input class="form-control bg-light" value="{{ $overall === null ? '' : number_format($overall, 1, '.', '') }}"
                                        readonly data-grade-overall placeholder="—" aria-label="Tổng kết {{ $student->student_code }}">
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div><button class="btn btn-primary" @disabled($locked)>Lưu điểm</button></div>
        </form>
    @else
        <p class="alert alert-light border">Lớp học phần chưa có học kỳ xác định. Vui lòng liên hệ quản trị viên để cập nhật lịch học.</p>
    @endif
@endsection
