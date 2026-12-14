@extends('admin.layouts.app')

@section('title', $schedule ? 'Sửa lịch học' : 'Tạo lịch học')

@section('content')

@php
    $days = [
        2 => 'Thứ 2',
        3 => 'Thứ 3',
        4 => 'Thứ 4',
        5 => 'Thứ 5',
        6 => 'Thứ 6',
        7 => 'Thứ 7',
        8 => 'Chủ nhật',
    ];
    $selectedClass = old('class_id', $schedule?->class_id);
    $selectedType = old('type', $schedule?->type ?? 'theory');
    $selectedCredits = old('component_credits', $schedule?->component_credits);
    $roomValue = old('room', $schedule?->room);
    $selectedRoom = is_string($roomValue) ? \Illuminate\Support\Str::upper(trim($roomValue)) : '';
    $excludedDates = old('excluded_dates', implode("\n", $schedule?->excluded_dates ?? [])) ?? '';
@endphp

<a class="btn btn-outline-secondary btn-sm mb-3" href="{{ route('admin.schedules.index') }}">Về danh sách lịch</a>
@if ($canSetDeadline)
    <a class="btn btn-outline-secondary btn-sm mb-3" href="{{ route('admin.records.grades.deadline.show', $schedule) }}">Hạn nhập điểm</a>
