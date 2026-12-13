<form class="row g-2 align-items-end mb-3" action="{{ route('admin.'.$report.'.index') }}">
    <label class="col-sm">Sinh viên
        <input class="form-control" name="keyword" value="{{ $filters['keyword'] ?? '' }}" placeholder="Mã SV hoặc họ tên">
    </label>
    <label class="col-sm">Lớp
        <select class="form-select" name="class_id">
            <option value="">Tất cả lớp</option>
            @foreach ($classes as $class)
                <option value="{{ $class->id }}" @selected((string) ($filters['class_id'] ?? '') === (string) $class->id)>{{ $class->class_code }}</option>
            @endforeach
        </select>
    </label>
    @if ($report === 'attendance')
        <label class="col-sm">Ngày điểm danh
            <input type="date" class="form-control" name="date" value="{{ $filters['date'] ?? '' }}">
        </label>
    @else
        <label class="col-sm">Học kỳ
            <select class="form-select" name="semester">
                <option value="">Tất cả học kỳ</option>
                @foreach ($semesters as $semester)
                    <option value="{{ $semester }}" @selected(($filters['semester'] ?? null) === $semester)>{{ $semester }}</option>
                @endforeach
            </select>
        </label>
    @endif
    <div class="col-sm-auto"><button class="btn btn-primary">Lọc</button></div>
</form>
