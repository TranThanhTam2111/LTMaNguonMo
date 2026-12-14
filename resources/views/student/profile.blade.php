@extends('student.layout')
@section('title', 'Thông tin cá nhân')

@section('content')
    <section class="panel personal-profile-summary">
        @include('shared.profile-photo')
        <dl class="details">
            <div><dt>Mã sinh viên</dt><dd>{{ $student->student_code }}</dd></div>
            <div><dt>Lớp</dt><dd>{{ $student->schoolClass->class_name }}</dd></div>
            <div><dt>Ngành</dt><dd>{{ $student->schoolClass->major?->major_name ?? 'Chưa có thông tin' }}</dd></div>
            <div><dt>Niên khóa</dt><dd>{{ $student->cohort ?: 'Chưa có thông tin' }}</dd></div>
            <div><dt>Email đăng nhập</dt><dd>{{ auth()->user()->email }}</dd></div>
        </dl>
    </section>

    <form class="panel form-grid" action="{{ route('student.profile.update') }}" method="post" enctype="multipart/form-data">
        @csrf
        @method('PATCH')
        @include('shared.profile-fields', ['profile' => $student, 'bootstrap' => false])
        <div class="full"><button class="button" type="submit">Lưu thay đổi</button></div>
    </form>
@endsection
