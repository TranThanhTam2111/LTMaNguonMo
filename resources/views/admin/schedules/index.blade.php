@extends('admin.layouts.app')

@section('title', 'Tạo lịch học cho giảng viên')
@section('page-title', 'TẠO LỊCH HỌC CHO GIẢNG VIÊN')

@section('content')
@php
$teachers = [
['id' => 1, 'name' => 'ThS. Nguyễn Minh Tâm', 'dept' => 'CNTT'],
['id' => 2, 'name' => 'TS. Trần Thu Hà', 'dept' => 'CNTT'],
['id' => 3, 'name' => 'ThS. Lê Hoàng Nam', 'dept' => 'Kinh tế'],
];

$classes = [
['id' => 1, 'name' => '13DHTH01'],
['id' => 2, 'name' => '13DHTH02'],
['id' => 3, 'name' => '13DHKT01'],
];

$days = [
2 => 'Thứ 2',
3 => 'Thứ 3',
4 => 'Thứ 4',
5 => 'Thứ 5',
6 => 'Thứ 6',
7 => 'Thứ 7',
8 => 'Chủ nhật'
];

// Dữ liệu mẫu theo đúng khung giờ HUIT (tối thiểu 3 tiết)
$schedules = [
[
'day_of_week' => 2,
'type' => 'Lý thuyết',
'start_period' => 1,
'end_period' => 3,
'start_time' => '06:30',
'end_time' => '09:00',
'teacher' => 'ThS. Nguyễn Minh Tâm',
'class' => '13DHTH01',
'subject' => 'Lập trình Web Laravel',
'room' => 'B201',
],
[
'day_of_week' => 2,
'type' => 'Thực hành',
'start_period' => 7,
'end_period' => 10,
'start_time' => '12:30',
'end_time' => '15:50',
'teacher' => 'TS. Trần Thu Hà',
'class' => '13DHTH02',
'subject' => 'Thực hành Cơ sở dữ liệu',
'room' => 'PM05',
],
[
'day_of_week' => 4,
'type' => 'Lý thuyết',
'start_period' => 13,
'end_period' => 15,
'start_time' => '18:10',
'end_time' => '20:40',
'teacher' => 'ThS. Lê Hoàng Nam',
'class' => '13DHKT01',
'subject' => 'Quản trị dự án CNTT',
'room' => 'A304',
],
];

