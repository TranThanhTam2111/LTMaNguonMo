@extends('student.layout')
@section('title', 'Chi tiết thông báo')

@section('content')
    <article class="panel">
        <a href="{{ route('student.notices') }}">Quay lại thông báo</a>
        <h2 class="notice-title">@include('student.notice-title')</h2>
        <time class="muted" datetime="{{ $notice->published_at->toDateString() }}">{{ $notice->published_at->format('d/m/Y') }}</time>
        <div class="notice-body">{{ $notice->body }}</div>
    </article>
@endsection
