@extends('teacher.layout')
@section('title', 'Tổng quan')

@section('content')
    <a class="intro" href="{{ route('teacher.profile') }}" aria-label="Xem thông tin cá nhân">
        <h2>Xin chào, {{ auth()->user()->name }}</h2>
        <p>{{ auth()->user()->email }}</p>
    </a>

    <section class="card card-body mb-3">
        <h2 class="h5">Thông báo lịch giảng dạy</h2>
        @forelse ($scheduleNotices as $notice)
            @php
                $id = $notice->data['schedule_id'] ?? null;
                $schedule = $noticeSchedules->get($id);
                $first = $schedule?->firstSession;
                $cancelled = $schedule?->cancelled_at !== null
                    || $schedule?->offering_status === \App\Models\CourseOffering::CANCELLED;
                [$label, $color] = match (true) {
                    !$id => ['Chưa xác định được lịch', 'text-secondary'],
                    !$schedule => ['Không còn phân công', 'text-secondary'],
                    $cancelled => ['[ĐÃ HUỶ]', 'text-danger'],
                    $schedule->offering_status === \App\Models\CourseOffering::OPENED => ['Đã duyệt mở', 'badge text-bg-success'],
                    default => ['Chờ duyệt mở lớp', 'badge text-bg-warning'],
                };
            @endphp
            <article class="border-top py-2">
                <strong><span class="{{ $color }}">{{ $label }}</span> {{ $schedule?->subject?->subject_name ?? $notice->data['subject'] }} · {{ $schedule?->schoolClass?->class_code ?? $notice->data['class_code'] }}</strong>
                <div @class(['text-decoration-line-through text-secondary' => $cancelled])>
                    {{ $schedule?->semester ?? $notice->data['semester'] }} · Buổi đầu {{ \Carbon\CarbonImmutable::parse($first?->session_date ?? $notice->data['first_date'])->format('d/m/Y') }}
                    · Tiết {{ $first?->start_period ?? $notice->data['start_period'] }}–{{ $first?->end_period ?? $notice->data['end_period'] }} · Phòng {{ $first?->room ?? $notice->data['room'] }}
                </div>
                @if ($cancelled)
                    <div class="small text-secondary">Quản trị viên đã hủy lớp học phần này.</div>
                @elseif ($first)
                    <a href="{{ route('teacher.schedules.index', ['date' => $first->session_date]) }}">Xem lịch giảng dạy</a>
                @endif
            </article>
        @empty
            <p class="text-secondary mb-0">Chưa có thông báo mới về lịch giảng dạy.</p>
        @endforelse
        {{ $scheduleNotices->links() }}
    </section>

    <div class="metrics">
        <a class="panel metric" href="{{ route('teacher.schedules.index') }}">
            <span>Lịch dạy và điểm danh</span>
        </a>
        <a class="panel metric" href="{{ route('teacher.grades.index') }}">
            <span>Nhập điểm theo môn và lớp</span>
        </a>
        <a class="panel metric" href="{{ route('teacher.assignments.index') }}">
            <span>Lớp và môn được phân công</span>
        </a>
    </div>
@endsection
