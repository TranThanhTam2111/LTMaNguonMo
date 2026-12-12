<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · Cổng sinh viên</title>
    <link rel="stylesheet" href="{{ asset('css/student-portal.css') }}">
</head>
<body>
    <header class="topbar">
        <a class="brand" href="{{ route('student.dashboard') }}">HUIT <span>Cổng sinh viên</span></a>
        <form action="{{ route('logout') }}" method="post">
            @csrf
            <button class="button outline" type="submit">Đăng xuất</button>
        </form>
    </header>

    <div class="portal">
        <nav class="navigation" aria-label="Chức năng sinh viên">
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
        </nav>

        <main id="main">
            <h1>@yield('title')</h1>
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
            @yield('content')
        </main>
    </div>
</body>
</html>
