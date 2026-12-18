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

@include('shared.flash')
<div class="card border-0 shadow-sm">

    <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span class="text-secondary">{{ $schedules->total() }} lịch học</span>
        <a class="btn btn-primary" href="{{ route('admin.schedules.create') }}">Tạo lịch</a>
    </div>
    <div class="card-body">

        {{-- TÌM KIẾM VÀ LỌC --}}
        <form action="{{ route('admin.schedules.index') }}"
              method="GET" class="row g-2 mb-3">

            <div class="col-md-3">
                <input type="text" name="keyword"
                       class="form-control"
                       value="{{ request('keyword') }}"
                       placeholder="Tìm giảng viên, lớp, môn học, phòng...">
            </div>

            <div class="col-md-3">
                <select name="department_id" class="form-select" aria-label="Khoa của môn học">
                    <option value="">Tất cả khoa</option>
                    @foreach ($departments as $department)
                        <option value="{{ $department->id }}" @selected($departmentId == $department->id)>
                            {{ $department->department_name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-2">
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

            <div class="col-md-2">
                <select name="status" class="form-select" aria-label="Trạng thái lịch">
                    <option value="active">Lịch hiện tại</option>
                    <option value="cancelled" @selected(request('status') === 'cancelled')>Lịch đã hủy</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-primary flex-fill">
                    Lọc
                </button>

                <a href="{{ route('admin.schedules.index') }}"
                   class="btn btn-outline-secondary"
                   title="Xóa bộ lọc">
                    Đặt lại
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
                                <div class="small text-secondary">
                                    {{ $item->subject?->major?->department?->department_name ?? 'Chưa xác định khoa' }}
                                </div>

                                <small class="text-muted">
                                    {{ $item->subject?->subject_code ?? '' }}
                                </small>
                                @if ($item->starts_on)
                                    <div class="small text-secondary">{{ $item->semester }} · {{ $item->starts_on }} → {{ $item->ends_on }}</div>
                                    <div class="small text-secondary">{{ $item->total_periods }} tiết · {{ $item->sessions_count }} buổi</div>
                                @else
                                    <div class="small text-secondary">Lịch cũ · chưa có ngày bắt đầu</div>
                                @endif

                                <div>
                                    <span class="badge bg-light text-dark border">
                                        {{ $item->type === 'practice' ? 'Thực hành' : 'Lý thuyết' }}
                                    </span>
                                </div>
                            </td>

                            <td>
                                {{ \Illuminate\Support\Str::upper(trim($item->room)) }}
                                @if ($item->secondSlot)
                                    <div class="small text-secondary">{{ $days[$item->secondSlot->day_of_week] }} · Tiết {{ $item->secondSlot->start_period }}–{{ $item->secondSlot->end_period }} · {{ $item->secondSlot->room }}</div>
                                @endif
                            </td>

                            <td class="text-center">
                                @if ($item->cancelled_at)
                                    <span class="badge bg-secondary">Đã hủy</span>
                                @else
                                <div class="d-flex justify-content-center gap-1">

                                    {{-- NÚT SỬA --}}
                                    <a class="btn btn-outline-primary btn-sm" href="{{ route('admin.schedules.edit', $item) }}" aria-label="Sửa lịch {{ $item->subject?->subject_name }}">
                                        Sửa
                                    </a>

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
                                @endif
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

@endsection
