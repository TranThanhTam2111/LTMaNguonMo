@extends('admin.layouts.app')
@section('title', 'Quản lý lớp học')
@section('page-title', 'QUẢN LÝ LỚP HỌC')

@section('content')
    @include('shared.flash')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <form class="d-flex gap-2" action="{{ route('admin.classes.index') }}">
            @if ($archived)
                <input type="hidden" name="archived" value="1">
            @endif
            <input class="form-control" name="keyword" value="{{ $keyword }}" placeholder="Mã hoặc tên lớp" aria-label="Tìm lớp học">
            <button class="btn btn-outline-primary text-nowrap">Tìm</button>
            <a class="btn btn-outline-secondary text-nowrap" href="{{ route('admin.classes.index', $archived ? ['archived' => 1] : []) }}" title="Xóa bộ lọc">Đặt lại</a>
        </form>
        <div class="d-flex gap-2">
            <a class="btn btn-outline-secondary" href="{{ route('admin.classes.index', $archived ? [] : ['archived' => 1]) }}">
                {{ $archived ? 'Danh sách hiện tại' : 'Đã xóa' }}
            </a>
            @unless ($archived)
        <a class="btn btn-primary" href="{{ route('admin.classes.create') }}">Thêm lớp</a>
            @endunless
        </div>
    </div>
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr><th>Mã lớp</th><th>Tên lớp</th><th>Khoa</th><th>Ngành</th><th>Niên khóa</th><th>Sinh viên</th><th>Thao tác</th></tr>
                </thead>
                <tbody>
                    @forelse ($classes as $class)
                        <tr>
                            <td>{{ $class->class_code }}</td><td>{{ $class->class_name }}</td>
                            <td>{{ $class->department->department_name }}</td><td>{{ $class->major?->major_name ?? '—' }}</td>
                            <td>{{ $class->school_year ?? '—' }}</td><td>{{ $class->students_count }}</td>
                            <td class="text-nowrap">
                                @if ($archived)
                                    <form method="post" action="{{ route('admin.classes.restore', $class) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button class="btn btn-outline-primary btn-sm">Khôi phục</button>
                                    </form>
                                @else
                                <a class="btn btn-outline-primary btn-sm" href="{{ route('admin.classes.edit', $class) }}">Sửa</a>
                                <form class="d-inline" method="post" action="{{ route('admin.classes.destroy', $class) }}" onsubmit="return confirm('Xóa lớp học này?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-outline-danger btn-sm">Xóa</button>
                                </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-secondary py-3">Không tìm thấy lớp học.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-3">{{ $classes->links('pagination::bootstrap-5') }}</div>
@endsection
