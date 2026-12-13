@extends('teacher.layout')
@section('title', 'Tổng quan')

@section('content')
    <section class="intro">
        <h2>Xin chào, {{ auth()->user()->name }}</h2>
        <p>{{ auth()->user()->email }}</p>
    </section>

    <div class="metrics">
        <a class="panel metric" href="{{ route('teacher.schedules.index') }}">
            <span>Lịch dạy và điểm danh</span>
        </a>
        <a class="panel metric" href="{{ route('teacher.grades.index') }}">
            <span>Nhập điểm theo môn và lớp</span>
        </a>
        <a class="panel metric" href="{{ route('teacher.assignments.index') }}">
            <span>Lớp và môn được phân công</span>
        </a>
    </div>
@endsection
