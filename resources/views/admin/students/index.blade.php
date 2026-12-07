@extends('admin.layouts.app')

@section('title', 'Quản lý Sinh viên')
@section('page-title', 'QUẢN LÝ SINH VIÊN')

@section('content')
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h6 class="mb-0 fw-bold">DANH SÁCH SINH VIÊN</h6>
        <a href="#" class="btn btn-primary btn-sm">+ Thêm sinh viên</a>
    </div>
    <div class="card-body">
        <table class="table table-bordered table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Mã SV</th>
                    <th>Họ và tên</th>
                    <th>Lớp</th>
                    <th>Email</th>
                    <th width="140" class="text-center">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>SV001</td>
                    <td>Nguyễn Văn An</td>
                    <td>CNTT01</td>
                    <td>an.nv@example.com</td>
                    <td class="text-center">
                        <button class="btn btn-warning btn-sm">Sửa</button>
                        <button class="btn btn-danger btn-sm">Xóa</button>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
@endsection