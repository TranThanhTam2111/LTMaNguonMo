@extends('layouts.portal', [
    'portalName' => 'Cổng quản trị',
    'portalHome' => url('/admin'),
    'usesBootstrap' => true,
])

@section('portal-navigation')
    @foreach ([
        [url('/admin'), request()->is('admin'), 'Tổng quan'],
        [url('/admin/schedules'), request()->is('admin/schedules', 'admin/schedules/*'), 'Tạo lịch giảng viên'],
        [url('/admin/teachers'), request()->is('admin/teachers', 'admin/teachers/*'), 'Quản lý giảng viên'],
        [url('/admin/students'), request()->is('admin/students', 'admin/students/*'), 'Quản lý sinh viên'],
    ] as [$href, $current, $label])
        <a href="{{ $href }}" @if($current) aria-current="page" @endif>{{ $label }}</a>
    @endforeach
    @foreach ([
        'classes' => 'Quản lý lớp học',
        'subjects' => 'Quản lý môn học',
        'enrollments' => 'Xét mở lớp học phần',
        'attendance' => 'Theo dõi điểm danh',
        'grades' => 'Quản lý điểm số',
        'notices' => 'Quản lý thông báo',
        'accounts' => 'Quản lý tài khoản',
    ] as $section => $label)
        @php($current = request()->routeIs('admin.'.$section.'.*'))
        <a href="{{ route('admin.'.$section.'.index') }}" @if($current) aria-current="page" @endif>{{ $label }}</a>
    @endforeach
@endsection