@endif
<div class="card card-body p-3 p-md-4" style="max-width: 38rem">
    @include('shared.flash')
    <form id="scheduleForm"
          action="{{ $schedule ? route('admin.schedules.update', $schedule) : route('admin.schedules.store') }}"
          method="POST">

        @csrf
        @if ($schedule)
            @method('PUT')
        @endif

        <h2 class="h6 fw-semibold">Thông tin lớp học</h2>
        <div class="mb-3">
            <label class="form-label fw-medium">Giảng viên</label>

            <select name="teacher_id" id="teacherSelect" class="form-select" required>
                <option value="">-- Chọn giảng viên --</option>

                @foreach ($teachers as $teacher)
                    <option value="{{ $teacher->id }}"
                        {{ old('teacher_id', $schedule?->teacher_id) == $teacher->id ? 'selected' : '' }}>
                        {{ $teacher->user?->name ?? $teacher->teacher_code }}
                        ({{ $teacher->teacher_code }})
                    </option>
                @endforeach
            </select>
        </div>

        {{-- MÔN HỌC --}}
        <div class="mb-3">
            <label class="form-label fw-medium">Môn học</label>

            <select name="subject_id" id="subjectSelect" class="form-select" required>
                <option value="">-- Chọn môn học --</option>

                @foreach ($subjects as $subject)
                    <option value="{{ $subject->id }}" data-major="{{ $subject->major_id }}" data-credits="{{ $subject->credits }}" data-components="{{ json_encode($subject->creditComponents()) }}"
                        {{ old('subject_id', $schedule?->subject_id) == $subject->id ? 'selected' : '' }}>
                        {{ $subject->subject_code }} - {{ $subject->subject_name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="mb-3">
            <label class="form-label fw-medium" for="classSelect">Lớp học · Loại giờ</label>
            <select id="classSelect" class="form-select" required>
                <option value="">Chọn môn trước</option>
                @foreach ($classes as $class)
                    @foreach (['theory' => 'Lý thuyết', 'practice' => 'Thực hành'] as $kind => $label)
                        <option value="{{ $class->id }}:{{ $kind }}" data-major="{{ $class->major_id }}" data-class="{{ $class->id }}" data-kind="{{ $kind }}"
                            @selected((string) $selectedClass === (string) $class->id && $selectedType === $kind)>
                            {{ $class->class_code }} · {{ $class->class_name }} · {{ $label }}
                        </option>
                    @endforeach
                @endforeach
            </select>
            <input type="hidden" name="auto_component" value="1">
            <input type="hidden" name="class_id" value="{{ $selectedClass }}">
            <input type="hidden" name="type" id="scheduleType" value="{{ $selectedType }}">
            <input type="hidden" name="component_credits" value="{{ $selectedCredits }}">
            <p id="componentNote" class="form-text mb-0" role="status"></p>
        </div>

        <div class="row g-2 mb-3">
            <label class="col-12">Học kỳ
                @include('shared.semester-select', ['selected' => old('semester', $schedule?->semester), 'existing' => $offeringSemesters->values(), 'required' => true])
            </label>
            <label class="col-6">Ngày bắt đầu
                <input class="form-control" type="date" name="starts_on" value="{{ old('starts_on', $schedule?->starts_on) }}" required>
            </label>
            <label class="col-6">Ngày kết thúc
                <input class="form-control" type="date" id="scheduleEndDate" readonly>
            </label>
        </div>

        <h2 class="h6 fw-semibold">Buổi học hằng tuần</h2>
        <div class="mb-3">
            <label class="form-label fw-medium">Thứ trong tuần</label>

            <select name="day_of_week" id="daySelect" class="form-select" required>
                @foreach ($days as $dayNum => $dayLabel)
                    <option value="{{ $dayNum }}"
                        {{ old('day_of_week', $schedule?->day_of_week ?? 2) == $dayNum ? 'selected' : '' }}>
                        {{ $dayLabel }}
                    </option>
                @endforeach
            </select>
        </div>

        {{-- TIẾT HỌC --}}
        <div class="row g-2 mb-3">
            <div class="col-6">
                <label class="form-label fw-medium">Tiết bắt đầu</label>
                <select id="startPeriod" name="start_period"
                        class="form-select" required></select>
            </div>

            <div class="col-6">
                <label class="form-label fw-medium">Tiết kết thúc</label>
                <select id="endPeriod" name="end_period"
                        class="form-select" required></select>
            </div>
        </div>

        {{-- GIỜ HỌC --}}
        <div class="row g-2 mb-3">
            <div class="col-6">
                <label class="form-label fw-medium">Giờ bắt đầu</label>
                <input type="text" id="startTimeDisplay"
                       name="start_time"
                       class="form-control bg-light fw-bold text-primary"
                       value="{{ old('start_time', substr((string) $schedule?->start_time, 0, 5)) }}"
                       readonly required>
            </div>

            <div class="col-6">
                <label class="form-label fw-medium">Giờ kết thúc</label>
                <input type="text" id="endTimeDisplay"
                       name="end_time"
                       class="form-control bg-light fw-bold text-danger"
                       value="{{ old('end_time', substr((string) $schedule?->end_time, 0, 5)) }}"
                       readonly required>
            </div>
        </div>

        <div id="periodSummary" class="small text-muted mb-3"></div>

        {{-- PHÒNG HỌC --}}
        <div class="mb-3">
            <label class="form-label fw-medium" for="roomInput">Phòng học / Phòng máy</label>

            <select name="room" id="roomInput" class="form-select @error('room') is-invalid @enderror" required>
                <option value="">Chọn phòng</option>
                @if ($schedule && $selectedRoom !== '' && ! in_array($selectedRoom, array_merge(...array_values($roomGroups)), true))
                    <option value="{{ $selectedRoom }}" selected>{{ $selectedRoom }} (lịch cũ)</option>
                @endif
                @foreach ($roomGroups as $label => $rooms)
                    <optgroup label="{{ $label }}">
                        @foreach ($rooms as $room)
                            <option value="{{ $room }}" @selected($selectedRoom === $room)>{{ $room }}</option>
                        @endforeach
                    </optgroup>
                @endforeach
            </select>
            @error('room')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <details class="mb-3" @if($excludedDates !== '') open @endif>
            <summary>Ngày nghỉ cần bỏ qua</summary>
            <label class="d-block mt-2">
                <span class="visually-hidden">Ngày nghỉ</span>
            <textarea class="form-control" name="excluded_dates" rows="2" maxlength="1500"
                placeholder="YYYY-MM-DD, mỗi ngày một dòng">{{ $excludedDates }}</textarea>
            </label>
        </details>
        <p class="small text-secondary" id="schedulePlanSummary" role="status"></p>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary">{{ $schedule ? 'Lưu thay đổi' : 'Lưu lịch học' }}</button>
            <a class="btn btn-outline-secondary" href="{{ route('admin.schedules.index') }}">Hủy</a>
        </div>
    </form>
</div>

<script>
    // KHUNG GIỜ HỌC THEO QUY ĐỊNH HUIT
    const timetableData = @json($periods);

    const sessionMaxPeriod = {
        'Sáng': 6,
        'Chiều': 12,
        'Tối': 16
    };

    const scheduleForm = document.getElementById('scheduleForm');
    const roomSelect = document.getElementById('roomInput');
    const classSelect = document.getElementById('classSelect');
    const subjectSelect = document.getElementById('subjectSelect');
    const componentNote = document.getElementById('componentNote');
    const existingSubject = @json($schedule?->subject_id);
    const existingClass = @json($schedule?->class_id);
    const existingType = @json($schedule ? ($schedule->type ?: 'theory') : null);
    const existingCredits = @json($schedule?->component_credits);

    const typeSelect = document.getElementById('scheduleType');
    const startSelect = document.getElementById('startPeriod');
    const endSelect = document.getElementById('endPeriod');

    const startTimeInput = document.getElementById('startTimeDisplay');
    const endTimeInput = document.getElementById('endTimeDisplay');
    const periodSummary = document.getElementById('periodSummary');

    const fields = scheduleForm.elements;
    const endDate = document.getElementById('scheduleEndDate');
    const planSummary = document.getElementById('schedulePlanSummary');
    const offeringSemesters = @json($offeringSemesters);

    function updateComponent() {
        const subject = subjectSelect.selectedOptions[0];
        const components = JSON.parse(subject?.dataset.components || '{}');
        const hasComponents = Object.keys(components).length > 0;
        const legacy = !hasComponents && String(existingSubject) === subject?.value && existingType;
        if (legacy) components[existingType] = existingCredits ?? Number(subject.dataset.credits);

        for (const option of classSelect.options) {
            if (!option.value) continue;
            const sameMajor = !!subject?.dataset.major && option.dataset.major === subject.dataset.major;
            const existingPair = subject?.value === String(existingSubject) && option.dataset.class === String(existingClass);
            option.disabled = !components[option.dataset.kind] || (!sameMajor && !existingPair);
            option.hidden = option.disabled;
        }
        if (classSelect.selectedOptions[0]?.disabled) classSelect.value = '';
        classSelect.disabled = !hasComponents && !legacy;
        classSelect.options[0].textContent = !subject?.value ? 'Chọn môn trước' : 'Chọn lớp và loại giờ';
        const chosen = classSelect.selectedOptions[0];
        const kind = chosen?.dataset.kind;
        fields.class_id.value = chosen?.dataset.class ?? '';
        fields.component_credits.value = components[kind] ?? '';
        const selectedType = kind ?? (components.theory ? 'theory' : components.practice ? 'practice' : 'theory');
        if (typeSelect.value !== selectedType) {
            typeSelect.value = selectedType;
            populateStartPeriods();
        }
        componentNote.textContent = !subject?.value ? '' : !hasComponents && !legacy
            ? 'Môn chưa có cơ cấu tín chỉ. Mở Đào tạo → Môn học để cấu hình.'
            : kind ? `${kind === 'practice' ? 'Thực hành' : 'Lý thuyết'} · ${components[kind]} tín chỉ${legacy ? ' (theo lịch cũ)' : ''}` : '';
        scheduleForm.querySelector('button[type="submit"]').disabled = !fields.class_id.value;
        const semester = offeringSemesters[`${fields.class_id.value}:${subjectSelect.value}`];
        if (!fields.semester.value && semester) fields.semester.value = semester;
    }

    function updatePlan() {
        for (const option of roomSelect.options) {
            option.disabled = typeSelect.value === 'practice' && !!option.value && !/^A1(?:0[1-9]|10)$/.test(option.value);
            option.hidden = option.disabled;
        }
        if (roomSelect.selectedOptions[0]?.disabled) roomSelect.value = '';

        endDate.value = '';
        planSummary.textContent = '';
        const maximumCredits = Number(fields.subject_id.selectedOptions[0]?.dataset.credits);
        const credits = Number(fields.component_credits.value || maximumCredits);
        if (!fields.class_id.value || !fields.starts_on.value || !credits || credits > maximumCredits) return;

        const dayOfWeek = Number(fields.day_of_week.value);
        const start = Number(startSelect.value);
        const end = Number(endSelect.value);
        const periods = timetableData[typeSelect.value];
        const weekly = periods[start] && start <= end && periods[start].session === periods[end]?.session
            ? end - start + 1 : 0;
        if (!weekly) return;

        const excluded = new Set(fields.excluded_dates.value.split(/[\s,]+/));
        const total = credits * (typeSelect.value === 'practice' ? 30 : 15);
        let remaining = total;
        let count = 0;
        const date = new Date(fields.starts_on.value + 'T00:00:00Z');
        while (remaining > 0) {
            const day = date.toISOString().slice(0, 10);
            if ((date.getUTCDay() + 6) % 7 + 2 === dayOfWeek && !excluded.has(day)) {
                const lastPeriods = Math.min(remaining, weekly);
                remaining -= lastPeriods;
                count++;
                if (remaining === 0) {
                    endDate.value = day;
                    planSummary.textContent = `${total} tiết · ${Math.ceil(total / weekly)} tuần theo định mức · ${count} buổi · Buổi cuối ${lastPeriods} tiết`;
                }
            }
            date.setUTCDate(date.getUTCDate() + 1);
        }
    }

    function populateStartPeriods(selectedStart = null) {
        const type = typeSelect.value;
        const periods = timetableData[type];

        startSelect.innerHTML = '';

        for (let p = 1; p <= 16; p++) {
            const session = periods[p].session;
            const maxPeriod = sessionMaxPeriod[session];

            // Mỗi buổi phải có tối thiểu 3 tiết
            if (maxPeriod - p + 1 >= 3) {
                const option = document.createElement('option');

                option.value = p;
                option.textContent =
                    `Tiết ${p} (${session} - ${periods[p].start})`;

                startSelect.appendChild(option);
            }
        }

        if (selectedStart !== null) {
            startSelect.value = selectedStart;
        }

        populateEndPeriods();
    }

    function populateEndPeriods(selectedEnd = null) {
        const type = typeSelect.value;
        const periods = timetableData[type];

        const startPeriod = parseInt(startSelect.value);
        const session = periods[startPeriod].session;
        const maxPeriod = sessionMaxPeriod[session];

        const minimumEnd = startPeriod + 2;

        endSelect.innerHTML = '';

        for (let p = minimumEnd; p <= maxPeriod; p++) {
            const option = document.createElement('option');

            option.value = p;
            option.textContent =
                `Tiết ${p} (${periods[p].end} - ${p - startPeriod + 1} tiết)`;

            endSelect.appendChild(option);
        }

        if (selectedEnd !== null) {
            endSelect.value = selectedEnd;
        }

        updateTimeDisplay();
    }

    function updateTimeDisplay() {
        const type = typeSelect.value;
        const periods = timetableData[type];

        const startPeriod = parseInt(startSelect.value);
        const endPeriod = parseInt(endSelect.value);

        if (!startPeriod || !endPeriod) {
            return;
        }

        startTimeInput.value = periods[startPeriod].start;
        endTimeInput.value = periods[endPeriod].end;

        const totalPeriods = endPeriod - startPeriod + 1;

        periodSummary.textContent =
            `Buổi ${periods[startPeriod].session}: ` +
            `Tiết ${startPeriod} → Tiết ${endPeriod} ` +
            `(Tổng ${totalPeriods} tiết)`;
    }

    startSelect.addEventListener('change', function () {
        populateEndPeriods();
    });

    endSelect.addEventListener('change', updateTimeDisplay);
    scheduleForm.addEventListener('input', updatePlan);
    scheduleForm.addEventListener('change', updatePlan);
    for (const select of [classSelect, subjectSelect]) {
        select.addEventListener('change', () => {
            updateComponent();
            updatePlan();
        });
    }

    populateStartPeriods(@json((int) old('start_period', $schedule?->start_period ?? 1)));
    @if (old('end_period', $schedule?->end_period))
        endSelect.value = @json((int) old('end_period', $schedule?->end_period));
        updateTimeDisplay();
    @endif
    updateComponent();
    updatePlan();
</script>



@endsection
