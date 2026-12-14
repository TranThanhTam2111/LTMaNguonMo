@extends('layouts.portal', [
    'portalName' => 'Cổng giảng viên',
    'portalHome' => url('/teacher'),
    'usesBootstrap' => true,
])

@section('portal-navigation')
    @foreach ([
        [url('/teacher'), request()->is('teacher'), 'Tổng quan'],
        [route('teacher.profile'), request()->routeIs('teacher.profile*'), 'Thông tin cá nhân'],
        [route('teacher.schedules.index'), request()->routeIs('teacher.schedules.*', 'teacher.attendance.*'), 'Lịch giảng dạy'],
        [route('teacher.grades.index'), request()->routeIs('teacher.grades.*', 'teacher.records.grades*'), 'Nhập điểm'],
        [route('teacher.makeup.index'), request()->routeIs('teacher.makeup.*'), 'Xin nghỉ và dạy bù'],
        [route('teacher.notices.create'), request()->routeIs('teacher.notices.*'), 'Thông báo'],
        [route('teacher.assignments.index'), request()->routeIs('teacher.assignments.*'), 'Lớp và môn được phân công'],
    ] as [$href, $current, $label])
        <a href="{{ $href }}" @if($current) aria-current="page" @endif>{{ $label }}</a>
    @endforeach
@endsection
