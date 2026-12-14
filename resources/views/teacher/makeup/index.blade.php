@extends('teacher.layout')
@section('title', 'Xin nghỉ và dạy bù')

@section('content')
    @include('shared.flash')
    <section class="card card-body mb-3">
        @if ($subjects->isEmpty())
            <p class="text-secondary mb-0">Bạn chưa có buổi dạy sắp tới có thể gửi yêu cầu.</p>
        @else
            <form class="d-flex flex-wrap gap-2 align-items-end" method="get" action="{{ route('teacher.makeup.index') }}">
                <label class="flex-grow-1">Môn đang dạy
                    <select name="subject_id" class="form-select" required>
                        <option value="">Chọn môn học</option>
                        @foreach ($subjects as $option)
                            <option value="{{ $option->id }}" @selected($subject?->is($option))>
                                {{ $option->subject_code }} · {{ $option->subject_name }}
                            </option>
                        @endforeach
                    </select>
                </label>
                <button class="btn btn-outline-primary">Xem buổi dạy</button>
            </form>
        @endif

        @if ($subject)
            <form class="d-flex flex-wrap gap-2 align-items-end mt-3" method="get" action="{{ route('teacher.makeup.index') }}">
                <input type="hidden" name="subject_id" value="{{ $subject->id }}">
                <label class="flex-grow-1">Buổi xin nghỉ
                    <select name="session_id" class="form-select" required>
                        <option value="">Chọn buổi dạy</option>
                        @foreach ($sessions as $session)
                            <option value="{{ $session->id }}" @selected($selected?->is($session))>
                                {{ $session->schedule->schoolClass->class_code }}
                                · {{ \Carbon\CarbonImmutable::parse($session->session_date)->format('d/m/Y') }} · Tiết {{ $session->start_period }}–{{ $session->end_period }}
                            </option>
                        @endforeach
                    </select>
                </label>
                <button class="btn btn-outline-primary">Tìm buổi trống</button>
            </form>
        @endif

        @if ($selected && $slots === [])
            <p class="text-secondary mt-3 mb-0">Chưa có khung giờ phù hợp cho giảng viên, phòng và toàn bộ lớp trong 14 ngày sau buổi xin nghỉ.</p>
        @elseif ($selected)
            <form class="d-grid gap-3 border-top mt-3 pt-3" method="post" action="{{ route('teacher.makeup.store') }}">
                @csrf
                <input type="hidden" name="session_id" value="{{ $selected->id }}">
                <label>Buổi dạy bù
                    <select name="slot" class="form-select" required>
                        <option value="">Chọn buổi trống</option>
                        @foreach ($slots as $key => $slot)
                            <option value="{{ $key }}" @selected(old('slot') === $key)>
                                {{ \Carbon\CarbonImmutable::parse($slot['session_date'])->format('d/m/Y') }}
                                · Tiết {{ $slot['start_period'] }}–{{ $slot['end_period'] }} · {{ $slot['room'] }}
                            </option>
                        @endforeach
                    </select>
                </label>
                <label>Lý do xin nghỉ
                    <textarea class="form-control" name="reason" rows="3" maxlength="1000" required>{{ old('reason') }}</textarea>
                </label>
                <div><button class="btn btn-primary">Gửi yêu cầu</button></div>
            </form>
        @endif
    </section>

    <section class="card card-body">
        <h2 class="h5">Yêu cầu đã gửi</h2>
        <ul class="list-group list-group-flush">
            @forelse ($requests as $proposal)
                <li class="list-group-item px-0">
                    {{ $proposal->session->schedule->subject->subject_name }}
                    · {{ \Carbon\CarbonImmutable::parse($proposal->original_date)->format('d/m/Y') }}
                    → {{ \Carbon\CarbonImmutable::parse($proposal->makeup_date)->format('d/m/Y') }}
                    · Tiết {{ $proposal->start_period }}–{{ $proposal->end_period }}
                    · {{ \App\Models\MakeupRequest::STATUS_LABELS[$proposal->status] }}
                </li>
            @empty
                <li class="list-group-item px-0 text-secondary">Chưa có yêu cầu.</li>
            @endforelse
        </ul>
        {{ $requests->links() }}
    </section>
@endsection
