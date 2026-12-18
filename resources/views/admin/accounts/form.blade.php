@extends('admin.layouts.app')
@section('title', $account ? 'Sửa tài khoản' : 'Tạo tài khoản')
@section('page-title', $account ? 'SỬA TÀI KHOẢN' : 'TẠO TÀI KHOẢN')

@section('content')
    @include('shared.flash')
    <form class="card card-body" method="post" action="{{ $account ? route('admin.accounts.update', $account) : route('admin.accounts.store') }}">
        @csrf
        @if ($account)
            @method('PATCH')
        @endif
        <div class="row g-3">
            <label class="col-md-6">Họ và tên
                <input class="form-control" name="name" value="{{ old('name', $account?->name) }}" maxlength="255" required>
            </label>
            <label class="col-md-6">Email
                <input type="email" class="form-control" name="email" value="{{ old('email', $account?->email) }}" maxlength="255" required>
            </label>
            <label class="col-md-6">Tên đăng nhập
                <input class="form-control" name="username" value="{{ old('username', $account?->username) }}" maxlength="50" autocomplete="off">
                <small class="text-secondary">Có thể để trống nếu đăng nhập bằng email.</small>
            </label>
            <label class="col-md-6">Vai trò
                <select class="form-select" name="role_id" id="account-role" required>
                    <option value="">Chọn vai trò</option>
                    @foreach ($roles as $role)
                        <option value="{{ $role->id }}" data-role="{{ $role->name }}" @selected((string) old('role_id', $account?->role_id) === (string) $role->id)>{{ $role->name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="col-md-6">{{ $account ? 'Mật khẩu mới (tùy chọn)' : 'Mật khẩu' }}
                <input type="password" class="form-control" name="password" minlength="8" maxlength="72" autocomplete="new-password" @required(! $account)>
            </label>
            <label class="col-md-6">Xác nhận mật khẩu
                <input type="password" class="form-control" name="password_confirmation" minlength="8" maxlength="72" autocomplete="new-password" @required(! $account)>
            </label>
            @unless ($account?->student)
                <label class="col-md-6" data-account-profile="Student">Mã sinh viên
                    <input class="form-control" name="student_code" value="{{ old('student_code') }}" maxlength="20">
                </label>
                <label class="col-md-6" data-account-profile="Student">Lớp
                    <select class="form-select" name="class_id">
                        <option value="">Chọn lớp</option>
                        @foreach ($classes as $class)
                            <option value="{{ $class->id }}" @selected((string) old('class_id') === (string) $class->id)>{{ $class->class_code }} · {{ $class->class_name }}</option>
                        @endforeach
                    </select>
                </label>
            @endunless
            @unless ($account?->teacher)
                <label class="col-md-6" data-account-profile="Teacher">Mã giảng viên
                    <input class="form-control" name="teacher_code" value="{{ old('teacher_code') }}"
                           pattern="{{ \App\Models\Teacher::CODE_PATTERN }}" maxlength="20" placeholder="Ví dụ: GV011">
                </label>
                <label class="col-md-6" data-account-profile="Teacher">Khoa
                    <select class="form-select" name="department_id">
                        <option value="">Chọn khoa</option>
                        @foreach ($departments as $department)
                            <option value="{{ $department->id }}" @selected((string) old('department_id') === (string) $department->id)>{{ $department->department_name }}</option>
                        @endforeach
                    </select>
                </label>
            @endunless
        </div>
        <div class="mt-3">
            <button class="btn btn-primary">Lưu tài khoản</button>
            <a class="btn btn-outline-secondary" href="{{ route('admin.accounts.index') }}">Quay lại</a>
        </div>
    </form>
    <script>
        const roleSelect = document.getElementById('account-role');
        function refreshProfile() {
            const role = roleSelect.selectedOptions[0]?.dataset.role;
            document.querySelectorAll('[data-account-profile]').forEach(field => {
                field.hidden = field.dataset.accountProfile !== role;
                field.querySelector('input, select').required = !field.hidden;
            });
        }
        roleSelect.addEventListener('change', refreshProfile);
        refreshProfile();
    </script>
@endsection
