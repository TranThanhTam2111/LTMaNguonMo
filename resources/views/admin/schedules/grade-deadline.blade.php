@extends('admin.layouts.app')
@section('title', 'Hạn nhập điểm')

@section('content')
    <a class="btn btn-outline-secondary btn-sm mb-3" href="{{ route('admin.schedules.edit', $schedule) }}">Về lịch học</a>
    @include('shared.flash')
    <p>{{ $schedule->schoolClass->class_code }} · {{ $schedule->subject->subject_name }}</p>
    <form class="card card-body gap-3" method="post" action="{{ route('admin.records.grades.deadline', $schedule) }}">
        @csrf
        @method('PATCH')
        <label>Học kỳ
            @include('shared.semester-select', ['selected' => old('semester', $semester), 'existing' => $deadlines->pluck('semester'), 'required' => true])
        </label>
        <label>Hạn nhập điểm (giờ Việt Nam)
            <input class="form-control" name="entry_deadline" type="datetime-local"
                value="{{ old('entry_deadline', $deadline ? \Carbon\CarbonImmutable::parse($deadline)->format('Y-m-d\TH:i') : '') }}">
        </label>
        <p class="form-text mb-0">Để trống hạn rồi lưu để mở lại bảng điểm của học kỳ.</p>
        <div><button class="btn btn-primary">Lưu hạn</button></div>
    </form>
    @if ($deadlines->isNotEmpty())
        <ul class="mt-3">
            @foreach ($deadlines as $item)
                <li>
                    <a href="{{ route('admin.records.grades.deadline.show', ['schedule' => $schedule, 'semester' => $item->semester]) }}">{{ $item->semester }}</a>
                    · {{ \Carbon\CarbonImmutable::parse($item->entry_deadline)->format('d/m/Y H:i') }}
                </li>
            @endforeach
        </ul>
    @endif
@endsection
