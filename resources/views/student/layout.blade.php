@extends('layouts.portal', [
    'portalName' => 'Cổng sinh viên',
    'portalHome' => route('student.dashboard'),
    'usesBootstrap' => false,
])

@section('portal-navigation')
    @php
        $links = [
            'dashboard' => 'Tổng quan',
            'profile' => 'Thông tin cá nhân',
            'courses' => 'Đăng ký môn học',
            'enrollments' => 'Môn học của tôi',
            'timetable' => 'Thời khóa biểu',
            'attendance' => 'Điểm danh',
            'grades' => 'Kết quả học tập',
            'notices' => 'Thông báo',
            'password' => 'Đổi mật khẩu',
        ];
    @endphp
    @foreach ($links as $key => $label)
        @continue(! auth()->user()->student && ! in_array($key, ['dashboard', 'password'], true))
        @php($current = request()->routeIs('student.'.$key, 'student.'.$key.'.*'))
        <a href="{{ route('student.'.$key) }}" @if($current) aria-current="page" @endif>{{ $label }}</a>
    @endforeach
@endsection

@section('portal-feedback')
    @if (session('status'))
        <p class="message" role="status">{{ session('status') }}</p>
    @endif
    @if ($errors->any())
        <ul class="message error" role="alert">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif
@endsection
