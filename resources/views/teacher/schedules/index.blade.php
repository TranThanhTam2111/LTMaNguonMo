@extends('teacher.layout')
@section('title', 'Lịch giảng dạy')

@section('content')
    @include('shared.flash')
    <x-weekly-timetable :$schedules :$mode :$reference :$weekStart :$today :$offeringStatuses
        route-name="teacher.schedules.index" />
@endsection
