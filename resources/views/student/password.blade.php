@extends('student.layout')
@section('title', 'Đổi mật khẩu')

@section('content')
    <form method="post" action="{{ route('student.password.update') }}" class="panel password-form">
        @csrf
        @method('PATCH')
        <label>Mật khẩu hiện tại
            <input type="password" name="current_password" autocomplete="current-password" required>
        </label>
        <label>Mật khẩu mới
            <input type="password" name="password" minlength="8" maxlength="72" autocomplete="new-password" required>
        </label>
        <label>Nhập lại mật khẩu mới
            <input type="password" name="password_confirmation" minlength="8" maxlength="72" autocomplete="new-password" required>
        </label>
        <div><button class="button" type="submit">Đổi mật khẩu</button></div>
    </form>
@endsection
