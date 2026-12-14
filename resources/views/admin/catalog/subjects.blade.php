@extends('admin.layouts.app')
@section('title', 'Quản lý môn học')
@section('page-title', 'QUẢN LÝ MÔN HỌC')

@section('content')
    @include('shared.flash')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <form class="d-flex gap-2" action="{{ route('admin.subjects.index') }}">
            @if ($archived)
                <input type="hidden" name="archived" value="1">
            @endif
            <input class="form-control" name="keyword" value="{{ $keyword }}" placeholder="Mã hoặc tên môn" aria-label="Tìm môn học">
            <button class="btn btn-outline-primary text-nowrap">Tìm</button>
            <a class="btn btn-outline-secondary text-nowrap" href="{{ route('admin.subjects.index', $archived ? ['archived' => 1] : []) }}" title="Xóa bộ lọc">Đặt lại</a>
        </form>
        <div class="d-flex gap-2">
            <a class="btn btn-outline-secondary" href="{{ route('admin.subjects.index', $archived ? [] : ['archived' => 1]) }}">
                {{ $archived ? 'Danh sách hiện tại' : 'Đã xóa' }}
            </a>
            @unless ($archived)
        <a class="btn btn-primary" href="{{ route('admin.subjects.create') }}">Thêm môn</a>
            @endunless
        </div>
    </div>
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr><th>Mã môn</th><th>Môn học</th><th>Ngành</th><th>Tín chỉ</th><th>Thao tác</th></tr>
                </thead>
                <tbody>
                    @forelse ($subjects as $subject)
                        <tr>
                            <td>{{ $subject->subject_code }}</td><td>{{ $subject->subject_name }}</td>
                            <td>{{ $subject->major->major_name }}</td>
                            <td>{{ $subject->credits }}</td>
                            <td class="text-nowrap">
                                @if ($archived)
                                    <form method="post" action="{{ route('admin.subjects.restore', $subject) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button class="btn btn-outline-primary btn-sm">Khôi phục</button>
                                    </form>
                                @else
                                <a class="btn btn-outline-primary btn-sm" href="{{ route('admin.subjects.edit', $subject) }}">Sửa</a>
                                <form class="d-inline" method="post" action="{{ route('admin.subjects.destroy', $subject) }}" onsubmit="return confirm('Xóa môn học này?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-outline-danger btn-sm">Xóa</button>
                                </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-secondary py-3">Không tìm thấy môn học.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-3">{{ $subjects->links('pagination::bootstrap-5') }}</div>
@endsection
