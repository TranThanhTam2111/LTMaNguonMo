@extends('admin.layouts.app')

@section('title', 'Chỉnh sửa giảng viên')
@section('page-title', 'CHỈNH SỬA GIẢNG VIÊN')

@section('content')
<div class="card shadow-sm">
    <div class="card-header bg-white">
        <h6 class="mb-0 fw-bold">Cập nhật thông tin giảng viên</h6>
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

        <form action="{{ url('/admin/teachers/'.$teacher->id) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="row g-3">

                <div class="col-md-6">
                    <label class="form-label">Mã giảng viên *</label>
                    <input type="text" name="teacher_code"
                           class="form-control"
                           value="{{ old('teacher_code', $teacher->teacher_code) }}"
                           pattern="{{ \App\Models\Teacher::CODE_PATTERN }}" maxlength="20"
                           placeholder="Ví dụ: GV011" required>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Họ và tên *</label>
                    <input type="text" name="name"
                           class="form-control"
                           value="{{ old('name', $teacher->user->name ?? '') }}" required>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Email *</label>
                    <input type="email" name="email"
                           class="form-control"
                           value="{{ old('email', $teacher->user->email ?? '') }}" required>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Khoa *</label>
                    <select name="department_id" class="form-select" required>
                        @foreach ($departments as $department)
                            <option value="{{ $department->id }}"
                                {{ old('department_id', $teacher->department_id) == $department->id ? 'selected' : '' }}>
                                {{ $department->department_name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Số điện thoại</label>
                    <input type="text" name="phone"
                           class="form-control"
                           value="{{ old('phone', $teacher->phone) }}">
                </div>

                <div class="col-md-6">
                    <label class="form-label">Giới tính</label>
                    <select name="gender" class="form-select">
                        <option value="">-- Chọn giới tính --</option>
                        <option value="Nam" {{ old('gender', $teacher->gender) == 'Nam' ? 'selected' : '' }}>Nam</option>
                        <option value="Nữ" {{ old('gender', $teacher->gender) == 'Nữ' ? 'selected' : '' }}>Nữ</option>
                        <option value="Khác" {{ old('gender', $teacher->gender) == 'Khác' ? 'selected' : '' }}>Khác</option>
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Ngày sinh</label>
                    <input type="date" name="date_of_birth"
                           class="form-control"
                           value="{{ old('date_of_birth', $teacher->date_of_birth) }}">
                </div>

                <div class="col-md-6">
                    <label class="form-label">Địa chỉ</label>
                    <input type="text" name="address"
                           class="form-control"
                           value="{{ old('address', $teacher->address) }}">
                </div>

            </div>

            <div class="mt-4">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-save"></i> Cập nhật
                </button>

                <a href="{{ url('/admin/teachers') }}" class="btn btn-secondary">
                    Quay lại
                </a>
            </div>
        </form>
    </div>
</div>
@endsection
