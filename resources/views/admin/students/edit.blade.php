@extends('admin.layouts.app')

@section('title', 'Sửa thông tin sinh viên')
@section('page-title', 'Chỉnh sửa sinh viên')

@section('content')

<div class="container-fluid">

    <div class="card shadow-sm border-0">
        <div class="card-header bg-white py-3">
            <h5 class="mb-0 fw-bold">
                <i class="bi bi-pencil-square me-2"></i>
                Chỉnh sửa thông tin sinh viên
            </h5>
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

            <form action="{{ url('/admin/students/' . $student->id) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="row">

                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold">Họ và tên *</label>
                        <input type="text" name="name"
                            class="form-control"
                            value="{{ old('name', $student->user->name) }}"
                            required>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold">Email *</label>
                        <input type="email" name="email"
                            class="form-control"
                            value="{{ old('email', $student->user->email) }}"
                            required>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold">Mã sinh viên *</label>
                        <input type="text" name="student_code"
                            class="form-control"
                            value="{{ old('student_code', $student->student_code) }}"
                            required>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold">Lớp *</label>
                        <select name="class_id" class="form-select" required>
                            <option value="">-- Chọn lớp --</option>

                            @foreach ($classes as $class)
                                <option value="{{ $class->id }}"
                                    {{ old('class_id', $student->class_id) == $class->id ? 'selected' : '' }}>
                                    {{ $class->class_code }} - {{ $class->class_name }}
                                    @if ($class->major)
                                        ({{ $class->major->major_name }})
                                    @endif
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold">Số điện thoại</label>
                        <input type="text" name="phone"
                            class="form-control"
                            value="{{ old('phone', $student->phone) }}">
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold">Giới tính</label>
                        <select name="gender" class="form-select">
                            <option value="">-- Chọn giới tính --</option>
                            <option value="Nam" {{ old('gender', $student->gender) == 'Nam' ? 'selected' : '' }}>Nam</option>
                            <option value="Nữ" {{ old('gender', $student->gender) == 'Nữ' ? 'selected' : '' }}>Nữ</option>
                            <option value="Khác" {{ old('gender', $student->gender) == 'Khác' ? 'selected' : '' }}>Khác</option>
                        </select>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label" for="student-cohort">Niên khóa</label>
                        <input class="form-control" id="student-cohort" name="cohort" maxlength="9"
                            placeholder="VD: 2026-2030" value="{{ old('cohort', $student->cohort) }}">
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold">Ngày sinh</label>
                        <input type="date" name="date_of_birth"
                            class="form-control"
                            value="{{ old('date_of_birth', $student->date_of_birth) }}">
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold">Địa chỉ</label>
                        <input type="text" name="address"
                            class="form-control"
                            value="{{ old('address', $student->address) }}">
                    </div>

                </div>

                <hr>

                <div class="d-flex justify-content-end gap-2">
                    <a href="{{ url('/admin/students') }}"
                        class="btn btn-secondary">
                        <i class="bi bi-arrow-left me-1"></i>
                        Quay lại
                    </a>

                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save me-1"></i>
                        Lưu thay đổi
                    </button>
                </div>

            </form>

        </div>
    </div>

</div>

@endsection
