@extends('admin.layouts.app')

@section('title', 'Tổng quan Giảng viên')
@section('page-title', 'TỔNG QUAN GIẢNG VIÊN')

@section('content')
<div class="row g-4">

    <div class="col-md-4">
        <div class="card border-0 shadow-sm border-start border-primary border-4">
            <div class="card-body">
                <div class="text-muted small fw-bold">SINH VIÊN</div>
                <div class="fs-3 fw-bold text-primary">
                    {{ number_format($studentCount ?? 0) }}
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card border-0 shadow-sm border-start border-success border-4">
            <div class="card-body">
                <div class="text-muted small fw-bold">LỚP HỌC</div>
                <div class="fs-3 fw-bold text-success">
                    {{ number_format($classCount ?? 0) }}
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card border-0 shadow-sm border-start border-info border-4">
            <div class="card-body">
                <div class="text-muted small fw-bold">KHOA</div>
                <div class="fs-3 fw-bold text-info">
                    {{ number_format($departmentCount ?? 0) }}
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <h5 class="card-title text-primary fw-bold">
                    Lịch giảng dạy
                </h5>
                <p class="text-muted">
                    Xem lịch dạy, lớp học, môn học và phòng học được phân công.
                </p>
                <a href="{{ url('/teacher/schedules') }}" class="btn btn-primary">
                    Xem lịch giảng dạy
                </a>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <h5 class="card-title text-success fw-bold">
                    Quản lý điểm
                </h5>
                <p class="text-muted">
                    Xem danh sách sinh viên, nhập điểm và chỉnh sửa điểm theo lớp, môn học được phân công.
                </p>
                <a href="{{ route('teacher.grades.index') }}" class="btn btn-success">
                    Quản lý điểm
                </a>
            </div>
        </div>
    </div>

</div>
@endsection
