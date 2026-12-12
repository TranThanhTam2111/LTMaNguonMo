@extends('student.layout')
@section('title', 'Thông tin cá nhân')

@section('content')
    <section class="panel">
        <dl class="details">
            <div><dt>Mã sinh viên</dt><dd>{{ $student->student_code }}</dd></div>
            <div><dt>Lớp</dt><dd>{{ $student->schoolClass->class_name }}</dd></div>
            <div><dt>Ngành</dt><dd>{{ $student->schoolClass->major?->major_name ?? 'Chưa có thông tin' }}</dd></div>
            <div><dt>Email đăng nhập</dt><dd>{{ auth()->user()->email }}</dd></div>
        </dl>
    </section>

    <form class="panel form-grid" action="{{ route('student.profile.update') }}" method="post">
        @csrf
        @method('PATCH')
        <label>Họ và tên
            <input name="name" value="{{ old('name', auth()->user()->name) }}" maxlength="255" autocomplete="name" required>
        </label>
        <label>Số điện thoại
            <input type="tel" name="phone" value="{{ old('phone', $student->phone) }}" maxlength="15" autocomplete="tel">
        </label>
        <label>Ngày sinh
            <input type="date" name="date_of_birth" value="{{ old('date_of_birth', $student->date_of_birth) }}" max="{{ now()->toDateString() }}">
        </label>
        <label>Giới tính
            <select name="gender">
                <option value="">Chưa chọn</option>
                @foreach (['Nam', 'Nữ', 'Khác'] as $gender)
                    <option value="{{ $gender }}" @selected(old('gender', $student->gender) === $gender)>{{ $gender }}</option>
                @endforeach
            </select>
        </label>
        <label class="full">Địa chỉ
            <input name="address" value="{{ old('address', $student->address) }}" maxlength="255" autocomplete="street-address">
        </label>
        <div class="full"><button class="button" type="submit">Lưu thay đổi</button></div>
    </form>
@endsection
