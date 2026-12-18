@extends('layouts.portal', [
    'portalName' => 'Cổng quản trị',
    'portalHome' => url('/admin'),
    'usesBootstrap' => true,
    'navigationClass' => 'portal-navigation-admin',
])

@section('portal-navigation')
    <a href="{{ url('/admin') }}" @if(request()->is('admin')) aria-current="page" @endif>Tổng quan</a>

    @php
        $groups = [
            'Lịch và học phần' => [
                ['Duyệt lịch dạy bù', route('admin.makeup.index'), request()->routeIs('admin.makeup.*')],
                ['Tạo lịch giảng viên', route('admin.schedules.index'), request()->routeIs('admin.schedules.*', 'admin.records.grades.deadline*')],
                ['Xét mở lớp học phần', route('admin.enrollments.index'), request()->routeIs('admin.enrollments.*')],
            ],
            'Đào tạo' => [
                ['Giảng viên', url('/admin/teachers'), request()->is('admin/teachers', 'admin/teachers/*')],
                ['Sinh viên', url('/admin/students'), request()->is('admin/students', 'admin/students/*')],
                ['Lớp học', route('admin.classes.index'), request()->routeIs('admin.classes.*')],
                ['Môn học', route('admin.subjects.index'), request()->routeIs('admin.subjects.*')],
            ],
            'Theo dõi học tập' => [
                ['Điểm danh', route('admin.attendance.index'), request()->routeIs('admin.attendance.*')],
                ['Điểm số', route('admin.grades.index'), request()->routeIs('admin.grades.*')],
            ],
            'Hệ thống' => [
                ['Thông tin cá nhân', route('admin.profile'), request()->routeIs('admin.profile')],
                ['Thông báo', route('admin.notices.index'), request()->routeIs('admin.notices.*')],
                ['Tài khoản', route('admin.accounts.index'), request()->routeIs('admin.accounts.*')],
            ],
        ];
    @endphp

    @foreach ($groups as $name => $links)
        <details class="portal-navigation-group" name="admin-navigation" @if(in_array(true, array_column($links, 2), true)) open @endif>
            <summary>{{ $name }}</summary>
            <div class="portal-navigation-items">
                @foreach ($links as [$label, $href, $current])
                    <a href="{{ $href }}" @if($current) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </div>
        </details>
    @endforeach
@endsection
