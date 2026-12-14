@extends('admin.layouts.app')
@section('title', 'Quản lý tài khoản')
@section('page-title', 'QUẢN LÝ TÀI KHOẢN')

@section('content')
    @include('shared.flash')
    <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
        <form class="d-flex gap-2" action="{{ route('admin.accounts.index') }}">
            <input class="form-control" name="keyword" value="{{ $keyword }}" placeholder="Họ tên, tên đăng nhập, email" aria-label="Tìm tài khoản">
            <select class="form-select" name="role_id" aria-label="Vai trò">
                <option value="">Tất cả vai trò</option>
                @foreach ($roles as $role)
                    <option value="{{ $role->id }}" @selected((string) $roleId === (string) $role->id)>{{ $role->name }}</option>
                @endforeach
            </select>
            <button class="btn btn-outline-primary text-nowrap">Tìm</button>
            <a class="btn btn-outline-secondary text-nowrap" href="{{ route('admin.accounts.index') }}" title="Xóa bộ lọc">Đặt lại</a>
        </form>
        <a class="btn btn-primary" href="{{ route('admin.accounts.create') }}">Tạo tài khoản</a>
    </div>
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light"><tr><th>Họ tên</th><th>Email</th><th>Tên đăng nhập</th><th>Vai trò</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
                <tbody>
                    @forelse ($accounts as $account)
                        <tr>
                            <td>{{ $account->name }}</td><td>{{ $account->email }}</td>
                            <td>{{ $account->username ?? '—' }}</td><td>{{ $account->role?->name ?? 'Chưa phân quyền' }}</td>
                            <td>{{ $account->is_active ? 'Đang hoạt động' : 'Đã khóa' }}</td>
                            <td class="text-nowrap">
                                <a class="btn btn-outline-primary btn-sm" href="{{ route('admin.accounts.edit', $account) }}">Sửa</a>
                                @unless ($account->is(auth()->user()))
                                    <form class="d-inline" method="post" action="{{ route('admin.accounts.status', $account) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button class="btn btn-outline-secondary btn-sm" name="is_active" value="{{ $account->is_active ? '0' : '1' }}">
                                            {{ $account->is_active ? 'Khóa' : 'Mở khóa' }}
                                        </button>
                                    </form>
                                @endunless
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-secondary py-3">Không tìm thấy tài khoản.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-3">{{ $accounts->links('pagination::bootstrap-5') }}</div>
@endsection
