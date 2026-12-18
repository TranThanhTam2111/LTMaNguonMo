@extends('student.layout')
@section('title', 'Thông báo')

@section('content')
    <section class="panel">
        @forelse ($notices as $notice)
            <div class="notice-row">
                <a href="{{ route('student.notices.show', $notice) }}">@include('student.notice-title')</a>
                <time datetime="{{ $notice->published_at->toDateString() }}">{{ $notice->published_at->format('d/m/Y') }}</time>
            </div>
        @empty
            <p class="empty">Bạn chưa có thông báo nào.</p>
        @endforelse
        {{ $notices->links('student.pagination') }}
    </section>
@endsection
