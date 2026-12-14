@extends('teacher.layout')
@section('title', 'Thông tin cá nhân')

@section('content')
    @include('shared.flash')
    @if ($teacher === null)
        <p class="alert alert-light border">Tài khoản chưa được liên kết với hồ sơ giảng viên.</p>
    @else
        <section class="panel personal-profile-summary">
            @include('shared.profile-photo')
            <dl class="row g-3 mb-0 flex-grow-1">
            <div class="col-sm-4"><dt>Mã giảng viên</dt><dd class="mb-0">{{ $teacher->teacher_code }}</dd></div>
            <div class="col-sm-4"><dt>Khoa</dt><dd class="mb-0">{{ $teacher->department?->department_name ?? 'Chưa có thông tin' }}</dd></div>
            <div class="col-sm-4"><dt>Email đăng nhập</dt><dd class="mb-0 text-break">{{ auth()->user()->email }}</dd></div>
            </dl>
        </section>

        <form class="panel" action="{{ route('teacher.profile.update') }}" method="post" enctype="multipart/form-data">
            @csrf
            @method('PATCH')
            <div class="row g-3">
                @include('shared.profile-fields', ['profile' => $teacher, 'bootstrap' => true])
                <div class="col-12"><button class="btn btn-primary" type="submit">Lưu thay đổi</button></div>
            </div>
        </form>
    @endif
@endsection
