@extends('student.layout')
@section('title', 'Thời khóa biểu')

@section('content')
    <x-weekly-timetable :$schedules :$mode :$reference :$weekStart :$today :$scope
        route-name="student.timetable" :class-code="$student->schoolClass->class_code" />
@endsection
