@extends('student.layout')
@section('title', 'Tổng quan')

@section('content')
    @if ($student)
        <a class="intro" href="{{ route('student.profile') }}" aria-label="Xem thông tin cá nhân">
            <h2>Xin chào, {{ auth()->user()->name }}</h2>
            <p>{{ $student->student_code }} · {{ $student->schoolClass->class_code }} · {{ $student->schoolClass->class_name }}</p>
            @if ($student->schoolClass->major)
                <p>{{ $student->schoolClass->major->major_name }}</p>
            @endif
        </a>
    @else
        <section class="intro">
            <h2>Xin chào, {{ auth()->user()->name }}</h2>
            <p>Tài khoản chưa có hồ sơ sinh viên. Vui lòng liên hệ quản trị viên để được liên kết hồ sơ.</p>
        </section>
    @endif

    @if ($student)
        <section class="panel">
            <div class="section-top">
                <h2>Thông báo gần đây</h2>
                <a href="{{ route('student.notices') }}">Xem tất cả</a>
            </div>
            @forelse ($notices as $notice)
                <div class="notice-row">
                    <a href="{{ route('student.notices.show', $notice) }}">@include('student.notice-title')</a>
                    <time datetime="{{ $notice->published_at->toDateString() }}">{{ $notice->published_at->format('d/m/Y') }}</time>
                </div>
            @empty
                <p class="muted">Bạn chưa có thông báo mới.</p>
            @endforelse
        </section>
        <div class="metrics">
            <a class="panel metric" href="{{ route('student.enrollments') }}">
                <span>Môn đã đăng ký</span><strong>{{ $enrollmentCount }}</strong>
            </a>
            <a class="panel metric" href="{{ route('student.timetable') }}">
                <span>Buổi học của tôi tuần này</span><strong>{{ $weeklySessions }}</strong>
            </a>
        </div>
    @endif
@endsection