usort($schedules, function ($a, $b) {
if ($a['day_of_week'] === $b['day_of_week']) {
return $a['start_period'] <=> $b['start_period'];
    }
    return $a['day_of_week'] <=> $b['day_of_week'];
        });
        @endphp

        <div class="row g-4">
            <!-- Cột trái: Form tạo lịch theo khung tiết HUIT -->
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white py-3">
                        <h6 class="mb-0 fw-bold text-primary">
                            <i class="bi bi-calendar-plus"></i> TẠO LỊCH HỌC (TỐI THIỂU 3 TIẾT)
                        </h6>
                    </div>
                    <div class="card-body">
                        <form action="/admin/schedules" method="POST">
                            @csrf

                            <div class="mb-3">
                                <label class="form-label fw-medium">Giảng viên</label>
                                <select name="teacher_id" class="form-select" required>
                                    <option value="">-- Chọn giảng viên --</option>
                                    @foreach ($teachers as $teacher)
                                    <option value="{{ $teacher['id'] }}">{{ $teacher['name'] }} ({{ $teacher['dept'] }})</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-medium">Lớp học</label>
                                <select name="class_id" class="form-select" required>
                                    <option value="">-- Chọn lớp --</option>
                                    @foreach ($classes as $class)
                                    <option value="{{ $class['id'] }}">{{ $class['name'] }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-medium">Môn học</label>
                                <input type="text" name="subject" class="form-control" placeholder="VD: Lập trình Web Laravel" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-medium">Loại giờ học (theo quy định HUIT)</label>
                                <select id="scheduleType" name="type" class="form-select" required>
                                    <option value="theory">1. Lý thuyết / Phòng Zoom (có giải lao 30p)</option>
                                    <option value="practice">2. Phòng máy / Thực hành / Thí nghiệm</option>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-medium">Thứ trong tuần</label>
                                <select name="day_of_week" class="form-select" required>
                                    @foreach ($days as $dayNum => $dayLabel)
                                    <option value="{{ $dayNum }}">{{ $dayLabel }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="row g-2 mb-3">
                                <div class="col-6">
                                    <label class="form-label fw-medium">Tiết bắt đầu</label>
                                    <select id="startPeriod" name="start_period" class="form-select" required></select>
                                </div>
                                <div class="col-6">
                                    <label class="form-label fw-medium">Tiết kết thúc</label>
                                    <select id="endPeriod" name="end_period" class="form-select" required></select>
                                </div>
                            </div>

                            <!-- Hiển thị tự động giờ bắt đầu - kết thúc theo tiết đã chọn -->
                            <div class="row g-2 mb-3">
                                <div class="col-6">
                                    <label class="form-label fw-medium">Giờ bắt đầu</label>
                                    <input type="text" id="startTimeDisplay" name="start_time" class="form-control bg-light fw-bold text-primary" readonly>
                                </div>
                                <div class="col-6">
                                    <label class="form-label fw-medium">Giờ kết thúc</label>
                                    <input type="text" id="endTimeDisplay" name="end_time" class="form-control bg-light fw-bold text-danger" readonly>
                                </div>
                            </div>
                            <div id="periodSummary" class="small text-muted mb-3"></div>

                            <div class="mb-3">
                                <label class="form-label fw-medium">Phòng học / Phòng máy</label>
                                <input type="text" name="room" class="form-control" placeholder="VD: B201 hoặc PM03">
                            </div>

                            <button type="submit" class="btn btn-primary w-100">
                                <i class="bi bi-check2-circle"></i> Lưu lịch học
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Cột phải: Bảng lịch học đã sắp xếp -->
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                        <h6 class="mb-0 fw-bold">
                            <i class="bi bi-calendar3-week"></i> LỊCH GIẢNG DẠY ĐÃ SẮP XẾP
                        </h6>
                        <span class="badge bg-info text-dark">{{ count($schedules) }} buổi học</span>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th width="85">Thứ</th>
                                        <th width="145">Tiết & Giờ</th>
                                        <th>Giảng viên</th>
                                        <th width="105">Lớp</th>
                                        <th>Môn học</th>
                                        <th width="90">Phòng</th>
                                        <th width="70" class="text-center">Xóa</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($schedules as $item)
                                    <tr>
                                        <td><span class="badge bg-primary">{{ $days[$item['day_of_week']] }}</span></td>
                                        <td>
                                            <div class="fw-bold text-dark">Tiết {{ $item['start_period'] }} - {{ $item['end_period'] }}</div>
                                            <small class="text-muted">{{ $item['start_time'] }} - {{ $item['end_time'] }}</small>
                                        </td>
                                        <td>{{ $item['teacher'] }}</td>
                                        <td><span class="badge bg-secondary">{{ $item['class'] }}</span></td>
                                        <td>
                                            {{ $item['subject'] }}
                                            <div><span class="badge bg-light text-dark border">{{ $item['type'] }}</span></div>
                                        </td>
                                        <td>{{ $item['room'] ?: '-' }}</td>
                                        <td class="text-center">
                                            <button type="button" class="btn btn-outline-danger btn-sm">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <script>
            // Bảng khung giờ chuẩn theo thông báo HUIT
            const timetableData = {
                theory: {
                    1: {
                        session: 'Sáng',
                        start: '06:30',
                        end: '07:20'
                    },
                    2: {
                        session: 'Sáng',
                        start: '07:20',
                        end: '08:10'
                    },
                    3: {
                        session: 'Sáng',
                        start: '08:10',
                        end: '09:00'
                    },
                    4: {
                        session: 'Sáng',
                        start: '09:30',
                        end: '10:20'
                    },
                    5: {
                        session: 'Sáng',
                        start: '10:20',
                        end: '11:10'
                    },
                    6: {
                        session: 'Sáng',
                        start: '11:10',
                        end: '12:00'
                    },
                    7: {
                        session: 'Chiều',
                        start: '12:30',
                        end: '13:20'
                    },
                    8: {
                        session: 'Chiều',
                        start: '13:20',
                        end: '14:10'
                    },
                    9: {
                        session: 'Chiều',
                        start: '14:10',
                        end: '15:00'
                    },
                    10: {
                        session: 'Chiều',
                        start: '15:30',
                        end: '16:20'
                    },
                    11: {
                        session: 'Chiều',
                        start: '16:20',
                        end: '17:10'
                    },
                    12: {
                        session: 'Chiều',
                        start: '17:10',
                        end: '18:00'
                    },
                    13: {
                        session: 'Tối',
                        start: '18:10',
                        end: '19:00'
                    },
                    14: {
                        session: 'Tối',
                        start: '19:00',
                        end: '19:50'
                    },
                    15: {
                        session: 'Tối',
                        start: '19:50',
                        end: '20:40'
                    },
                    16: {
                        session: 'Tối',
                        start: '20:40',
                        end: '21:30'
                    }
                },
                practice: {
                    1: {
                        session: 'Sáng',
                        start: '07:00',
                        end: '07:50'
                    },
                    2: {
                        session: 'Sáng',
                        start: '07:50',
                        end: '08:40'
                    },
                    3: {
                        session: 'Sáng',
                        start: '08:40',
                        end: '09:30'
                    },
                    4: {
                        session: 'Sáng',
                        start: '09:30',
                        end: '10:20'
                    },
                    5: {
                        session: 'Sáng',
                        start: '10:20',
                        end: '11:10'
                    },
                    6: {
                        session: 'Sáng',
                        start: '11:10',
                        end: '12:00'
                    },
                    7: {
                        session: 'Chiều',
                        start: '12:30',
                        end: '13:20'
                    },
                    8: {
                        session: 'Chiều',
                        start: '13:20',
                        end: '14:10'
                    },
                    9: {
                        session: 'Chiều',
                        start: '14:10',
                        end: '15:00'
                    },
                    10: {
                        session: 'Chiều',
                        start: '15:00',
                        end: '15:50'
                    },
                    11: {
                        session: 'Chiều',
                        start: '15:50',
                        end: '16:40'
                    },
                    12: {
                        session: 'Chiều',
                        start: '16:40',
                        end: '17:30'
                    },
                    13: {
                        session: 'Tối',
                        start: '18:00',
                        end: '18:50'
                    },
                    14: {
                        session: 'Tối',
                        start: '18:50',
                        end: '19:40'
                    },
                    15: {
                        session: 'Tối',
                        start: '19:40',
                        end: '20:30'
                    },
                    16: {
                        session: 'Tối',
                        start: '20:30',
                        end: '21:20'
                    }
                }
            };

            // Tiết cuối cùng của mỗi buổi để đảm bảo không chọn vượt buổi
            const sessionMaxPeriod = {
                'Sáng': 6,
                'Chiều': 12,
                'Tối': 16
            };

            const typeSelect = document.getElementById('scheduleType');
            const startSelect = document.getElementById('startPeriod');
            const endSelect = document.getElementById('endPeriod');
            const startTimeInput = document.getElementById('startTimeDisplay');
            const endTimeInput = document.getElementById('endTimeDisplay');
            const periodSummary = document.getElementById('periodSummary');

            function populateStartPeriods() {
                const type = typeSelect.value;
                const periods = timetableData[type];
                const previousStart = parseInt(startSelect.value) || 1;
                startSelect.innerHTML = '';

                for (let p = 1; p <= 16; p++) {
                    const session = periods[p].session;
                    const maxP = sessionMaxPeriod[session];
                    // Chỉ hiện tiết bắt đầu nếu còn đủ tối thiểu 3 tiết trong buổi (maxP - p + 1 >= 3)
                    if (maxP - p + 1 >= 3) {
                        const opt = document.createElement('option');
                        opt.value = p;
                        opt.textContent = `Tiết ${p} (${session} - ${periods[p].start})`;
                        if (p === previousStart) opt.selected = true;
                        startSelect.appendChild(opt);
                    }
                }
                populateEndPeriods();
            }

            function populateEndPeriods() {
                const type = typeSelect.value;
                const periods = timetableData[type];
                const startP = parseInt(startSelect.value);
                const session = periods[startP].session;
                const maxP = sessionMaxPeriod[session];
                const minEndP = startP + 2; // Tối thiểu 3 tiết (VD: tiết 1 -> tiết 3)
                const previousEnd = parseInt(endSelect.value);

                endSelect.innerHTML = '';
                for (let p = minEndP; p <= maxP; p++) {
                    const count = p - startP + 1;
                    const opt = document.createElement('option');
                    opt.value = p;
                    opt.textContent = `Tiết ${p} (${periods[p].end} - ${count} tiết)`;
                    if (p === previousEnd) opt.selected = true;
                    endSelect.appendChild(opt);
                }
                updateTimeDisplay();
            }

            function updateTimeDisplay() {
                const type = typeSelect.value;
                const periods = timetableData[type];
                const startP = parseInt(startSelect.value);
                const endP = parseInt(endSelect.value);
                const totalPeriods = endP - startP + 1;

                startTimeInput.value = periods[startP].start;
                endTimeInput.value = periods[endP].end;
                periodSummary.textContent = `Buổi ${periods[startP].session}: Tiết ${startP} → Tiết ${endP} (Tổng ${totalPeriods} tiết)`;
            }

            typeSelect.addEventListener('change', populateStartPeriods);
            startSelect.addEventListener('change', populateEndPeriods);
            endSelect.addEventListener('change', updateTimeDisplay);

            // Khởi tạo lần đầu khi tải trang
            populateStartPeriods();
        </script>
        @endsection