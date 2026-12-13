@extends('admin.layouts.app')
@section('title', $schoolClass ? 'Sửa lớp học' : 'Thêm lớp học')
@section('page-title', $schoolClass ? 'SỬA LỚP HỌC' : 'THÊM LỚP HỌC')

@section('content')
    @include('shared.flash')
    <form class="card card-body" method="post" action="{{ $schoolClass ? route('admin.classes.update', $schoolClass) : route('admin.classes.store') }}">
        @csrf
        @if ($schoolClass)
            @method('PATCH')
        @endif
        <div class="row g-3">
            <label class="col-md-4">Mã lớp
                <input class="form-control" name="class_code" value="{{ old('class_code', $schoolClass?->class_code) }}" maxlength="20" required>
            </label>
            <label class="col-md-8">Tên lớp
                <input class="form-control" name="class_name" value="{{ old('class_name', $schoolClass?->class_name) }}" maxlength="100" required>
            </label>
            <label class="col-md-6">Khoa
                <select class="form-select" name="department_id" required>
                    <option value="">Chọn khoa</option>
                    @foreach ($departments as $department)
                        <option value="{{ $department->id }}" @selected((string) old('department_id', $schoolClass?->department_id) === (string) $department->id)>{{ $department->department_name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="col-md-6">Ngành
                <select class="form-select" name="major_id">
                    <option value="">Chưa chọn ngành</option>
                    @foreach ($majors as $major)
                        <option value="{{ $major->id }}" @selected((string) old('major_id', $schoolClass?->major_id) === (string) $major->id)>{{ $major->major_name }} ({{ $major->department->department_code }})</option>
                    @endforeach
                </select>
            </label>
            <label class="col-md-6">Giảng viên phụ trách
                <select class="form-select" name="teacher_id">
                    <option value="">Chưa phân công</option>
                    @foreach ($teachers as $teacher)
                        <option value="{{ $teacher->id }}" @selected((string) old('teacher_id', $schoolClass?->teacher_id) === (string) $teacher->id)>{{ $teacher->user->name }} ({{ $teacher->department->department_code }})</option>
                    @endforeach
                </select>
            </label>
            <label class="col-md-6">Niên khóa
                <input class="form-control" name="school_year" value="{{ old('school_year', $schoolClass?->school_year) }}" maxlength="20">
            </label>
        </div>
        <div class="mt-3">
            <button class="btn btn-primary">Lưu lớp</button>
            <a class="btn btn-outline-secondary" href="{{ route('admin.classes.index') }}">Quay lại</a>
        </div>
    </form>
@endsection
