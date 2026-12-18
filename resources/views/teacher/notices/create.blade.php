@extends('teacher.layout')
@section('title', 'Thông báo')

@section('content')
    @include('shared.flash')
    <section class="card card-body">
        <h2 class="h5">Gửi thông báo cho lớp</h2>
        @if ($offerings->isEmpty())
            <p class="text-secondary mb-0">Bạn chưa có lớp học phần đã duyệt mở để gửi thông báo.</p>
        @else
            <form method="post" action="{{ route('teacher.notices.store') }}" class="d-grid gap-3">
                @csrf
                <label>Lớp học phần
                    <select name="course_offering_id" class="form-select" required>
                        <option value="">Chọn lớp học phần</option>
                        @foreach ($offerings as $offering)
                            <option value="{{ $offering->id }}" @selected(old('course_offering_id') == $offering->id)>
                                {{ $offering->subject->subject_name }} · {{ $offering->schoolClass->class_code }}
                            </option>
                        @endforeach
                    </select>
                </label>
                <label>Tiêu đề
                    <input class="form-control" name="title" maxlength="180" value="{{ old('title') }}" required>
                </label>
                <label>Nội dung
                    <textarea name="body" class="form-control" rows="5" maxlength="20000" required>{{ old('body') }}</textarea>
                </label>
                <div><button class="btn btn-primary">Gửi thông báo</button></div>
            </form>
        @endif
    </section>
@endsection
