@extends('admin.layouts.app')

@section('title', 'Quản lý lịch giảng dạy')
@section('page-title', 'QUẢN LÝ LỊCH GIẢNG DẠY')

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
@endphp

<div class="row g-4">

    {{-- CỘT TRÁI: FORM THÊM / SỬA LỊCH --}}
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h6 class="mb-0 fw-bold text-primary" id="formTitle">
                    <i class="bi bi-calendar-plus"></i>
                    TẠO LỊCH HỌC (TỐI THIỂU 3 TIẾT)
                </h6>
            </div>

            <div class="card-body">

                @if (session('success'))
                    <div class="alert alert-success alert-dismissible fade show">
                        {{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="alert alert-danger">
                        <strong>Không thể lưu lịch học:</strong>
                        <ul class="mb-0 mt-2">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form id="scheduleForm"
                      action="{{ route('admin.schedules.store') }}"
                      method="POST">

                    @csrf
                    <input type="hidden" name="_method" id="formMethod" value="POST">

                    {{-- GIẢNG VIÊN --}}
                    <div class="mb-3">
                        <label class="form-label fw-medium">Giảng viên</label>

                        <select name="teacher_id" id="teacherSelect" class="form-select" required>
                            <option value="">-- Chọn giảng viên --</option>

                            @foreach ($teachers as $teacher)
                                <option value="{{ $teacher->id }}"
                                    {{ old('teacher_id') == $teacher->id ? 'selected' : '' }}>
                                    {{ $teacher->user?->name ?? $teacher->teacher_code }}
                                    ({{ $teacher->teacher_code }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- LỚP HỌC --}}
                    <div class="mb-3">
                        <label class="form-label fw-medium">Lớp học</label>

                        <select name="class_id" id="classSelect" class="form-select" required>
                            <option value="">-- Chọn lớp --</option>

                            @foreach ($classes as $class)
                                <option value="{{ $class->id }}"
                                    {{ old('class_id') == $class->id ? 'selected' : '' }}>
                                    {{ $class->class_code }} - {{ $class->class_name }}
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
                                <option value="{{ $subject->id }}"
                                    {{ old('subject_id') == $subject->id ? 'selected' : '' }}>
                                    {{ $subject->subject_code }} - {{ $subject->subject_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- LOẠI GIỜ HỌC --}}
                    <div class="mb-3">
                        <label class="form-label fw-medium">Loại giờ học</label>

                        <select name="type" id="scheduleType" class="form-select" required>
                            <option value="theory"
                                {{ old('type', 'theory') == 'theory' ? 'selected' : '' }}>
                                Lý thuyết
                            </option>

                            <option value="practice"
                                {{ old('type') == 'practice' ? 'selected' : '' }}>
                                Thực hành / Thí nghiệm
                            </option>
                        </select>
                    </div>

                    {{-- THỨ --}}
                    <div class="mb-3">
                        <label class="form-label fw-medium">Thứ trong tuần</label>

                        <select name="day_of_week" id="daySelect" class="form-select" required>
                            @foreach ($days as $dayNum => $dayLabel)
                                <option value="{{ $dayNum }}"
                                    {{ old('day_of_week', 2) == $dayNum ? 'selected' : '' }}>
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
                                   value="{{ old('start_time') }}"
                                   readonly required>
                        </div>

                        <div class="col-6">
                            <label class="form-label fw-medium">Giờ kết thúc</label>
                            <input type="text" id="endTimeDisplay"
                                   name="end_time"
                                   class="form-control bg-light fw-bold text-danger"
                                   value="{{ old('end_time') }}"
                                   readonly required>
                        </div>
                    </div>

                    <div id="periodSummary" class="small text-muted mb-3"></div>

                    {{-- PHÒNG HỌC --}}
                    <div class="mb-3">
                        <label class="form-label fw-medium">Phòng học / Phòng máy</label>

                        <input type="text" name="room" id="roomInput"
                               class="form-control"
                               value="{{ old('room') }}"
                               placeholder="VD: B201 hoặc PM03"
                               maxlength="100" required>
                    </div>

                    <button type="submit" class="btn btn-primary w-100" id="submitButton">
                        <i class="bi bi-check2-circle"></i>
                        Lưu lịch học
                    </button>

                    <button type="button" class="btn btn-secondary w-100 mt-2 d-none"
                            id="cancelEditButton" onclick="resetScheduleForm()">
                        Hủy chỉnh sửa
                    </button>

                </form>
            </div>
        </div>
    </div>

    {{-- CỘT PHẢI: DANH SÁCH LỊCH --}}
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">

            <div class="card-header bg-white py-3">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h6 class="mb-0 fw-bold">
                        <i class="bi bi-calendar3-week"></i>
                        DANH SÁCH LỊCH GIẢNG DẠY
                    </h6>

                    <span class="badge bg-info text-dark">
                        {{ $schedules->total() }} lịch học
                    </span>
                </div>
            </div>

            <div class="card-body">

                {{-- TÌM KIẾM VÀ LỌC --}}
                <form action="{{ route('admin.schedules.index') }}"
                      method="GET" class="row g-2 mb-3">

                    <div class="col-md-7">
                        <input type="text" name="keyword"
                               class="form-control"
                               value="{{ request('keyword') }}"
                               placeholder="Tìm giảng viên, lớp, môn học, phòng...">
                    </div>

                    <div class="col-md-3">
                        <select name="day_of_week" class="form-select">
                            <option value="">-- Tất cả các thứ --</option>

                            @foreach ($days as $dayNum => $dayLabel)
                                <option value="{{ $dayNum }}"
                                    {{ request('day_of_week') == $dayNum ? 'selected' : '' }}>
                                    {{ $dayLabel }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-2 d-flex gap-1">
                        <button type="submit" class="btn btn-primary flex-fill">
                            <i class="bi bi-search"></i>
                        </button>

                        <a href="{{ route('admin.schedules.index') }}"
                           class="btn btn-outline-secondary"
                           title="Xóa bộ lọc">
                            <i class="bi bi-arrow-counterclockwise"></i>
                        </a>
                    </div>
                </form>

                {{-- BẢNG DỮ LIỆU --}}
                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle mb-0">

                        <thead class="table-light">
                            <tr>
                                <th>Thứ</th>
                                <th>Tiết & Giờ</th>
                                <th>Giảng viên</th>
                                <th>Lớp</th>
                                <th>Môn học</th>
                                <th>Phòng</th>
                                <th class="text-center">Thao tác</th>
                            </tr>
                        </thead>

                        <tbody>
                            @forelse ($schedules as $item)
                                <tr>
                                    <td>
                                        <span class="badge bg-primary">
                                            {{ $days[$item->day_of_week] ?? 'Không xác định' }}
                                        </span>
                                    </td>

                                    <td>
                                        <div class="fw-bold">
                                            Tiết {{ $item->start_period }} - {{ $item->end_period }}
                                        </div>

                                        <small class="text-muted">
                                            {{ substr($item->start_time, 0, 5) }}
                                            -
                                            {{ substr($item->end_time, 0, 5) }}
                                        </small>
                                    </td>

                                    <td>
                                        {{ $item->teacher?->user?->name
                                            ?? $item->teacher?->teacher_code
                                            ?? 'Chưa có thông tin' }}
                                    </td>

                                    <td>
                                        {{ $item->schoolClass?->class_code ?? '-' }}
                                    </td>

                                    <td>
                                        <div class="fw-medium">
                                            {{ $item->subject?->subject_name ?? 'Chưa có môn học' }}
                                        </div>

                                        <small class="text-muted">
                                            {{ $item->subject?->subject_code ?? '' }}
                                        </small>

                                        <div>
                                            <span class="badge bg-light text-dark border">
                                                {{ $item->type === 'practice' ? 'Thực hành' : 'Lý thuyết' }}
                                            </span>
                                        </div>
                                    </td>

                                    <td>{{ $item->room }}</td>

                                    <td class="text-center">
                                        <div class="d-flex justify-content-center gap-1">

                                            {{-- NÚT SỬA --}}
                                            <button type="button"
                                                    class="btn btn-outline-primary btn-sm editScheduleButton"
                                                    title="Sửa lịch học"
                                                    data-schedule="{{ json_encode([
                                                        'id' => $item->id,
                                                        'teacher_id' => $item->teacher_id,
                                                        'class_id' => $item->class_id,
                                                        'subject_id' => $item->subject_id,
                                                        'type' => $item->type,
                                                        'day_of_week' => $item->day_of_week,
                                                        'start_period' => $item->start_period,
                                                        'end_period' => $item->end_period,
                                                        'start_time' => substr($item->start_time, 0, 5),
                                                        'end_time' => substr($item->end_time, 0, 5),
                                                        'room' => $item->room,
                                                    ], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG) }}">
                                                <i class="bi bi-pencil-square"></i>
                                            </button>

                                            {{-- NÚT XÓA --}}
                                            <form action="{{ route('admin.schedules.destroy', $item->id) }}"
                                                  method="POST"
                                                  onsubmit="return confirm('Bạn có chắc chắn muốn xóa lịch học này không?')">

                                                @csrf
                                                @method('DELETE')

                                                <button type="submit"
                                                        class="btn btn-outline-danger btn-sm"
                                                        title="Xóa lịch học">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>

                                        </div>
                                    </td>
                                </tr>

                            @empty
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">
                                        <i class="bi bi-calendar-x fs-3 d-block mb-2"></i>
                                        Chưa có lịch học phù hợp.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>

                    </table>
                </div>

                {{-- PHÂN TRANG --}}
                <div class="mt-3">
                    {{ $schedules->links() }}
                </div>

            </div>
        </div>
    </div>
