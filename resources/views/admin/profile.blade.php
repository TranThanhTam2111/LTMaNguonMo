@extends('admin.layouts.app')
@section('title', 'Thông tin cá nhân')

@section('content')
    @php($admin = auth()->user())
    @include('shared.flash')

    <section class="panel personal-profile-summary">
        @include('shared.profile-photo')
        <dl class="row g-3 mb-0 flex-grow-1">
            <div class="col-sm-4">
                <dt>Email đăng nhập</dt>
                <dd class="mb-0 text-break">{{ $admin->email }}</dd>
            </div>
            <div class="col-sm-4">
                <dt>Tên đăng nhập</dt>
                <dd class="mb-0">{{ $admin->username ?: 'Chưa có' }}</dd>
            </div>
            <div class="col-sm-4">
                <dt>Vai trò</dt>
                <dd class="mb-0">Quản trị viên</dd>
            </div>
        </dl>
    </section>

    <form class="panel" action="{{ route('admin.profile.update') }}" method="post" enctype="multipart/form-data">
        @csrf
        @method('PATCH')
        <div class="row g-3">
            @include('shared.profile-fields', ['profile' => $admin, 'bootstrap' => true])
            <div class="col-12"><button class="btn btn-primary" type="submit">Lưu thay đổi</button></div>
        </div>
    </form>
@endsection
