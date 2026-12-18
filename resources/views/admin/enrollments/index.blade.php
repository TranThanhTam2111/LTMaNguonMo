@extends('admin.layouts.app')
@section('title', 'Xét mở lớp học phần')

@section('content')
    @include('shared.flash')
    <form class="row g-2 mb-3" action="{{ route('admin.enrollments.index') }}">
        <div class="col-sm-6 col-xl-4">
            <input class="form-control" name="keyword" value="{{ $keyword }}" placeholder="Mã lớp, tên lớp hoặc môn học" aria-label="Tìm lớp học phần">
        </div>
        <div class="col-sm-6 col-xl-3">
            <select class="form-select" name="department_id" aria-label="Khoa">
                <option value="">Tất cả khoa</option>
                @foreach ($departments as $department)
                    <option value="{{ $department->id }}" @selected((string) $departmentId === (string) $department->id)>{{ $department->department_name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-sm-6 col-xl-3">
            <select class="form-select" name="status" aria-label="Trạng thái">
                <option value="">Đang nhận đăng ký và đã mở</option>
                @foreach (\App\Models\CourseOffering::STATUS_LABELS as $value => $label)
                    <option value="{{ $value }}" @selected($value === $status)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-auto d-flex gap-2"><button class="btn btn-primary">Lọc</button><a class="btn btn-outline-secondary text-nowrap" href="{{ route('admin.enrollments.index') }}" title="Xóa bộ lọc">Đặt lại</a></div>
    </form>
    @forelse ($classes->getCollection()->groupBy('department_id') as $departmentClasses)
        <h2 class="h5 mt-4 mb-3">Khoa {{ $departmentClasses->first()->department_name }}</h2>
        @foreach ($departmentClasses as $class)
        @php
            $collecting = $class->status === \App\Models\CourseOffering::COLLECTING;
            $cancelled = $class->status === \App\Models\CourseOffering::CANCELLED;
            $cancelReason = $cancelReasons[$class->offering_id] ?? null;
            $minimum = \App\Models\CourseOffering::MINIMUM_ENROLLMENT;
            $eligible = $class->schedule_id && $class->registered >= $minimum;
            $params = ['schoolClass' => $class->class_id, 'subject' => $class->subject_id];
        @endphp
        <section class="card mb-3" aria-labelledby="class-{{ $class->class_id }}-{{ $class->subject_id }}">
            <div class="card-body">
                <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
                    <div>
                        <h3 class="h5 mb-1" id="class-{{ $class->class_id }}-{{ $class->subject_id }}">{{ $class->subject_name }}</h3>
                        <div class="text-secondary">{{ $class->subject_code }} · {{ $class->class_code }} · {{ $class->class_name }}</div>
                    </div>
                    <span class="align-self-start badge {{ $cancelled ? 'text-bg-danger' : ($collecting ? 'text-bg-primary' : 'text-bg-success') }}">
                        {{ \App\Models\CourseOffering::STATUS_LABELS[$class->status] }}
                    </span>
                </div>

                <div class="d-flex flex-wrap gap-4 border-top border-bottom py-3 mb-3">
                    <div><strong class="fs-4 d-block">{{ $class->registered }}</strong><span class="text-secondary">Sinh viên đã đăng ký</span></div>
                    <div><strong class="fs-4 d-block">{{ $minimum }}</strong><span class="text-secondary">Sĩ số tối thiểu</span></div>
                    <div><strong class="fs-4 d-block">{{ $class->capacity ?? '—' }}</strong><span class="text-secondary">Số chỗ tối đa</span></div>
                    @if ($collecting)
                        <div class="align-self-center">
                            @if (! $class->schedule_id)
                                <span class="text-danger">Chưa có lịch học</span>
                            @elseif ($eligible)
                                <strong class="text-success">Đủ điều kiện mở</strong>
                            @else
                                <strong class="text-danger">Thiếu {{ $minimum - $class->registered }} sinh viên</strong>
                            @endif
                        </div>
                    @endif
                </div>

                @unless ($cancelled)
                    <form class="d-flex flex-wrap align-items-end gap-2 mb-3" method="post" action="{{ route('admin.enrollments.settings', $params) }}">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="schedule_id" value="{{ $class->schedule_id ?? 0 }}">
                        <label class="small">Tối đa
                            <input type="number" name="capacity" class="form-control form-control-sm" min="1" max="10000" value="{{ $class->capacity }}" placeholder="Không giới hạn">
                        </label>
                        <label class="small">Học kỳ đăng ký
                            @if ($class->schedule_semester)
                                <input class="form-control form-control-sm" readonly value="{{ $class->schedule_semester }}">
                            @else
                            @include('shared.semester-select', [
                                'name' => 'registration_semester',
                                'selected' => $class->registration_semester ?? config('academic.registration_semester'),
                                'required' => true,
                                'selectClass' => 'form-select form-select-sm',
                            ])
                            @endif
                        </label>
                        <button class="btn btn-outline-secondary btn-sm">Lưu cấu hình lớp</button>
                    </form>
                    <div class="d-flex gap-2">
                        @if ($collecting)
                            <form method="post" action="{{ route('admin.enrollments.decision', $params) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="schedule_id" value="{{ $class->schedule_id ?? 0 }}">
                                <button class="btn btn-success btn-sm" name="status" value="opened" @disabled(! $eligible)>Duyệt mở lớp</button>
                            </form>
                        @endif
                        <form method="post" action="{{ route('admin.enrollments.decision', $params) }}" onsubmit="return confirm('Hủy lớp học phần và toàn bộ lịch giảng dạy của lớp này? Sinh viên sẽ thấy trạng thái lớp đã hủy.')">
                            <input type="hidden" name="schedule_id" value="{{ $class->schedule_id ?? 0 }}">
                            @csrf
                            @method('PATCH')
                            <button class="btn btn-outline-danger btn-sm" name="status" value="cancelled" @disabled($cancelReason)
                                @if ($cancelReason) aria-describedby="cancel-reason-{{ $class->offering_id }}" @endif>Hủy lớp</button>
                        </form>
                    </div>
                    @if ($cancelReason)
                        <p class="text-danger small mt-2 mb-0" id="cancel-reason-{{ $class->offering_id }}">{{ $cancelReason }}</p>
                    @endif
                @endunless
            </div>
        </section>
        @endforeach
    @empty
        <p class="alert alert-light border">Không tìm thấy lớp học phần.</p>
    @endforelse
    <div class="mt-3">{{ $classes->links('pagination::bootstrap-5') }}</div>
@endsection
