<?php

namespace App\Models;

use App\Services\TeachingPeriods;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Carbon\CarbonImmutable;

class Schedule extends Model
{
    protected static function booted(): void
    {
        static::addGlobalScope('active', fn (Builder $query) => $query->whereNull('schedules.cancelled_at'));
    }

    #[Scope]
    protected function cancelled(Builder $query): void
    {
        $query->withoutGlobalScope('active')->whereNotNull('schedules.cancelled_at');
    }

    #[Scope]
    protected function opened(Builder $query): void
    {
        $query->whereExists(CourseOffering::query()->selectRaw('1')
            ->whereColumn('course_offerings.class_id', 'schedules.class_id')
            ->whereColumn('course_offerings.subject_id', 'schedules.subject_id')
            ->where('course_offerings.status', CourseOffering::OPENED));
    }

    #[Scope]
    protected function reservingResources(Builder $query): void
    {
        $query->whereNotExists(CourseOffering::current()->selectRaw('1')
            ->whereColumn('course_offerings.class_id', 'schedules.class_id')
            ->whereColumn('course_offerings.subject_id', 'schedules.subject_id')
            ->where('course_offerings.status', CourseOffering::CANCELLED));
    }

    #[Scope]
    protected function availableTo(Builder $query, Student $student): void
    {
        $major = $student->schoolClass?->major_id;
        if ($major === null) {
            $query->where('schedules.class_id', $student->class_id);

            return;
        }

        $query->whereHas('schoolClass', fn (Builder $class) => $class->where('major_id', $major));
    }

    #[Scope]
    protected function registeredBy(Builder $query, Student $student): void
    {
        $query->whereExists($student->enrollments()->getQuery()->active()->selectRaw('1')
            ->whereColumn('student_enrollments.subject_id', 'schedules.subject_id')
            ->where(fn (Builder $enrollment) => $enrollment
                ->whereHas('courseOffering', fn (Builder $offering) => $offering
                    ->current()->whereColumn('course_offerings.class_id', 'schedules.class_id'))
                ->orWhere(fn (Builder $legacy) => $legacy->whereNull('course_offering_id')
                    ->where('schedules.class_id', $student->class_id))));
    }

    protected $fillable = [
        'teacher_id',
        'class_id',
        'subject_id',
        'type',
        'day_of_week',
        'start_period',
        'end_period',
        'start_time',
        'end_time',
        'room',
        'semester',
        'starts_on',
        'ends_on',
        'component_credits',
        'total_periods',
        'excluded_dates',
    ];

    protected function casts(): array
    {
        return ['excluded_dates' => 'array'];
    }

    public function firstSession(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(ScheduleSession::class)->oldestOfMany('session_date');
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(ScheduleSession::class);
    }

    public function secondSlot(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(ScheduleWeeklySlot::class);
    }

    /** @return list<self> */
    public function weeklyLessons(): array
    {
        if ($this->starts_on !== null || ! $this->secondSlot) {
            return [$this];
        }

        return [$this, (clone $this)->forceFill($this->secondSlot->only(\App\Services\SchedulePlan::SLOT_FIELDS))];
    }

    public static function calendar(Builder $query, CarbonImmutable $from, CarbonImmutable $to, bool $showSuspended = false): \Illuminate\Support\Collection
    {
        $dates = [$from->toDateString(), $to->toDateString()];
        $sessions = fn ($query) => $query->where(fn ($days) => $days->whereBetween('session_date', $dates)
            ->when($showSuspended, fn ($days) => $days->orWhereHas('approvedMakeup',
                fn ($makeup) => $makeup->whereBetween('original_date', $dates))));
        $weekdays = [$from->dayOfWeekIso + 1, $to->dayOfWeekIso + 1];
        $query->with(['secondSlot', 'sessions' => fn ($query) => $sessions($query)->with('approvedMakeup')]);

        return $query
            ->where(fn ($query) => $query->whereHas('sessions', $sessions)
                ->orWhere(fn ($legacy) => $legacy->whereNull('starts_on')
                    ->where(fn ($day) => $day->whereBetween('day_of_week', $weekdays)
                        ->orWhereHas('secondSlot', fn ($slot) => $slot->whereBetween('day_of_week', $weekdays)))))
            ->get()->toBase()
            ->flatMap(function (self $schedule) use ($dates, $showSuspended, $weekdays): array {
                if ($schedule->starts_on === null) {
                    return array_filter($schedule->weeklyLessons(), fn (self $lesson) => $lesson->day_of_week >= $weekdays[0]
                        && $lesson->day_of_week <= $weekdays[1]);
                }

                $lessons = [];
                foreach ($schedule->sessions as $session) {
                    $makeup = $session->approvedMakeup;
                    if ($session->session_date >= $dates[0] && $session->session_date <= $dates[1]) {
                        $lessons[] = (clone $schedule)->forceFill($session->only([
                            'day_of_week', 'start_period', 'end_period', 'start_time', 'end_time', 'room',
                        ]) + ['is_makeup' => $makeup !== null]);
                    }

                    if ($showSuspended && $makeup && $makeup->original_date >= $dates[0] && $makeup->original_date <= $dates[1]) {
                        $periods = TeachingPeriods::TIMES[$schedule->type] ?? TeachingPeriods::TIMES['theory'];
                        $lessons[] = (clone $schedule)->forceFill([
                            'day_of_week' => CarbonImmutable::parse($makeup->original_date)->dayOfWeekIso + 1,
                            'start_period' => $makeup->original_start_period,
                            'end_period' => $makeup->original_end_period,
                            'start_time' => $periods[$makeup->original_start_period]['start'] ?? $schedule->start_time,
                            'end_time' => $periods[$makeup->original_end_period]['end'] ?? $schedule->end_time,
                            'room' => $makeup->room,
                            'suspended_for_date' => $makeup->makeup_date,
                        ]);
                    }
                }

                return $lessons;
            })->sortBy([['day_of_week', 'asc'], ['start_period', 'asc']])->values();
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }
}
