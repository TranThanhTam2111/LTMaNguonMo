@extends('admin.layouts.app')

@section('title', 'Tổng quan Admin')
@section('page-title', 'TỔNG QUAN HỆ THỐNG')

@section('content')
<div class="row g-4">
    <div class="col-md-4">
        <div class="card border-0 shadow-sm border-start border-primary border-4">
            <div class="card-body">
                <div class="text-muted small fw-bold">SINH VIÊN</div>
                <div class="fs-3 fw-bold text-primary">{{ number_format($studentCount ?? 0) }}</div>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card border-0 shadow-sm border-start border-success border-4">
            <div class="card-body">
                <div class="text-muted small fw-bold">LỚP HỌC</div>
                <div class="fs-3 fw-bold text-success">{{ number_format($classCount ?? 0) }}</div>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card border-0 shadow-sm border-start border-info border-4">
            <div class="card-body">
                <div class="text-muted small fw-bold">KHOA</div>
                <div class="fs-3 fw-bold text-info">{{ number_format($departmentCount ?? 0) }}</div>
            </div>
        </div>
    </div>
</div>
@endsection