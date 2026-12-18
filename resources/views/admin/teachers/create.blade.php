@extends('admin.layouts.app')

@section('title', 'Thêm giảng viên')
@section('page-title', 'THÊM GIẢNG VIÊN')

@section('content')
<div class="card shadow-sm">
    <div class="card-header bg-white">
        <h6 class="mb-0 fw-bold">Thông tin giảng viên mới</h6>
    </div>

    <div class="card-body">

        @if ($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ url('/admin/teachers') }}" method="POST">
            @csrf

            <div class="row g-3">

                <div class="col-md-6">
                    <label class="form-label">Mã giảng viên *</label>
                    <input type="text" name="teacher_code"
                           class="form-control"
                           value="{{ old('teacher_code') }}"
                           pattern="{{ \App\Models\Teacher::CODE_PATTERN }}" maxlength="20"
                           placeholder="Ví dụ: GV011" required>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Họ và tên *</label>
                    <input type="text" name="name"
                           class="form-control"
                           value="{{ old('name') }}"
                           placeholder="Nhập họ và tên" required>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Email *</label>
                    <input type="email" name="email"
                           class="form-control"
                           value="{{ old('email') }}"
                           placeholder="gv@example.com" required>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Mật khẩu *</label>
                    <input type="password" name="password"
                           class="form-control"
                           placeholder="Tối thiểu 8 ký tự" required>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Khoa *</label>
                    <select name="department_id" class="form-select" required>
                        <option value="">-- Chọn khoa --</option>
                        @foreach ($departments as $department)
                            <option value="{{ $department->id }}"
                                {{ old('department_id') == $department->id ? 'selected' : '' }}>
                                {{ $department->department_name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Số điện thoại</label>
                    <input type="text" name="phone"
                           class="form-control"
                           value="{{ old('phone') }}"
                           placeholder="09xxxxxxxx">
                </div>

                <div class="col-md-6">
                    <label class="form-label">Giới tính</label>
                    <select name="gender" class="form-select">
                        <option value="">-- Chọn giới tính --</option>
                        <option value="Nam" {{ old('gender') == 'Nam' ? 'selected' : '' }}>Nam</option>
                        <option value="Nữ" {{ old('gender') == 'Nữ' ? 'selected' : '' }}>Nữ</option>
                        <option value="Khác" {{ old('gender') == 'Khác' ? 'selected' : '' }}>Khác</option>
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Ngày sinh</label>
                    <input type="date" name="date_of_birth"
                           class="form-control"
                           value="{{ old('date_of_birth') }}">
                </div>

                <div class="col-12">
                    <label class="form-label">Địa chỉ</label>
                    <input type="text" name="address"
                           class="form-control"
                           value="{{ old('address') }}"
                           placeholder="Nhập địa chỉ">
                </div>

            </div>

            <div class="mt-4">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-save"></i> Lưu giảng viên
                </button>

                <a href="{{ url('/admin/teachers') }}" class="btn btn-secondary">
                    Quay lại
                </a>
            </div>
        </form>
    </div>
</div>
@endsection
