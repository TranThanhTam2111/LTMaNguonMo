@extends('admin.layouts.app')
@section('title', $subject ? 'Sửa môn học' : 'Thêm môn học')
@section('page-title', $subject ? 'SỬA MÔN HỌC' : 'THÊM MÔN HỌC')

@section('content')
    @include('shared.flash')
    @php
        $components = $subject?->creditComponents() ?? [];
        $selectedType = old('credit_type', count($components) === 1 ? array_key_first($components) : '');
    @endphp
    <form class="card card-body" method="post" action="{{ $subject ? route('admin.subjects.update', $subject) : route('admin.subjects.store') }}">
        @csrf
        @if ($subject)
            @method('PATCH')
        @endif
        <div class="row g-3">
            <label class="col-md-4">Mã môn
                <input class="form-control" name="subject_code" value="{{ old('subject_code', $subject?->subject_code) }}" maxlength="20" required>
            </label>
            <label class="col-md-8">Tên môn
                <input class="form-control" name="subject_name" value="{{ old('subject_name', $subject?->subject_name) }}" maxlength="150" required>
            </label>
            <label class="col-md-8">Ngành
                <select class="form-select" name="major_id" required>
                    <option value="">Chọn ngành</option>
                    @foreach ($majors as $major)
                        <option value="{{ $major->id }}" @selected((string) old('major_id', $subject?->major_id) === (string) $major->id)>{{ $major->major_name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="col-md-4">Số tín chỉ
                <input type="number" class="form-control" name="credits" value="{{ old('credits', $subject?->credits ?? 3) }}" min="1" max="255" required>
            </label>
            <label class="col-md-6">Loại môn
                <select class="form-select" name="credit_type" @required($subject === null)>
                    <option value="">{{ count($components) > 1 ? 'Giữ phân bổ lý thuyết và thực hành hiện tại' : 'Chọn loại môn' }}</option>
                    <option value="theory" @selected($selectedType === 'theory')>Lý thuyết</option>
                    <option value="practice" @selected($selectedType === 'practice')>Thực hành</option>
                </select>
            </label>
            <label class="col-12">Mô tả
                <textarea name="description" class="form-control" rows="4" maxlength="5000">{{ old('description', $subject?->description) }}</textarea>
            </label>
        </div>
        <div class="mt-3">
            <button class="btn btn-primary">Lưu môn</button>
            <a class="btn btn-outline-secondary" href="{{ route('admin.subjects.index') }}">Quay lại</a>
        </div>
    </form>

@endsection
