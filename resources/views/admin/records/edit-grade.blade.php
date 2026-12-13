@extends('admin.layouts.app')
@section('title', 'Sửa điểm')
@push('scripts')
    <script src="{{ asset('js/grade-calculator.js') }}" defer></script>
@endpush

@section('content')
    @include('shared.flash')
    @php
        $attendanceWeight = \App\Models\StudentGrade::ATTENDANCE_WEIGHT;
        $examWeight = 100 - $attendanceWeight;
        $overall = \App\Models\StudentGrade::overall($grade->getAttributes(), $midtermShare);
        $weights = [$attendanceWeight, $examWeight * $midtermShare / 100, $examWeight * (100 - $midtermShare) / 100];
    @endphp
    <form class="card card-body" method="post" action="{{ route('admin.grades.update', $grade) }}"
        data-grade-form data-attendance-weight="{{ $attendanceWeight }}" data-fixed-midterm-share="{{ $midtermShare }}">
        @csrf
        @method('PATCH')
        <h2 class="h4">{{ $grade->student->user->name }}</h2>
        <p class="text-secondary">{{ $grade->student->student_code }} · {{ $grade->subject->subject_name }} · {{ $grade->semester }}</p>
        <div class="row g-3" data-grade-row>
            @foreach (\App\Models\StudentGrade::COMPONENTS as $field => $label)
                <label class="col-sm-6 col-lg-3">{{ $label }} ({{ str_replace('.', ',', (string) $weights[$loop->index]) }}%)
                    <input class="form-control" type="number" min="0" max="10" step="0.01" name="{{ $field }}"
                        data-grade-component="{{ $field }}" value="{{ old($field, $grade->{$field}) }}">
                </label>
            @endforeach
            <label class="col-sm-6 col-lg-3">Tổng kết (tự tính)
                <input class="form-control bg-light" value="{{ $overall === null ? '' : number_format($overall, 2, '.', '') }}"
                    readonly data-grade-overall placeholder="—">
            </label>
        </div>
        <div class="mt-3">
            <button class="btn btn-primary">Lưu điểm</button>
            <a class="btn btn-outline-secondary" href="{{ route('admin.grades.index', ['semester' => $grade->semester]) }}">Quay lại</a>
        </div>
    </form>
@endsection
