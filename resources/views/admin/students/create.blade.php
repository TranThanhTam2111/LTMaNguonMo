@extends('admin.layouts.app')

@section('title', 'Thêm sinh viên')
@section('page-title', 'THÊM SINH VIÊN')

@section('content')
<div class="container-fluid">

    <div class="card shadow-sm">
        <div class="card-header bg-white">
            <h5 class="mb-0">Thông tin sinh viên mới</h5>
        </div>

        <div class="card-body">

            @if ($errors->any())
                <div class="alert alert-danger">
                    <strong>Vui lòng kiểm tra lại thông tin:</strong>
                    <ul class="mb-0 mt-2">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ url('/admin/students') }}" method="POST">
                @csrf

                <h6 class="text-primary mb-3">1. Thông tin tài khoản</h6>

                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Họ và tên <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control"
                            value="{{ old('name') }}" placeholder="Nhập họ và tên">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Email <span class="text-danger">*</span></label>
                        <input type="email" name="email" class="form-control"
                            value="{{ old('email') }}" placeholder="example@gmail.com">
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label">Mật khẩu <span class="text-danger">*</span></label>
                    <input type="password" name="password" class="form-control"
                        placeholder="Tối thiểu 8 ký tự">
                </div>

                <hr>

                <h6 class="text-primary mb-3">2. Thông tin sinh viên</h6>

                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Mã sinh viên <span class="text-danger">*</span></label>
                        <input type="text" name="student_code" class="form-control"
                            value="{{ old('student_code') }}" placeholder="VD: SV751">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Lớp <span class="text-danger">*</span></label>
                        <select name="class_id" class="form-select">
                            <option value="">-- Chọn lớp --</option>
                            @foreach ($classes as $class)
                                <option value="{{ $class->id }}"
                                    {{ old('class_id') == $class->id ? 'selected' : '' }}>
                                    {{ $class->class_code }}
                                    - {{ $class->class_name }}
                                    ({{ $class->major->major_name ?? 'Chưa có ngành' }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-4">
                        <label class="form-label">Số điện thoại</label>
                        <input type="text" name="phone" class="form-control"
                            value="{{ old('phone') }}" placeholder="Nhập số điện thoại">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Giới tính</label>
                        <select name="gender" class="form-select">
                            <option value="">-- Chọn giới tính --</option>
                            <option value="Nam" {{ old('gender') == 'Nam' ? 'selected' : '' }}>Nam</option>
                            <option value="Nữ" {{ old('gender') == 'Nữ' ? 'selected' : '' }}>Nữ</option>
                            <option value="Khác" {{ old('gender') == 'Khác' ? 'selected' : '' }}>Khác</option>
                        </select>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label" for="student-cohort">Niên khóa</label>
                        <input class="form-control" id="student-cohort" name="cohort" maxlength="9"
                            placeholder="VD: 2026-2030" value="{{ old('cohort') }}">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Ngày sinh</label>
                        <input type="date" name="date_of_birth" class="form-control"
                            value="{{ old('date_of_birth') }}">
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label">Địa chỉ</label>
                    <input type="text" name="address" class="form-control"
                        value="{{ old('address') }}" placeholder="Nhập địa chỉ">
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save"></i> Lưu sinh viên
                    </button>

                    <a href="{{ url('/admin/students') }}" class="btn btn-secondary">
                        Quay lại
                    </a>
                </div>

            </form>
        </div>
    </div>

</div>
@endsection
