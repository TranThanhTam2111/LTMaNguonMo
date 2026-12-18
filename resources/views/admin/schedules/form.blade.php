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
        <p class="small text-danger mb-2" role="status" id="scheduleConflict" hidden></p>
        <div class="mb-3">
            <label class="form-label fw-medium">Giảng viên</label>

            <select name="teacher_id" id="teacherSelect" class="form-select" required>
                <option value="">-- Chọn giảng viên --</option>

                @foreach ($teachers as $teacher)
                    <option value="{{ $teacher->id }}" data-department="{{ $teacher->department_id }}"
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
                <option value="">Chọn giảng viên trước</option>

                @foreach ($subjects as $subject)
                    <option value="{{ $subject->id }}" data-department="{{ $subject->major?->department_id }}" data-major="{{ $subject->major_id }}" data-credits="{{ $subject->credits }}" data-components="{{ json_encode($subject->creditComponents()) }}"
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

<style>
    #scheduleForm option:disabled { color: #8993a1; }
</style>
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
    const teacherSelect = document.getElementById('teacherSelect');
    const subjectSelect = document.getElementById('subjectSelect');
    const componentNote = document.getElementById('componentNote');
    const existingSubject = @json($schedule?->subject_id);
    const existingTeacher = @json($schedule?->teacher_id);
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
    const scheduledComponents = @json($components);
    const bookings = @json($bookings);
    const makeups = @json($makeups);
    const conflictNote = document.getElementById('scheduleConflict');
    const submitButton = scheduleForm.querySelector('button[type="submit"]');

    function updateSubjects() {
        const department = teacherSelect.selectedOptions[0]?.dataset.department;
        let hasSubject = false;
        for (const option of subjectSelect.options) {
            if (!option.value) continue;
            const previous = teacherSelect.value === String(existingTeacher) && option.value === String(existingSubject);
            const sameDepartment = !!department && option.dataset.department === department;
            option.disabled = option.hidden = !sameDepartment && !previous;
            hasSubject ||= !option.disabled;
        }
        if (subjectSelect.selectedOptions[0]?.disabled) subjectSelect.value = '';
        subjectSelect.disabled = !hasSubject;
        subjectSelect.options[0].textContent = !teacherSelect.value ? 'Chọn giảng viên trước'
            : hasSubject ? 'Chọn môn học' : 'Khoa của giảng viên chưa có môn học';
        return department;
    }

    function updateComponent() {
        const department = updateSubjects();
        const subject = subjectSelect.selectedOptions[0];
        const sameDepartment = !!department && subject?.dataset.department === department;
        const components = JSON.parse(subject?.dataset.components || '{}');
        const hasComponents = Object.keys(components).length > 0;
        const legacy = !hasComponents && String(existingSubject) === subject?.value && existingType;
        if (legacy) components[existingType] = existingCredits ?? Number(subject.dataset.credits);

        for (const option of classSelect.options) {
            if (!option.value) continue;
            const sameMajor = !!subject?.dataset.major && option.dataset.major === subject.dataset.major;
            const existingPair = subject?.value === String(existingSubject) && option.dataset.class === String(existingClass);
            option.disabled = !components[option.dataset.kind] || (!sameMajor && !existingPair)
                || (!sameDepartment && !existingPair);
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
        const semester = offeringSemesters[`${fields.class_id.value}:${subjectSelect.value}`];
        if (!fields.semester.value && semester && !duplicateReason(subject, chosen, semester)) {
            fields.semester.value = semester;
        }
    }

    function duplicateReason(subject, group, semester) {
        if (!semester || !subject?.value || !group?.value) return '';
        const prior = scheduledComponents.filter(row =>
            String(row.subject_id) === subject.value && String(row.class_id) === group.dataset.class);
        if (prior.some(row => row.semester !== semester)) return 'Khác học kỳ của lớp học phần';
        if (prior.some(row => row.type === group.dataset.kind)) return 'Đã có lịch';
        const credits = JSON.parse(subject.dataset.components || '{}')[group.dataset.kind];
        const used = prior.reduce((sum, row) => sum + Number(row.component_credits), 0);
        return used + Number(credits) > Number(subject.dataset.credits) ? 'Vượt tín chỉ' : '';
    }

    function mark(option, reason) {
        if (!option || !option.value || option.hidden || !reason) return;
        option.dataset.originalLabel = option.textContent.trim();
        option.disabled = true;
        option.textContent = option.dataset.originalLabel + ' — ' + reason;
    }

    function checkComponents() {
        const subject = subjectSelect.selectedOptions[0];
        const group = classSelect.selectedOptions[0];
        for (const option of fields.semester.options) {
            mark(option, duplicateReason(subject, group, option.value));
        }
        for (const option of classSelect.options) {
            mark(option, duplicateReason(subject, option, fields.semester.value));
        }
        for (const option of subjectSelect.options) {
            if (!option.value || option.hidden) continue;
            const kinds = JSON.parse(option.dataset.components || '{}');
            const groups = Array.from(classSelect.options).filter(item =>
                item.dataset.major === option.dataset.major && kinds[item.dataset.kind]);
            if (groups.length && groups.every(item => duplicateReason(option, item, fields.semester.value))) {
                mark(option, 'Đã kín lịch lớp');
            }
        }
        return duplicateReason(subject, group, fields.semester.value);
    }

    const datedSlots = new Map();
    const weeklySlots = new Map();
    for (const booking of bookings) {
        const index = booking.starts_on ? datedSlots : weeklySlots;
        for (const slot of booking.starts_on ? booking.sessions : [booking]) {
            const key = slot.session_date || Number(booking.day_of_week);
            if (!index.has(key)) index.set(key, []);
            index.get(key).push({
                teacher: String(booking.teacher_id), group: String(booking.class_id),
                start: Number(slot.start_period), end: Number(slot.end_period),
                from: slot.start_time.slice(0, 5), to: slot.end_time.slice(0, 5),
                room: slot.room.trim().toUpperCase(),
            });
        }
    }

    function buildPlan(day, start, end, total, excluded) {
        const date = new Date(fields.starts_on.value + 'T00:00:00Z');
        date.setUTCDate(date.getUTCDate() + (day - 2 - (date.getUTCDay() + 6) % 7 + 7) % 7);
        const plan = [];
        while (total > 0) {
            const iso = date.toISOString().slice(0, 10);
            if (!excluded.has(iso)) {
                const count = Math.min(total, end - start + 1);
                const replacement = makeups[iso];
                plan.push(replacement || {session_date: iso, start_period: start, end_period: start + count - 1});
                total -= count;
            }
            date.setUTCDate(date.getUTCDate() + 7);
        }
        return plan;
    }

    function busyResources(plan, type = typeSelect.value) {
        const teachers = new Set(), classes = new Set(), rooms = new Set();
        for (const lesson of plan) {
            const day = (new Date(lesson.session_date).getUTCDay() + 6) % 7 + 2;
            const slots = [...(datedSlots.get(lesson.session_date) || []), ...(weeklySlots.get(day) || [])];
            for (const slot of slots) {
                const periods = timetableData[type];
                if ((slot.start > lesson.end_period || slot.end < lesson.start_period)
                    && (slot.from >= periods[lesson.end_period].end || slot.to <= periods[lesson.start_period].start)) continue;
                teachers.add(slot.teacher);
                classes.add(slot.group);
                rooms.add(slot.room);
            }
        }
        return {teachers, classes, rooms};
    }

    function updatePlan(event) {
        for (const option of scheduleForm.querySelectorAll('option[data-original-label]')) {
            option.textContent = option.dataset.originalLabel;
            delete option.dataset.originalLabel;
            option.disabled = false;
        }
        updateComponent();
        for (const option of roomSelect.options) {
            option.disabled = typeSelect.value === 'practice' && !!option.value && !/^A1(?:0[1-9]|10)$/.test(option.value);
            option.hidden = option.disabled;
        }
        if (roomSelect.selectedOptions[0]?.disabled) roomSelect.value = '';
        const duplicate = checkComponents();
        endDate.value = '';
        planSummary.textContent = '';
        conflictNote.hidden = !duplicate;
        conflictNote.textContent = duplicate ? duplicate + ' trong học kỳ này. Chọn lớp hoặc học kỳ khác.' : '';
        submitButton.disabled = !!duplicate || !fields.class_id.value;

        const start = Number(startSelect.value);
        const end = Number(endSelect.value);
        const day = Number(fields.day_of_week.value);
        const credits = Number(fields.component_credits.value);
        if (!fields.starts_on.value || !start || end < start || !day) return;

        const excluded = new Set(fields.excluded_dates.value.split(/[\s,]+/));
        const components = JSON.parse(subjectSelect.selectedOptions[0]?.dataset.components || '{}');
        const classBookings = new Map();
        for (const option of classSelect.options) {
            if (option.disabled || !option.value) continue;
            const kind = option.dataset.kind;
            if (!classBookings.has(kind)) {
                const hours = (components[kind] || credits) * (kind === 'practice' ? 30 : 15);
                classBookings.set(kind, busyResources(buildPlan(day, start, end, hours, excluded), kind));
            }
            if (classBookings.get(kind).classes.has(option.dataset.class)) mark(option, 'Trùng lịch học');
        }
        if (!credits) return;
        const total = credits * (typeSelect.value === 'practice' ? 30 : 15);
        const plan = buildPlan(day, start, end, total, excluded);
        const last = plan[plan.length - 1];
        endDate.value = plan.reduce((latest, lesson) => lesson.session_date > latest ? lesson.session_date : latest, '');
        planSummary.textContent = total + ' tiết · ' + plan.length + ' tuần theo định mức · ' + plan.length
            + ' buổi · Buổi cuối ' + (last.end_period - last.start_period + 1) + ' tiết';
        const busy = busyResources(plan);
        for (const option of teacherSelect.options) {
            if (busy.teachers.has(option.value)) mark(option, 'Trùng lịch dạy');
        }
        for (const option of roomSelect.options) {
            if (busy.rooms.has(option.value)) mark(option, 'Phòng bận');
        }
        function conflict(resources) {
            if (resources.teachers.has(teacherSelect.value)) return 'Giảng viên bận';
            if (resources.classes.has(fields.class_id.value)) return 'Lớp bận';
            if (resources.rooms.has(roomSelect.value)) return 'Phòng bận';
            return '';
        }
        const conflicts = new Map();
        function slotConflict(weekday, first, final) {
            if (final < first + 2) return 'Buổi học cần ít nhất 3 tiết';
            const key = [weekday, first, final].join(':');
            if (!conflicts.has(key)) {
                const candidate = buildPlan(weekday, first, final, total, excluded);
                conflicts.set(key, conflict(busyResources(candidate)));
            }
            return conflicts.get(key);
        }
        const starts = Array.from(startSelect.options, option => Number(option.value));
        function freeEnd(weekday, first) {
            const max = sessionMaxPeriod[timetableData[typeSelect.value][first].session];
            const preferred = first + end - start;
            if (preferred <= max && !slotConflict(weekday, first, preferred)) return preferred;
            for (let final = first + 2; final <= max; final++) {
                if (!slotConflict(weekday, first, final)) return final;
            }
            return null;
        }
        for (const option of fields.day_of_week.options) {
            if (!starts.some(first => freeEnd(Number(option.value), first) !== null)) {
                mark(option, 'Không còn khung giờ trống');
            }
        }
        if (conflict(busy) && (event?.target === fields.day_of_week || event?.target === startSelect)) {
            const candidates = event.target === startSelect ? [start] : [start, ...starts];
            for (const first of candidates) {
                const final = freeEnd(day, first);
                if (final === null) continue;
                startSelect.value = first;
                populateEndPeriods(final);
                return updatePlan();
            }
        }
        for (const option of startSelect.options) {
            const first = Number(option.value);
            if (freeEnd(day, first) === null) mark(option, 'Không còn khung giờ trống');
        }
        for (const option of endSelect.options) {
            mark(option, slotConflict(day, start, Number(option.value)));
        }
        if (!duplicate && conflict(busy)) {
            conflictNote.hidden = false;
            conflictNote.textContent = conflict(busy) + ' trong khung giờ đã chọn. Hãy chọn tiết, thứ hoặc phòng khác.';
            submitButton.disabled = true;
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
    scheduleForm.addEventListener('change', updatePlan);
    fields.excluded_dates.addEventListener('input', updatePlan);
    populateStartPeriods(@json((int) old('start_period', $schedule?->start_period ?? 1)));
    @if (old('end_period', $schedule?->end_period))
        endSelect.value = @json((int) old('end_period', $schedule?->end_period));
        updateTimeDisplay();
    @endif
    updatePlan();
</script>



@endsection
