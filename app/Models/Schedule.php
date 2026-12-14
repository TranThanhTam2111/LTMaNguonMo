<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Carbon\CarbonImmutable;

class Schedule extends Model
{
    #[Scope]
    protected function opened(Builder $query): void
    {
        $query->whereExists(CourseOffering::query()->selectRaw('1')
            ->whereColumn('course_offerings.class_id', 'schedules.class_id')
            ->whereColumn('course_offerings.subject_id', 'schedules.subject_id')
            ->where('course_offerings.status', CourseOffering::OPENED));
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
                    ->whereColumn('course_offerings.class_id', 'schedules.class_id'))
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

    public function sessions(): HasMany
    {
        return $this->hasMany(ScheduleSession::class);
    }

    public function secondSlot(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(ScheduleWeeklySlot::class);
    }

    public static function calendar(Builder $query, CarbonImmutable $from, CarbonImmutable $to): \Illuminate\Support\Collection
    {
        $dates = [$from->toDateString(), $to->toDateString()];
        $sessions = fn ($query) => $query->whereBetween('session_date', $dates);

        return $query->with(['sessions' => $sessions])
            ->where(fn ($query) => $query->whereHas('sessions', $sessions)
                ->orWhere(fn ($legacy) => $legacy->whereNull('starts_on')
                    ->whereBetween('day_of_week', [$from->dayOfWeekIso + 1, $to->dayOfWeekIso + 1])))
            ->get()->toBase()
            ->flatMap(function (self $schedule): array {
                if ($schedule->starts_on === null) {
                    return [$schedule];
                }

                return $schedule->sessions->map(function (ScheduleSession $session) use ($schedule): self {
                    return (clone $schedule)->forceFill($session->only([
                        'day_of_week', 'start_period', 'end_period', 'start_time', 'end_time', 'room',
                    ]));
                })->all();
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
