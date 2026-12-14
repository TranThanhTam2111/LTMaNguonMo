@extends('admin.layouts.app')
@section('title', $notice ? 'Sửa thông báo' : 'Tạo thông báo')
@section('page-title', $notice ? 'SỬA THÔNG BÁO' : 'TẠO THÔNG BÁO')

@section('content')
    @include('shared.flash')
    <form class="card card-body" method="post" action="{{ $notice ? route('admin.notices.update', $notice) : route('admin.notices.store') }}">
        @csrf
        @if ($notice)
            @method('PATCH')
        @endif
        @php($audience = old('audience', $notice?->student_id ? 'student' : ($notice?->class_id ? 'class' : 'all')))
        <div class="row g-3">
            <label class="col-12">Tiêu đề
                <input class="form-control" name="title" value="{{ old('title', $notice?->title) }}" maxlength="180" required>
            </label>
            <label class="col-12">Nội dung
                <textarea name="body" class="form-control" rows="6" maxlength="20000" required>{{ old('body', $notice?->body) }}</textarea>
            </label>
            @if ($notice?->courseOffering)
                <p class="col-12 mb-0">Lớp học phần: {{ $notice->courseOffering->subject->subject_name }} · {{ $notice->courseOffering->schoolClass->class_code }}</p>
                <input type="hidden" name="audience" value="all">
            @else
            <label class="col-md-4">Gửi đến
                <select class="form-select" name="audience" id="notice-audience">
                    <option value="all" @selected($audience === 'all')>Tất cả sinh viên</option>
                    <option value="class" @selected($audience === 'class')>Một lớp</option>
                    <option value="student" @selected($audience === 'student')>Một sinh viên</option>
                </select>
            </label>
            <label class="col-md-5" data-notice-audience="class">Lớp
                <select class="form-select" name="class_id">
                    <option value="">Chọn lớp</option>
                    @foreach ($classes as $class)
                        <option value="{{ $class->id }}" @selected((string) old('class_id', $notice?->class_id) === (string) $class->id)>{{ $class->class_code }} · {{ $class->class_name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="col-md-5" data-notice-audience="student">Mã sinh viên
                <input class="form-control" name="student_code" value="{{ old('student_code', $notice?->student?->student_code) }}" maxlength="20">
            </label>
            @endif
            <div class="col-12">
                <input type="hidden" name="published" value="0">
                <label class="form-check-label"><input class="form-check-input" type="checkbox" name="published" value="1" @checked(old('published', $notice?->published_at !== null))> Công bố cho sinh viên</label>
            </div>
        </div>
        <div class="mt-3">
            <button class="btn btn-primary">Lưu thông báo</button>
            <a class="btn btn-outline-secondary" href="{{ route('admin.notices.index') }}">Quay lại</a>
        </div>
    </form>
    <script>
        const audience = document.getElementById('notice-audience');
        function refreshAudience() {
            document.querySelectorAll('[data-notice-audience]').forEach(field => {
                field.hidden = field.dataset.noticeAudience !== audience.value;
            });
        }
        if (audience) {
            audience.addEventListener('change', refreshAudience);
            refreshAudience();
        }
    </script>
@endsection
