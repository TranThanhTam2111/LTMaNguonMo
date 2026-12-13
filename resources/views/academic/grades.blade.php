@extends($routePrefix === 'admin' ? 'admin.layouts.app' : 'teacher.layout')
@section('title', 'Nhập điểm')

@push('scripts')
    <script src="{{ asset('js/grade-calculator.js') }}" defer></script>
@endpush

@section('content')
    <a class="btn btn-outline-secondary btn-sm mb-3" href="{{ $routePrefix === 'admin' ? route('admin.grades.index') : route('teacher.grades.index', $schedule->subject) }}">{{ $routePrefix === 'admin' ? 'Quay lại' : 'Chọn lớp khác' }}</a>
    <p class="text-secondary">{{ $schedule->subject->subject_name }} · {{ $schedule->schoolClass->class_code }}</p>
    @include('shared.flash')
    <form class="d-flex flex-wrap gap-2 align-items-end mb-3" action="{{ route($routePrefix.'.records.grades', $schedule) }}">
        <label>Học kỳ
            <input class="form-control" name="semester" list="grade-semesters" value="{{ $semester }}" placeholder="VD: HK1 2026–2027" maxlength="50" required>
        </label>
        <datalist id="grade-semesters">
            @foreach ($semesters as $value)
                <option value="{{ $value }}"></option>
            @endforeach
        </datalist>
        <button class="btn btn-outline-primary">Mở bảng điểm</button>
    </form>
    @if ($semesters->count() > 1)
        <div class="d-flex flex-wrap gap-2 mb-3" aria-label="Học kỳ đã có bảng điểm">
            @foreach ($semesters as $value)
                <a class="btn btn-sm {{ $semester === $value ? 'btn-primary' : 'btn-outline-secondary' }}"
                    href="{{ route($routePrefix.'.records.grades', ['schedule' => $schedule, 'semester' => $value]) }}"
                    @if($semester === $value) aria-current="true" @endif>{{ $value }}</a>
            @endforeach
        </div>
    @endif
    @if ($students->isEmpty())
        <p class="alert alert-light border">Lớp này chưa có sinh viên đăng ký môn học.</p>
    @elseif ($semester !== null)
        @php
            $attendanceWeight = \App\Models\StudentGrade::ATTENDANCE_WEIGHT;
            $examWeight = 100 - $attendanceWeight;
            $midtermShare = old('midterm_share', $midtermShare);
            $validShare = filter_var($midtermShare, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 100]]);
        @endphp
        <form class="card card-body" method="post" action="{{ route($routePrefix.'.records.grades.store', $schedule) }}"
            data-grade-form data-attendance-weight="{{ $attendanceWeight }}">
            @csrf
            <input type="hidden" name="semester" value="{{ $semester }}">
            <p><strong>{{ $semester }}</strong> · Điểm theo thang 10</p>
            <fieldset class="mb-3">
                <legend class="fs-6 fw-semibold mb-1">Chia {{ $examWeight }}% điểm thi</legend>
                <div class="row g-2" aria-describedby="grade-weight-hint">
                    <label class="col-6 col-sm-auto">Tỷ lệ giữa kỳ (%)
                        <input class="form-control" type="number" name="midterm_share" min="0" max="100" step="1"
                            value="{{ is_scalar($midtermShare) ? $midtermShare : '' }}" data-midterm-share required>
                    </label>
                    <label class="col-6 col-sm-auto">Tỷ lệ cuối kỳ (%)
                        <input class="form-control" type="number" min="0" max="100" step="1"
                            value="{{ $validShare === false ? '' : 100 - $validShare }}" data-final-share required>
                    </label>
                </div>
                <p id="grade-weight-hint" class="form-text mb-0">Chuyên cần luôn chiếm {{ $attendanceWeight }}%. Tổng kết tự tính khi đã nhập đủ ba điểm.</p>
            </fieldset>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>Mã SV</th><th>Sinh viên</th>
                            <th scope="col">Chuyên cần <span class="d-block small">{{ $attendanceWeight }}%</span></th>
                            <th scope="col">Giữa kỳ <span class="d-block small" data-midterm-weight>{{ $validShare === false ? '—' : str_replace('.', ',', (string) ($examWeight * $validShare / 100)).'%' }}</span></th>
                            <th scope="col">Cuối kỳ <span class="d-block small" data-final-weight>{{ $validShare === false ? '—' : str_replace('.', ',', (string) ($examWeight * (100 - $validShare) / 100)).'%' }}</span></th>
                            <th scope="col">Tổng kết <span class="d-block small">Tự tính</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($students as $student)
                            @php
                                $grade = $grades->get($student->id);
                                $overall = $validShare === false ? null : \App\Models\StudentGrade::overall($grade?->getAttributes() ?? [], $validShare);
                            @endphp
                            <tr data-grade-row>
                                <td>{{ $student->student_code }}</td><td>{{ $student->user->name }}</td>
                                @foreach (\App\Models\StudentGrade::COMPONENTS as $field => $label)
                                    <td>
                                        <input class="form-control" type="number" min="0" max="10" step="0.01"
                                            name="records[{{ $student->id }}][{{ $field }}]"
                                            value="{{ old('records.'.$student->id.'.'.$field, $grade?->{$field}) }}"
                                            data-grade-component="{{ $field }}"
                                            aria-label="{{ $label }} {{ $student->student_code }}">
                                    </td>
                                @endforeach
                                <td>
                                    <input class="form-control bg-light" value="{{ $overall === null ? '' : number_format($overall, 2, '.', '') }}"
                                        readonly data-grade-overall placeholder="—" aria-label="Tổng kết {{ $student->student_code }}">
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div><button class="btn btn-primary">Lưu điểm</button></div>
        </form>
    @endif
@endsection
