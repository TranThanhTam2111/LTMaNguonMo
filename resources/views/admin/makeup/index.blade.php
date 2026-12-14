@extends('admin.layouts.app')
@section('title', 'Duyệt lịch dạy bù')
@section('page-title', 'DUYỆT LỊCH DẠY BÙ')

@section('content')
    @include('shared.flash')
    @forelse ($requests as $proposal)
        @php($schedule = $proposal->session->schedule)
        <section class="card card-body mb-3">
            <h2 class="h5">{{ $schedule->subject->subject_name }} · {{ $schedule->schoolClass->class_code }}</h2>
            <p>{{ $proposal->teacher->user->name }} · {{ \App\Models\MakeupRequest::STATUS_LABELS[$proposal->status] }}</p>
            <p class="mb-1">Xin nghỉ ngày {{ \Carbon\CarbonImmutable::parse($proposal->original_date)->format('d/m/Y') }} · Tiết {{ $proposal->original_start_period }}–{{ $proposal->original_end_period }}</p>
            <p class="mb-1">Dạy bù ngày {{ \Carbon\CarbonImmutable::parse($proposal->makeup_date)->format('d/m/Y') }} · Tiết {{ $proposal->start_period }}–{{ $proposal->end_period }} · Phòng {{ $proposal->room }}</p>
            <p>{{ $proposal->reason }}</p>
            @if ($proposal->status === 'pending')
                <form method="post" action="{{ route('admin.makeup.update', $proposal) }}" class="d-flex gap-2">
                    @csrf
                    @method('PATCH')
                    <button class="btn btn-primary" name="decision" value="approved">Duyệt</button>
                    <button class="btn btn-outline-danger" name="decision" value="rejected">Từ chối</button>
                </form>
            @endif
        </section>
    @empty
        <p class="text-secondary">Chưa có yêu cầu xin nghỉ và dạy bù.</p>
    @endforelse
    {{ $requests->links() }}
@endsection
