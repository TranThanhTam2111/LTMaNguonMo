@extends('admin.layouts.app')

@section('title', 'Quản lý Giảng viên')
@section('page-title', 'QUẢN LÝ GIẢNG VIÊN')

@section('content')
@php
    $departments = [
        1 => 'Công nghệ thông tin',
        2 => 'Kinh tế & Quản trị',
        3 => 'Ngoại ngữ',
    ];

    $teachers = [
        [
            'id' => 1,
            'code' => 'GV001',
            'name' => 'ThS. Nguyễn Minh Tâm',
            'department_id' => 1,
            'email' => 'tam.nm@huit.edu.vn',
            'phone' => '0901234567',
            'degree' => 'Thạc sĩ',
        ],
        [
            'id' => 2,
            'code' => 'GV002',
            'name' => 'TS. Trần Thu Hà',
            'department_id' => 1,
            'email' => 'ha.tt@huit.edu.vn',
            'phone' => '0912345678',
            'degree' => 'Tiến sĩ',
        ],
        [
            'id' => 3,
            'code' => 'GV003',
            'name' => 'ThS. Lê Hoàng Nam',
            'department_id' => 2,
            'email' => 'nam.lh@huit.edu.vn',
            'phone' => '0923456789',
            'degree' => 'Thạc sĩ',
        ],
    ];
@endphp

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h6 class="mb-0 fw-bold text-primary">
            <i class="bi bi-person-badge"></i> DANH SÁCH GIẢNG VIÊN
        </h6>
        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addTeacherModal">
            <i class="bi bi-plus-lg"></i> Thêm giảng viên
        </button>
    </div>

    <div class="card-body">
        <!-- Thanh lọc & tìm kiếm -->
        <div class="row g-2 mb-3">
            <div class="col-md-5">
                <input type="text" class="form-control" placeholder="Tìm theo mã GV, họ tên hoặc email...">
            </div>
            <div class="col-md-4">
                <select class="form-select">
                    <option value="">-- Tất cả Khoa --</option>
                    @foreach ($departments as $deptId => $deptName)
                        <option value="{{ $deptId }}">{{ $deptName }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th width="90">Mã GV</th>
                        <th>Họ và tên</th>
                        <th width="120">Học vị</th>
                        <th>Khoa</th>
                        <th>Email</th>
                        <th width="130">Số điện thoại</th>
                        <th width="140" class="text-center">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($teachers as $teacher)
                        <tr>
                            <td><span class="badge bg-secondary">{{ $teacher['code'] }}</span></td>
                            <td class="fw-medium">{{ $teacher['name'] }}</td>
                            <td>{{ $teacher['degree'] }}</td>
                            <td>{{ $departments[$teacher['department_id']] ?? '-' }}</td>
                            <td>{{ $teacher['email'] }}</td>
                            <td>{{ $teacher['phone'] }}</td>
                            <td class="text-center">
                                <button type="button" class="btn btn-warning btn-sm" title="Sửa">
                                    <i class="bi bi-pencil"></i> Sửa
                                </button>
                                <button type="button" class="btn btn-danger btn-sm" title="Xóa">
                                    <i class="bi bi-trash"></i> Xóa
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">
                                Chưa có dữ liệu giảng viên.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal thêm giảng viên -->
<div class="modal fade" id="addTeacherModal" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" action="/admin/teachers" method="POST">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Thêm giảng viên mới</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-2 mb-3">
                    <div class="col-md-5">
                        <label class="form-label">Mã GV</label>
                        <input type="text" name="teacher_code" class="form-control" placeholder="VD: GV004" required>
                    </div>
                    <div class="col-md-7">
                        <label class="form-label">Học vị</label>
                        <select name="degree" class="form-select">
                            <option value="Cử nhân">Cử nhân</option>
                            <option value="Thạc sĩ" selected>Thạc sĩ</option>
                            <option value="Tiến sĩ">Tiến sĩ</option>
                            <option value="PGS. TS">PGS. TS</option>
                        </select>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">Họ và tên</label>
                    <input type="text" name="full_name" class="form-control" placeholder="Nhập họ tên giảng viên" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Khoa</label>
                    <select name="department_id" class="form-select" required>
                        <option value="">-- Chọn Khoa --</option>
                        @foreach ($departments as $deptId => $deptName)
                            <option value="{{ $deptId }}">{{ $deptName }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="row g-2">
                    <div class="col-md-6">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" placeholder="gv@example.com">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Số điện thoại</label>
                        <input type="text" name="phone" class="form-control" placeholder="09xxxxxxxx">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                <button type="submit" class="btn btn-primary">Lưu giảng viên</button>
            </div>
        </form>
    </div>
</div>
@endsection