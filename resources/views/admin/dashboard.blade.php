@extends('admin.layouts.app')
@section('title', 'Tổng quan')

@section('content')
    <a class="intro" href="{{ route('admin.profile') }}" aria-label="Xem thông tin cá nhân">
        <h2>Xin chào, {{ auth()->user()->name }}</h2>
        <p>Tổng quan hệ thống quản lý sinh viên</p>
    </a>

    <div class="metrics">
        <a class="panel metric" href="{{ url('/admin/students') }}">
            <span>Sinh viên</span><strong>{{ number_format($studentCount ?? 0) }}</strong>
        </a>
        <a class="panel metric" href="{{ route('admin.classes.index') }}">
            <span>Lớp học</span><strong>{{ number_format($classCount ?? 0) }}</strong>
        </a>
        <div class="panel metric">
            <span>Khoa</span><strong>{{ number_format($departmentCount ?? 0) }}</strong>
        </div>
    </div>
@endsection
