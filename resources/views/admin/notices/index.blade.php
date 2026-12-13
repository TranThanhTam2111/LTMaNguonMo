@extends('admin.layouts.app')
@section('title', 'Quản lý thông báo')
@section('page-title', 'QUẢN LÝ THÔNG BÁO')

@section('content')
    @include('shared.flash')
    <div class="mb-3"><a class="btn btn-primary" href="{{ route('admin.notices.create') }}">Tạo thông báo</a></div>
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light"><tr><th>Tiêu đề</th><th>Người nhận</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
                <tbody>
                    @forelse ($notices as $notice)
                        <tr>
                            <td>{{ $notice->title }}</td>
                            <td>{{ $notice->student?->student_code ?? $notice->schoolClass?->class_code ?? 'Tất cả sinh viên' }}</td>
                            <td>{{ $notice->published_at ? 'Đã công bố '.$notice->published_at->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') : 'Bản nháp' }}</td>
                            <td class="text-nowrap">
                                <a class="btn btn-outline-primary btn-sm" href="{{ route('admin.notices.edit', $notice) }}">Sửa</a>
                                <form class="d-inline" method="post" action="{{ route('admin.notices.destroy', $notice) }}" onsubmit="return confirm('Xóa thông báo này?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-outline-danger btn-sm">Xóa</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-secondary py-3">Chưa có thông báo.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-3">{{ $notices->links('pagination::bootstrap-5') }}</div>
@endsection
