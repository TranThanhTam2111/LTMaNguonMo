@php($offeringStatus = $offeringStatuses->get($schedule->class_id.':'.$schedule->subject_id, \App\Models\CourseOffering::COLLECTING))
@if ($offeringStatus === \App\Models\CourseOffering::OPENED)
    <div class="weekly-lesson-actions">
        <a href="{{ route('teacher.attendance.show', ['schedule' => $schedule, 'date' => $sessionDate->toDateString()]) }}">Điểm danh</a>
        <a href="{{ route('teacher.records.grades', $schedule) }}">Nhập điểm</a>
    </div>
@else
    <p class="weekly-lesson-status">{{ \App\Models\CourseOffering::STATUS_LABELS[$offeringStatus] }}</p>
@endif
