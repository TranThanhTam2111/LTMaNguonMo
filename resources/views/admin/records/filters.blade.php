<form class="row g-2 align-items-end mb-3" action="{{ route('admin.grades.index') }}">
    <label class="col-sm">Lớp
        <select class="form-select" name="class_id">
            <option value="">Chọn lớp</option>
            @foreach ($classes as $class)
                <option value="{{ $class->id }}" @selected($selectedClass?->id === $class->id)>{{ $class->class_code }} · {{ $class->class_name }}</option>
            @endforeach
        </select>
    </label>
    @if ($selectedClass || ($allClasses ?? false))
        <label class="col-sm">Sinh viên
            <input class="form-control" name="keyword" value="{{ $filters['keyword'] ?? '' }}" placeholder="Mã SV hoặc họ tên">
        </label>
    @endif
    <div class="col-sm-auto d-flex gap-2">
        <button class="btn btn-primary">Xem danh sách</button>
        <button class="btn btn-outline-primary" name="all_classes" value="1">Tìm tất cả lớp</button>
        <a class="btn btn-outline-secondary" href="{{ route('admin.grades.index') }}">Đặt lại</a>
    </div>
</form>