</div>

<script>
    // KHUNG GIỜ HỌC THEO QUY ĐỊNH HUIT
    const timetableData = {
        theory: {
            1: { session: 'Sáng', start: '06:30', end: '07:20' },
            2: { session: 'Sáng', start: '07:20', end: '08:10' },
            3: { session: 'Sáng', start: '08:10', end: '09:00' },
            4: { session: 'Sáng', start: '09:30', end: '10:20' },
            5: { session: 'Sáng', start: '10:20', end: '11:10' },
            6: { session: 'Sáng', start: '11:10', end: '12:00' },

            7: { session: 'Chiều', start: '12:30', end: '13:20' },
            8: { session: 'Chiều', start: '13:20', end: '14:10' },
            9: { session: 'Chiều', start: '14:10', end: '15:00' },
            10: { session: 'Chiều', start: '15:30', end: '16:20' },
            11: { session: 'Chiều', start: '16:20', end: '17:10' },
            12: { session: 'Chiều', start: '17:10', end: '18:00' },

            13: { session: 'Tối', start: '18:10', end: '19:00' },
            14: { session: 'Tối', start: '19:00', end: '19:50' },
            15: { session: 'Tối', start: '19:50', end: '20:40' },
            16: { session: 'Tối', start: '20:40', end: '21:30' }
        },

        practice: {
            1: { session: 'Sáng', start: '07:00', end: '07:50' },
            2: { session: 'Sáng', start: '07:50', end: '08:40' },
            3: { session: 'Sáng', start: '08:40', end: '09:30' },
            4: { session: 'Sáng', start: '09:30', end: '10:20' },
            5: { session: 'Sáng', start: '10:20', end: '11:10' },
            6: { session: 'Sáng', start: '11:10', end: '12:00' },

            7: { session: 'Chiều', start: '12:30', end: '13:20' },
            8: { session: 'Chiều', start: '13:20', end: '14:10' },
            9: { session: 'Chiều', start: '14:10', end: '15:00' },
            10: { session: 'Chiều', start: '15:00', end: '15:50' },
            11: { session: 'Chiều', start: '15:50', end: '16:40' },
            12: { session: 'Chiều', start: '16:40', end: '17:30' },

            13: { session: 'Tối', start: '18:00', end: '18:50' },
            14: { session: 'Tối', start: '18:50', end: '19:40' },
            15: { session: 'Tối', start: '19:40', end: '20:30' },
            16: { session: 'Tối', start: '20:30', end: '21:20' }
        }
    };

    const sessionMaxPeriod = {
        'Sáng': 6,
        'Chiều': 12,
        'Tối': 16
    };

    const scheduleForm = document.getElementById('scheduleForm');
    const typeSelect = document.getElementById('scheduleType');
    const startSelect = document.getElementById('startPeriod');
    const endSelect = document.getElementById('endPeriod');

    const startTimeInput = document.getElementById('startTimeDisplay');
    const endTimeInput = document.getElementById('endTimeDisplay');
    const periodSummary = document.getElementById('periodSummary');

    const formTitle = document.getElementById('formTitle');
    const submitButton = document.getElementById('submitButton');
    const cancelEditButton = document.getElementById('cancelEditButton');
    const formMethod = document.getElementById('formMethod');

    let editingSchedule = false;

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

    typeSelect.addEventListener('change', function () {
        populateStartPeriods();
    });

    startSelect.addEventListener('change', function () {
        populateEndPeriods();
    });

    endSelect.addEventListener('change', updateTimeDisplay);

    // KHỞI TẠO FORM
    populateStartPeriods();

    // CHUYỂN SANG CHẾ ĐỘ CHỈNH SỬA
    document.querySelectorAll('.editScheduleButton').forEach(button => {
        button.addEventListener('click', function () {
            const schedule = JSON.parse(this.dataset.schedule);

            editingSchedule = true;

            scheduleForm.action = `/admin/schedules/${schedule.id}`;
            formMethod.value = 'PUT';

            document.getElementById('teacherSelect').value = schedule.teacher_id;
            document.getElementById('classSelect').value = schedule.class_id;
            document.getElementById('subjectSelect').value = schedule.subject_id;

            typeSelect.value =
                schedule.type === 'practice' ? 'practice' : 'theory';

            document.getElementById('daySelect').value = schedule.day_of_week;
            document.getElementById('roomInput').value = schedule.room;

            populateStartPeriods(schedule.start_period);
            endSelect.value = schedule.end_period;

            updateTimeDisplay();

            formTitle.innerHTML =
                '<i class="bi bi-pencil-square"></i> CHỈNH SỬA LỊCH HỌC';

            submitButton.innerHTML =
                '<i class="bi bi-save"></i> Cập nhật lịch học';

            cancelEditButton.classList.remove('d-none');

            scheduleForm.scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        });
    });

    // HỦY CHỈNH SỬA
    function resetScheduleForm() {
        editingSchedule = false;

        scheduleForm.action = "{{ route('admin.schedules.store') }}";
        formMethod.value = 'POST';

        scheduleForm.reset();

        typeSelect.value = 'theory';
        document.getElementById('daySelect').value = 2;

        populateStartPeriods();

        formTitle.innerHTML =
            '<i class="bi bi-calendar-plus"></i> TẠO LỊCH HỌC (TỐI THIỂU 3 TIẾT)';

        submitButton.innerHTML =
            '<i class="bi bi-check2-circle"></i> Lưu lịch học';

        cancelEditButton.classList.add('d-none');
    }

    // KHÔI PHỤC GIÁ TRỊ KHI VALIDATION THẤT BẠI
    @if ($errors->any() && old('start_period'))
        populateStartPeriods({{ (int) old('start_period') }});
        endSelect.value = {{ (int) old('end_period', 3) }};
        updateTimeDisplay();
    @endif
</script>

@endsection
