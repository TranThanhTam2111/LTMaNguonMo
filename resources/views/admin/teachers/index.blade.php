@extends('admin.layouts.app')

@section('title', 'Quản lý giảng viên')
@section('page-title', 'QUẢN LÝ GIẢNG VIÊN')

@section('content')
<div class="card shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h6 class="mb-0 fw-bold">Danh sách giảng viên</h6>
        <div class="d-flex gap-2">
            <a class="btn btn-outline-secondary" href="{{ route('admin.teachers.index', $archived ? [] : ['archived' => 1]) }}">
                {{ $archived ? 'Danh sách hiện tại' : 'Đã xóa' }}
            </a>
            @unless ($archived)
        <a href="{{ url('/admin/teachers/create') }}" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-lg"></i> Thêm giảng viên
        </a>
            @endunless
        </div>
    </div>

    <div class="card-body">

        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        @if (session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Tìm kiếm và lọc --}}
        <form action="{{ url('/admin/teachers') }}" method="GET" class="row g-2 mb-3">
            @if ($archived)
                <input type="hidden" name="archived" value="1">
            @endif
            <div class="col-md-5">
                <input
                    type="text"
                    name="keyword"
                    class="form-control"
                    placeholder="Tìm mã GV, họ tên hoặc email..."
                    value="{{ request('keyword') }}"
                >
            </div>

            <div class="col-md-4">
                <select name="department_id" class="form-select">
                    <option value="">-- Tất cả khoa --</option>
                    @foreach ($departments as $department)
                        <option value="{{ $department->id }}"
                            {{ request('department_id') == $department->id ? 'selected' : '' }}>
                            {{ $department->department_name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-3">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-search"></i> Tìm kiếm
                </button>
                <a href="{{ route('admin.teachers.index', $archived ? ['archived' => 1] : []) }}" class="btn btn-secondary">
                    Làm mới
                </a>
            </div>
        </form>

        {{-- Bảng giảng viên --}}
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th width="90">Mã GV</th>
                        <th>Họ và tên</th>
                        <th>Khoa</th>
                        <th>Email</th>
                        <th>Số điện thoại</th>
                        <th width="160" class="text-center">Thao tác</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($teachers as $teacher)
                        <tr>
                            <td>
                                <span class="badge bg-secondary">
                                    {{ $teacher->teacher_code }}
                                </span>
                            </td>

                            <td class="fw-medium">
                                {{ $teacher->user->name ?? 'Chưa có tài khoản' }}
                            </td>

                            <td>
                                {{ $teacher->department->department_name ?? '-' }}
                            </td>

                            <td>{{ $teacher->user->email ?? '-' }}</td>

                            <td>{{ $teacher->phone ?? '-' }}</td>

                            <td class="text-center">
                                @if ($archived)
                                    <form method="post" action="{{ route('admin.teachers.restore', $teacher) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button class="btn btn-outline-primary btn-sm">Khôi phục</button>
                                    </form>
                                @else
                                <a href="{{ url('/admin/teachers/'.$teacher->id.'/edit') }}"
                                   class="btn btn-warning btn-sm">
                                    <i class="bi bi-pencil"></i> Sửa
                                </a>

                                <form action="{{ url('/admin/teachers/'.$teacher->id) }}"
                                      method="POST"
                                      class="d-inline"
                                      onsubmit="return confirm('Bạn có chắc chắn muốn xóa giảng viên này?')">
                                    @csrf
                                    @method('DELETE')

                                    <button type="submit" class="btn btn-danger btn-sm">
                                        <i class="bi bi-trash"></i> Xóa
                                    </button>
                                </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">
                                Chưa có dữ liệu giảng viên.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Phân trang --}}
        <div class="mt-3">
            {{ $teachers->links() }}
        </div>

    </div>
</div>
@endsection
