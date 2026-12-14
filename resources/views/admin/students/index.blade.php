@extends('admin.layouts.app')

@section('title', 'Quản lý sinh viên')
@section('page-title', 'QUẢN LÝ SINH VIÊN')

@section('content')
<div class="container-fluid">

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="mb-0">{{ $archived ? 'Sinh viên đã xóa' : 'Danh sách sinh viên' }}</h5>
        <a href="{{ route('admin.students.index', $archived ? [] : ['archived' => 1]) }}" class="btn btn-outline-secondary btn-sm">
            {{ $archived ? 'Sinh viên hiện tại' : 'Đã xóa' }}
        </a>
        <a href="{{ url('/admin/students/create') }}" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-circle"></i> Thêm sinh viên
        </a>
    </div>

    <div class="card">
        <div class="card-body">

            {{-- Tìm kiếm --}}
            <form action="{{ url('/admin/students') }}" method="GET" class="row g-2 mb-3">
                @if ($archived)
                    <input type="hidden" name="archived" value="1">
                @endif
                <div class="col-md-5">
                    <input
                        type="text"
                        name="keyword"
                        class="form-control"
                        placeholder="Nhập mã SV, họ tên, email hoặc lớp..."
                        value="{{ $keyword }}"
                    >
                </div>

                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">
                        Tìm kiếm
                    </button>
                </div>

                <div class="col-md-2">
                    <a href="{{ route('admin.students.index', $archived ? ['archived' => 1] : []) }}" class="btn btn-secondary w-100">
                        Làm mới
                    </a>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>STT</th>
                            <th>Mã SV</th>
                            <th>Họ và tên</th>
                            <th>Lớp</th>
                            <th>Ngành</th>
                            <th>Niên khóa</th>
                            <th>Email</th>
                            <th class="text-center">Thao tác</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($students as $student)
                            <tr>
                                <td>{{ $students->firstItem() + $loop->index }}</td>
                                <td>{{ $student->student_code }}</td>
                                <td>
                                    @if ($archived)
                                        {{ $student->user->name ?? $student->student_code }}
                                    @else
                                    <a href="{{ route('admin.students.show', ['student' => $student, ...request()->only(['keyword', 'page'])]) }}"
                                        class="fw-semibold link-primary">
                                        {{ $student->user->name ?? $student->student_code }}
                                    </a>
                                    @endif
                                </td>
                                <td>{{ $student->schoolClass->class_code ?? 'Chưa có' }}</td>
                                <td>{{ $student->schoolClass->major->major_name ?? 'Chưa có' }}</td>
                                <td>{{ $student->cohort ?: 'Chưa có' }}</td>
                                <td>{{ $student->user->email ?? 'Chưa có' }}</td>
                                <td>
                                    @if ($archived)
                                        <form method="post" action="{{ route('admin.students.restore', $student) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-primary btn-sm">Khôi phục</button>
                                        </form>
                                    @else
                                    <a href="{{ url('/admin/students/' . $student->id . '/edit') }}"
                                        class="btn btn-warning btn-sm">
                                    <i class="bi bi-pencil-square"></i> Sửa
                                    </a>

                                    <form action="{{ url('/admin/students/' . $student->id) }}"
      method="POST"
      class="d-inline"
      onsubmit="return confirm('Bạn có chắc chắn muốn xóa sinh viên này không?')">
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
                                <td colspan="8" class="text-center text-muted">
                                    Không tìm thấy sinh viên nào.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Phân trang --}}
            <div class="d-flex justify-content-between align-items-center mt-3">
                <div>
                    Hiển thị {{ $students->firstItem() ?? 0 }}
                    - {{ $students->lastItem() ?? 0 }}
                    trên tổng {{ $students->total() }} sinh viên
                </div>

                {{ $students->links() }}
            </div>

        </div>
    </div>

</div>
@endsection
