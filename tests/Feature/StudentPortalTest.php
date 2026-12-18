<?php

namespace Tests\Feature;

use App\Models\CourseOffering;
use App\Models\Department;
use App\Models\Major;
use App\Models\Role;
use App\Models\Schedule;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\StudentGrade;
use App\Models\StudentNotice;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StudentPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_cohort_is_preserved_when_admin_changes_the_class(): void
    {
        [$student, $other] = $this->classroom();
        $url = '/admin/students/'.$student->id;
        $payload = [
            'name' => $student->user->name,
            'email' => $student->user->email,
            'student_code' => $student->student_code,
            'class_id' => $student->class_id,
        ];
        $this->actingAs($this->administrator())->putJson($url, $payload + ['cohort' => '2030-2026'])
            ->assertUnprocessable()->assertJsonValidationErrors('cohort');
        $this->put($url, $payload + ['cohort' => '2026-2030'])->assertSessionHasNoErrors();
        $this->put($url, array_replace($payload, ['class_id' => $other->class_id]))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('students', ['id' => $student->id, 'class_id' => $other->class_id, 'cohort' => '2026-2030']);
        $this->actingAs($student->user)->get(route('student.profile'))->assertOk()->assertSee('2026-2030');
    }

    public function test_only_students_can_enter_the_portal(): void
    {
        $this->get(route('student.dashboard'))->assertRedirect(route('login'));
        foreach (['Admin', 'Teacher'] as $name) {
            $this->actingAs(User::factory()->create(['role_id' => Role::create(['name' => $name])->id]))
                ->get(route('student.dashboard'))->assertForbidden();
        }

        $this->actingAs(User::factory()->create(['role_id' => Role::create(['name' => 'Student'])->id]))
            ->get(route('student.dashboard'))->assertOk()->assertSee('Tài khoản chưa có hồ sơ sinh viên');
        $this->get('/admin')->assertForbidden();
        $this->get('/teacher')->assertForbidden();
    }

    public function test_room_codes_are_uppercase_and_cannot_be_double_booked(): void
    {
        [, , $subject, $otherSubject] = $this->classroom();
        $old = Schedule::where('subject_id', $subject->id)->firstOrFail();
        $old->update(['room' => ' a201 ']);
        $other = Schedule::where('subject_id', $otherSubject->id)->firstOrFail();
        $teacher = $other->teacher;
        $secondTeacher = Teacher::create([
            'user_id' => User::factory()->create(['role_id' => $teacher->user->role_id])->id,
            'department_id' => $teacher->department_id, 'teacher_code' => 'GV02',
        ]);
        $payload = $other->getAttributes();
        $payload = array_replace($payload, [
            'teacher_id' => $secondTeacher->id, 'room' => 'a201', 'start_time' => '07:00', 'end_time' => '08:40',
        ]);
        $this->actingAs($this->administrator())->get(route('admin.schedules.index'))->assertOk()
            ->assertSee(route('admin.schedules.create'))->assertSee(route('admin.schedules.edit', $other))
            ->assertDontSee('id="scheduleForm"', false);
        $this->get(route('admin.schedules.edit', $other))->assertOk()->assertSee('Sửa lịch học')->assertSee('ROOM-B (lịch cũ)');
        $this->get(route('admin.schedules.create'))->assertOk()->assertSee('id="scheduleForm"', false)
            ->assertSee('value="A101"', false)->assertSee('value="B210"', false)->assertDontSee('bi-check2-circle');
        $newPlan = array_replace($payload, ['type' => 'theory', 'semester' => 'HK1', 'starts_on' => '2026-12-14']);
        $this->postJson(route('admin.schedules.store'), array_replace($newPlan, ['room' => 'A200']))
            ->assertUnprocessable()->assertJsonValidationErrors('room');
        $this->putJson(route('admin.schedules.update', $other), $payload)->assertUnprocessable()->assertJsonValidationErrors('room');
        $this->postJson(route('admin.schedules.store'), $newPlan)->assertUnprocessable()->assertJsonValidationErrors('room');
        $this->put(route('admin.schedules.update', $other), array_replace($payload, ['day_of_week' => 3]))
            ->assertSessionHasNoErrors();
        $this->assertSame('A201', $other->fresh()->room);
    }

    public function test_schedule_blocks_conflicts_and_accepts_two_teachers_in_separate_rooms(): void
    {
        [, , $subject, $otherSubject] = $this->classroom();
        $existing = Schedule::where('subject_id', $subject->id)->firstOrFail();
        $existing->update(['room' => 'A201']);
        $otherSchedule = Schedule::where('subject_id', $otherSubject->id)->firstOrFail();
        $otherSchedule->update(['day_of_week' => 3]);
        $teacher = $existing->teacher;
        $secondTeacher = Teacher::create([
            'user_id' => User::factory()->create(['role_id' => $teacher->user->role_id])->id,
            'department_id' => $teacher->department_id, 'teacher_code' => 'GV02',
        ]);
        $payload = [
            'teacher_id' => $teacher->id, 'class_id' => $otherSchedule->class_id, 'subject_id' => $otherSubject->id,
            'type' => 'theory', 'semester' => 'HK1', 'starts_on' => '2026-12-14',
            'day_of_week' => 2, 'start_period' => 1, 'end_period' => 2, 'room' => 'B101',
        ];
        $store = route('admin.schedules.store');
        $this->actingAs($this->administrator())->postJson($store, $payload)
            ->assertUnprocessable()->assertJsonPath('errors.start_period.0', 'Giảng viên hoặc lớp bị trùng lịch vào 2026-12-14.');
        $payload['teacher_id'] = $secondTeacher->id;
        $commerce = Department::create(['department_code' => 'TM', 'department_name' => 'Thương mại']);
        $secondTeacher->update(['department_id' => $commerce->id]);
        $secondTeacher->subjects()->attach($otherSubject);
        $this->postJson($store, $payload)->assertUnprocessable()->assertJsonValidationErrors('subject_id');
        $this->putJson(route('admin.schedules.update', $otherSchedule), $payload)
            ->assertUnprocessable()->assertJsonValidationErrors('subject_id');
        $secondTeacher->subjects()->detach($otherSubject);
        $secondTeacher->update(['department_id' => $teacher->department_id]);
        $this->postJson($store, array_replace($payload, ['room' => 'A201']))
            ->assertUnprocessable()->assertJsonPath('errors.room.0', 'Phòng A201 bị trùng vào 2026-12-14.');
        $this->postJson($store, array_replace($payload, ['class_id' => $existing->class_id]))
            ->assertUnprocessable()->assertJsonPath('errors.start_period.0', 'Giảng viên hoặc lớp bị trùng lịch vào 2026-12-14.');
        $this->assertDatabaseCount('schedules', 2);
        $this->post($store, $payload)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('schedules', ['teacher_id' => $secondTeacher->id, 'room' => 'B101', 'starts_on' => '2026-12-14']);
    }

    public function test_cancelled_offering_releases_its_teacher_class_and_room_for_scheduling(): void
    {
        [, , $subject, $otherSubject] = $this->classroom();
        $schedule = Schedule::where('subject_id', $subject->id)->sole();
        Schedule::where('subject_id', $otherSubject->id)->update(['day_of_week' => 3]);
        $payload = [
            'teacher_id' => $schedule->teacher_id, 'class_id' => $schedule->class_id, 'subject_id' => $subject->id,
            'type' => 'theory', 'semester' => 'HK1', 'starts_on' => '2026-12-21',
            'day_of_week' => 2, 'start_period' => 1, 'end_period' => 3, 'room' => 'B102',
        ];
        $this->actingAs($this->administrator())->put(route('admin.schedules.update', $schedule), $payload)
            ->assertSessionHasNoErrors();
        $offering = CourseOffering::create([
            'class_id' => $schedule->class_id, 'subject_id' => $subject->id, 'status' => CourseOffering::OPENED,
        ]);
        $replacement = array_replace($payload, ['subject_id' => $otherSubject->id]);
        $this->postJson(route('admin.schedules.store'), $replacement)
            ->assertUnprocessable()->assertJsonValidationErrors('room');

        $offering->update(['status' => CourseOffering::CANCELLED]);
        $this->post(route('admin.schedules.store'), $replacement)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('schedules', [
            'class_id' => $schedule->class_id, 'teacher_id' => $schedule->teacher_id, 'subject_id' => $otherSubject->id,
            'room' => 'B102', 'starts_on' => '2026-12-21',
        ]);
        $this->assertDatabaseHas('schedule_sessions', ['schedule_id' => $schedule->id, 'session_date' => '2026-12-21']);
    }

    public function test_cancelled_schedule_can_be_recreated_without_reusing_registrations(): void
    {
        $this->travelTo(\Carbon\CarbonImmutable::parse('2026-12-21 10:00', 'Asia/Ho_Chi_Minh'));
        [$student, $second, $subject, $other] = $this->classroom();
        $old = Schedule::where('subject_id', $subject->id)->sole();
        Schedule::where('subject_id', $other->id)->update(['day_of_week' => 3]);
        $payload = [
            'teacher_id' => $old->teacher_id, 'class_id' => $old->class_id, 'subject_id' => $subject->id,
            'type' => 'theory', 'semester' => 'HK1', 'starts_on' => '2026-12-21',
            'day_of_week' => 2, 'start_period' => 1, 'end_period' => 3, 'room' => 'B102',
        ];
        $admin = $this->administrator();
        $this->actingAs($admin)->put(route('admin.schedules.update', $old), $payload)->assertSessionHasNoErrors();
        $register = route('student.enrollments.store', $subject);
        $this->actingAs($student->user)->post($register)->assertSessionHasNoErrors();
        $decision = route('admin.enrollments.decision', ['schoolClass' => $old->class_id, 'subject' => $subject]);
        $this->actingAs($admin)->deleteJson(route('admin.schedules.destroy', $old))
            ->assertUnprocessable()->assertJsonValidationErrors('schedule');
        $this->patchJson(route('admin.enrollments.settings', ['schoolClass' => $old->class_id, 'subject' => $subject]),
            ['capacity' => 15, 'registration_semester' => 'HK2'])->assertUnprocessable()->assertJsonValidationErrors('registration_semester');
        $this->patch($decision, ['status' => 'opened'])->assertSessionHasNoErrors();
        $cancel = ['status' => 'cancelled', 'schedule_id' => $old->id];
        $this->patch($decision, $cancel)->assertSessionHasNoErrors();
        $teacher = $old->teacher->user;
        $calendar = route('teacher.schedules.index', ['date' => '2026-12-21']);
        $this->actingAs($teacher)->get($calendar)->assertOk()->assertDontSee('B102');
        $this->get(route('teacher.attendance.show', $old))->assertNotFound();
        $this->actingAs($student->user)->get(route('student.courses'))->assertOk()->assertDontSee($subject->subject_name);
        $this->actingAs($admin);
        $this->get(route('admin.schedules.index'))->assertOk()->assertDontSee('B102');
        $this->get(route('admin.schedules.index', ['status' => 'cancelled', 'keyword' => 'B102']))
            ->assertOk()->assertSee('B102')->assertDontSee(route('admin.schedules.edit', $old));
        $this->get(route('admin.schedules.edit', $old))->assertNotFound();
        $this->travel(1)->minute();
        $this->post(route('admin.schedules.store'), $payload)->assertSessionHasNoErrors();
        $new = CourseOffering::current()->where('subject_id', $subject->id)->sole();
        $this->assertSame(CourseOffering::COLLECTING, $new->status);
        $this->assertSame(0, $new->occupied()->count());
        $this->assertSame(1, Schedule::cancelled()->whereKey($old->id)->count());
        $this->postJson(route('admin.schedules.store'), $payload)->assertUnprocessable();
        $this->patchJson($decision, $cancel)->assertUnprocessable()->assertJsonValidationErrors('status');
        $this->get(route('admin.enrollments.index'))->assertOk()->assertSee($subject->subject_name);
        $this->get(route('admin.enrollments.index', ['status' => 'cancelled']))->assertOk()->assertSee($subject->subject_name);
        $this->actingAs($second->user)->post($register, ['class_id' => $old->class_id])->assertSessionHasNoErrors();
        $this->actingAs($admin)->patch($decision, ['status' => 'opened'])->assertSessionHasNoErrors();
        $current = Schedule::where('subject_id', $subject->id)->sole();
        $this->actingAs($teacher)->get('/teacher')->assertOk()->assertSee('Đã duyệt mở');
        $notice = $teacher->notifications()->sole();
        $notice->update(['data' => array_diff_key($notice->data, ['schedule_id' => true])]);
        $this->actingAs($teacher)->get($calendar)->assertOk()->assertSee('B102');
        $this->get(route('teacher.attendance.show', $current))->assertOk()
            ->assertSee($second->student_code)->assertDontSee($student->student_code);
        $timetable = route('student.timetable', ['scope' => 'registered', 'date' => '2026-12-21']);
        $this->actingAs($second->user)->get($timetable)->assertOk()->assertSee('B102');
        $this->actingAs($student->user)->get($timetable)->assertOk()->assertDontSee('B102');
        $this->actingAs($student->user)->post($register)->assertSessionHasNoErrors();
        $this->assertSame(2, $new->occupied()->count());
        $this->get($timetable)->assertOk()->assertSee('B102');
        $this->actingAs($admin)->patch($decision, ['status' => 'cancelled', 'schedule_id' => $current->id])->assertSessionHasNoErrors();
        $migration = require database_path('migrations/2026_12_19_000003_link_legacy_teaching_notices.php');
        $migration->up();
        $this->assertSame($current->id, $notice->refresh()->data['schedule_id']);
        $this->actingAs($teacher)->get('/teacher')->assertOk()->assertSee('class="text-danger">[ĐÃ HUỶ]', false)
            ->assertSee('text-decoration-line-through')->assertDontSee('Xem lịch giảng dạy');
        $this->actingAs($admin);
        $this->post(route('admin.schedules.store'), $payload)->assertSessionHasNoErrors();
        $this->assertSame(2, Schedule::cancelled()->where('subject_id', $subject->id)->count());
        $this->assertSame(2, $teacher->notifications()->count());
        $this->actingAs($teacher)->get('/teacher')->assertOk()
            ->assertSeeInOrder(['Chờ duyệt mở lớp', 'Xem lịch giảng dạy', '[ĐÃ HUỶ]']);
        $this->assertSame(0, CourseOffering::current()->where('subject_id', $subject->id)->sole()->occupied()->count());
    }

    public function test_enrollment_notices_follow_only_registered_students_and_preserve_cancellations(): void
    {
        [$student, $other, $subject] = $this->classroom();
        $admin = $this->administrator();
        $register = route('student.enrollments.store', $subject);
        $decision = route('admin.enrollments.decision', ['schoolClass' => $student->class_id, 'subject' => $subject]);
        $this->actingAs($student->user)->post($register)->assertSessionHasNoErrors();
        $notice = StudentNotice::sole();
        $detail = route('student.notices.show', $notice);
        $pages = [route('student.dashboard'), route('student.notices'), $detail];
        foreach ($pages as $page) {
            $this->get($page)->assertOk()->assertSee('[CHỜ DUYỆT]')->assertSee($subject->subject_name);
        }
        $this->delete(route('student.enrollments.destroy', $subject))->assertSessionHasNoErrors();
        $this->get($detail)->assertNotFound();
        $this->post($register)->assertSessionHasNoErrors();
        $this->actingAs($admin)->patch($decision, ['status' => 'opened'])->assertSessionHasNoErrors();
        $this->actingAs($student->user);
        foreach ($pages as $page) {
            $this->get($page)->assertOk()->assertSee('[ĐÃ MỞ LỚP]')->assertDontSee('[CHỜ DUYỆT]');
        }
        $this->actingAs($admin)->patch($decision, ['status' => 'cancelled'])->assertSessionHasNoErrors();
        $this->actingAs($student->user);
        foreach ($pages as $page) {
            $this->get($page)->assertOk()->assertSee('[ĐÃ HUỶ]')->assertDontSee('[ĐÃ MỞ LỚP]');
        }
        $this->actingAs($other->user)->get($detail)->assertNotFound();
        $this->get(route('student.notices'))->assertOk()->assertDontSee('[ĐÃ HUỶ]');
        $this->assertDatabaseCount('student_notices', 1);
        $notice->forceDelete();
        \App\Services\EnrollmentNotices::backfill();
        \App\Services\EnrollmentNotices::backfill();
        $this->assertDatabaseCount('student_notices', 1);
        $this->actingAs($student->user)->get(route('student.dashboard'))->assertOk()->assertSee('[ĐÃ HUỶ]');
    }

    public function test_makeup_checks_every_students_schedule_again_when_approved(): void
    {
        [$student, $other, $subject, $otherSubject] = $this->classroom();
        $this->travelTo(\Carbon\CarbonImmutable::parse('2026-12-15 08:00', 'Asia/Ho_Chi_Minh'));
        $original = Schedule::where('subject_id', $subject->id)->firstOrFail();
        $conflict = Schedule::where('subject_id', $otherSubject->id)->firstOrFail();
        $teacher = $original->teacher;
        $secondTeacher = Teacher::create([
            'user_id' => User::factory()->create(['role_id' => $teacher->user->role_id])->id,
            'department_id' => $teacher->department_id, 'teacher_code' => 'GV-MAKEUP',
        ]);
        $slot = [
            'day_of_week' => 5, 'start_period' => 1, 'end_period' => 2,
            'start_time' => '06:30', 'end_time' => '08:10', 'room' => 'A101',
        ];
        $original->update($slot + ['starts_on' => '2026-12-17', 'ends_on' => '2026-12-17', 'type' => 'theory']);
        $session = $original->sessions()->forceCreate($slot + ['session_date' => '2026-12-17']);
        $offering = CourseOffering::create([
            'class_id' => $original->class_id, 'subject_id' => $subject->id, 'status' => CourseOffering::OPENED,
        ]);
        foreach ([$student, $other] as $recipient) {
            $enrollment = $recipient->enrollments()->make(['subject_id' => $subject->id]);
            $enrollment->courseOffering()->associate($offering);
            $enrollment->save();
        }

        $conflict->update(['teacher_id' => $secondTeacher->id]);
        $second = $conflict->secondSlot()->forceCreate(array_replace($slot, ['day_of_week' => 6]));
        $planner = app(\App\Services\MakeupScheduling::class);
        $this->assertArrayNotHasKey('2026-12-18|1', $planner->suggestions($session));
        $second->delete();
        $this->assertArrayHasKey('2026-12-18|1', $planner->suggestions($session));

        $conflict->update(['teacher_id' => $secondTeacher->id, 'starts_on' => '2026-12-18', 'type' => 'theory']);
        $otherOffering = CourseOffering::create([
            'class_id' => $conflict->class_id, 'subject_id' => $otherSubject->id, 'status' => CourseOffering::OPENED,
        ]);
        $enrollment = $other->enrollments()->make(['subject_id' => $otherSubject->id]);
        $enrollment->courseOffering()->associate($otherOffering);
        $enrollment->save();
        $busy = $conflict->sessions()->forceCreate(array_replace($slot, [
            'session_date' => '2026-12-18', 'day_of_week' => 6, 'room' => 'B101',
        ]));
        $otherScheduleData = $conflict->getAttributes();
        unset($otherScheduleData['id']);
        $roomBlock = Schedule::create(array_replace($otherScheduleData, ['room' => 'A101']));
        $roomBlock->sessions()->forceCreate($slot + ['session_date' => '2026-12-19']);
        $teacherBlock = Schedule::create(array_replace($otherScheduleData, ['teacher_id' => $teacher->id, 'room' => 'B101']));
        $teacherBlock->sessions()->forceCreate(array_replace($slot, ['session_date' => '2026-12-20', 'room' => 'B101']));

        $teacherForm = route('teacher.makeup.index', ['session_id' => $session->id]);
        $proposalData = ['session_id' => $session->id, 'slot' => '2026-12-18|1', 'reason' => 'Bận công tác'];
        $this->actingAs($secondTeacher->user)->post(route('teacher.makeup.store'), $proposalData)->assertNotFound();
        $this->actingAs($teacher->user)->get(route('teacher.makeup.index'))->assertOk()
            ->assertSee('Môn đang dạy')->assertDontSee('name="session_id"', false);
        $this->get(route('teacher.makeup.index', ['subject_id' => $subject->id]))->assertOk()
            ->assertSee('value="'.$session->id.'"', false);
        $this->get($teacherForm)->assertOk()
            ->assertDontSee('value="2026-12-18|1"', false)
            ->assertDontSee('value="2026-12-19|1"', false)
            ->assertDontSee('value="2026-12-20|1"', false)
            ->assertSee('value="2026-12-18|3"', false);
        $this->postJson(route('teacher.makeup.store'), $proposalData)->assertUnprocessable()->assertJsonValidationErrors('slot');
        $proposalData['slot'] = '2026-12-18|3';
        $this->from($teacherForm)->post(route('teacher.makeup.store'), $proposalData)
            ->assertRedirect(route('teacher.makeup.index'))->assertSessionHasNoErrors();
        $proposal = \App\Models\MakeupRequest::firstOrFail();
        $this->assertSame('2026-12-17', $session->refresh()->session_date);

        $busy->forceFill(['start_period' => 3, 'end_period' => 4, 'start_time' => '08:10', 'end_time' => '10:20'])->save();
        $decision = route('admin.makeup.update', $proposal);
        $this->actingAs($this->administrator())->get(route('admin.makeup.index'))->assertOk()->assertSee('Bận công tác');
        $this->patchJson($decision, ['decision' => 'approved'])->assertUnprocessable()->assertJsonValidationErrors('decision');
        $this->assertSame('2026-12-17', $session->refresh()->session_date);
        $this->assertDatabaseCount('student_notices', 0);

        $busy->delete();
        $this->patch($decision, ['decision' => 'approved'])->assertSessionHasNoErrors();
        $this->assertSame('2026-12-18', $session->refresh()->session_date);
        $this->assertSame(3, (int) $session->start_period);
        $this->assertSame('approved', $proposal->refresh()->status);
        $this->assertDatabaseCount('student_notices', 1);
        $this->patchJson($decision, ['decision' => 'approved'])->assertUnprocessable();
        $notice = \App\Models\StudentNotice::firstOrFail();
        $this->actingAs($other->user)->get(route('student.notices.show', $notice))
            ->assertOk()->assertSee('[LỊCH HỌC BÙ]')->assertSee('18/12/2026')->assertSee('A101');
        $this->get(route('student.dashboard'))->assertOk()->assertSee('[LỊCH HỌC BÙ]');
        $this->get(route('student.notices'))->assertOk()->assertSee('[LỊCH HỌC BÙ]');
        $this->get(route('student.timetable', ['mode' => 'day', 'date' => '2026-12-18', 'scope' => 'registered']))
            ->assertOk()->assertSee('Học bù')->assertSee('A101');
        $this->get(route('student.timetable', ['mode' => 'day', 'date' => '2026-12-17', 'scope' => 'registered']))
            ->assertOk()->assertSee('Tạm ngưng')->assertSee('Học bù 18/12/2026')->assertSee('A101');
        $this->travelBack();
    }

    public function test_schedule_uses_the_credit_component_defined_in_the_subject_catalog(): void
    {
        [$student, , $subject] = $this->classroom();
        $schedule = Schedule::where('subject_id', $subject->id)->firstOrFail();
        $admin = $this->administrator();
        $this->actingAs($admin)->patch(route('admin.subjects.update', $subject), [
            'subject_code' => $subject->subject_code, 'subject_name' => $subject->subject_name,
            'major_id' => $subject->major_id, 'credits' => 4, 'theory_credits' => 3, 'practice_credits' => 1,
        ])->assertSessionHasNoErrors();
        $this->get(route('admin.subjects.index'))->assertOk()->assertSee('<td>4</td>', false)->assertDontSee('3 lý thuyết');
        $this->get(route('admin.subjects.edit', $subject))->assertOk()->assertDontSee('Môn tiên quyết');
        $this->get(route('admin.schedules.create'))->assertOk()->assertSee('Lớp học · Loại giờ');

        $data = [
            'teacher_id' => $schedule->teacher_id, 'class_id' => $student->class_id, 'subject_id' => $subject->id,
            'semester' => 'HK1', 'starts_on' => '2026-12-15', 'day_of_week' => 3,
            'start_period' => 1, 'end_period' => 3, 'type' => 'practice', 'room' => 'A101',
            'component_credits' => 4, 'auto_component' => 1,
        ];
        $this->put(route('admin.schedules.update', $schedule), $data)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('schedules', ['id' => $schedule->id, 'type' => 'practice', 'component_credits' => 1, 'total_periods' => 30]);
    }

    public function test_dated_schedule_generates_real_sessions_and_teacher_attendance(): void
    {
        [$student, , $subject, $otherSubject] = $this->classroom();
        $legacy = Schedule::where('subject_id', $subject->id)->firstOrFail();
        Schedule::where('subject_id', $otherSubject->id)->update(['day_of_week' => 5]);
        $teacher = $legacy->teacher->user;
        $student->enrollments()->create(['subject_id' => $subject->id]);
        CourseOffering::create(['class_id' => $student->class_id, 'subject_id' => $subject->id, 'status' => CourseOffering::OPENED]);
        $payload = [
            'teacher_id' => $legacy->teacher_id, 'class_id' => $legacy->class_id, 'subject_id' => $subject->id,
            'semester' => 'HK1', 'type' => 'theory', 'starts_on' => '2026-12-15', 'component_credits' => 1,
            'day_of_week' => 2, 'start_period' => 1, 'end_period' => 4, 'room' => 'B101',
            'excluded_dates' => '2026-12-28',
        ];
        $admin = $this->administrator();
        $edit = route('admin.schedules.update', $legacy);
        $this->actingAs($admin)->put($edit, $payload)->assertSessionHasNoErrors();
        $this->putJson($edit, $payload + ['second' => ['day_of_week' => 4]])
            ->assertUnprocessable()->assertJsonValidationErrors('second');
        $legacy->refresh();
        $this->assertSame(15, (int) $legacy->total_periods);
        $this->assertSame('2027-01-18', $legacy->ends_on);
        $this->assertSame(4, $legacy->sessions()->count());
        $last = $legacy->sessions()->latest('session_date')->firstOrFail();
        $this->assertSame(3, (int) $last->end_period);
        $this->assertSame('09:00', substr($last->end_time, 0, 5));
        $this->put($edit, $payload)->assertSessionHasNoErrors();
        $this->assertSame($last->id, $legacy->sessions()->latest('session_date')->value('id'));
        $this->postJson(route('admin.schedules.store'), array_replace($payload, ['subject_id' => $otherSubject->id]))
            ->assertUnprocessable()->assertJsonValidationErrors('room');
        $practice = array_replace($payload, ['type' => 'practice', 'subject_id' => $otherSubject->id, 'starts_on' => '2027-02-01']);
        $this->postJson(route('admin.schedules.store'), $practice)->assertUnprocessable()->assertJsonValidationErrors('room');
        $this->assertDatabaseCount('notifications', 0);
        $practice = array_replace($practice, ['room' => 'A101']);
        $this->post(route('admin.schedules.store'), $practice)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('schedules', ['type' => 'practice', 'room' => 'A101', 'total_periods' => 30]);
        $this->assertDatabaseCount('notifications', 1);
        $this->assertSame('2027-02-01', $teacher->notifications()->sole()->data['first_date']);

        $otherTeacher = User::factory()->create(['role_id' => $teacher->role_id]);
        Teacher::create([
            'user_id' => $otherTeacher->id, 'department_id' => $legacy->teacher->department_id, 'teacher_code' => 'GV02',
        ]);
        $this->actingAs($otherTeacher)->get('/teacher')
            ->assertOk()->assertSee('Chưa có thông báo mới về lịch giảng dạy.');
        $this->actingAs($teacher)->get('/teacher')
            ->assertOk()->assertSee('Thông báo lịch giảng dạy')
            ->assertSee($otherSubject->subject_name)->assertSee('01/02/2027')->assertSee('A101')
            ->assertSee(route('teacher.schedules.index', ['date' => '2027-02-01']));
        $this->get(route('teacher.notices.create'))->assertOk()->assertDontSee('Thông báo lịch giảng dạy');

        $this->travelTo(CarbonImmutable::parse('2027-01-18 12:00:00', 'Asia/Ho_Chi_Minh'));
        $this->actingAs($teacher)->get(route('teacher.schedules.index', ['mode' => 'day', 'date' => '2027-01-18']))
            ->assertOk()->assertSee('B101')->assertSee('Tiết 1–3');
        $this->get(route('teacher.attendance.show', $legacy))->assertOk()->assertSee('18/01/2027')->assertDontSee('28/12/2026');
        $mark = route('teacher.attendance.store', $legacy);
        $records = [$student->id => ['status' => 'present']];
        $this->postJson($mark, ['date' => '2026-12-28', 'records' => $records])->assertUnprocessable()->assertJsonValidationErrors('date');
        $this->post($mark, ['date' => '2027-01-18', 'records' => $records])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('student_attendances', ['student_id' => $student->id, 'schedule_session_id' => $last->id]);
        $this->actingAs($admin)->putJson($edit, array_replace($payload, ['excluded_dates' => '2027-01-18']))
            ->assertUnprocessable()->assertJsonValidationErrors('starts_on');
        $this->actingAs($student->user)->get(route('student.timetable', ['mode' => 'day', 'date' => '2027-01-18']))
            ->assertOk()->assertSee('B101')->assertSee('Tiết 1–3');
        $this->travelBack();
    }

    public function test_registration_checks_schedule_without_a_semester_credit_limit(): void
    {
        [$student, , $subject, $otherSubject] = $this->classroom();
        $schedule = Schedule::where('subject_id', $subject->id)->firstOrFail();
        $otherSchedule = $schedule->replicate()->fill(['subject_id' => $otherSubject->id]);
        $otherSchedule->save();
        DB::table('subject_prerequisites')->insert(['subject_id' => $otherSubject->id, 'prerequisite_id' => $subject->id]);
        $target = route('student.enrollments.store', $otherSubject);
        $this->actingAs($student->user)->post(route('student.enrollments.store', $subject))->assertSessionHasNoErrors();
        $message = 'Trùng lịch với môn '.$subject->subject_name.' · Thứ 2, tiết 1–2';
        $this->get(route('student.courses'))->assertOk()->assertSee($message)
            ->assertSee('disabled aria-describedby="conflict-'.$otherSchedule->id.'"', false);
        $this->postJson($target)->assertUnprocessable()->assertJsonPath('errors.enrollment.0', $message);
        $otherSchedule->update(['start_period' => 2, 'end_period' => 4]);
        $this->get(route('student.courses'))->assertOk()->assertSee('Thứ 2, tiết 2');
        $otherSchedule->update(['day_of_week' => 3]);
        $this->get(route('student.courses'))->assertOk()->assertDontSee('disabled aria-describedby="conflict-'.$otherSchedule->id.'"', false);
        $subject->update(['credits' => 15]);
        $otherSubject->update(['credits' => 15]);
        $this->post($target)->assertSessionHasNoErrors();
        DB::table('student_grades')->insert([
            'student_id' => $student->id, 'subject_id' => $subject->id, 'semester' => 'HK trước', 'overall_score' => 5,
        ]);
        $this->get(route('student.grades'))->assertOk()->assertSee('GPA tích lũy')->assertSee('1,50');
    }

    public function test_registration_follows_actual_dates_and_releases_cancelled_slots(): void
    {
        [$student, $other, $subject, $target] = $this->classroom();
        $slot = ['day_of_week' => 2, 'start_period' => 1, 'end_period' => 3,
            'start_time' => '06:30', 'end_time' => '09:00', 'room' => 'B102'];
        foreach ([$subject, $target] as $item) {
            $schedule = Schedule::where('subject_id', $item->id)->sole();
            $schedule->update(['starts_on' => '2026-12-21', 'semester' => 'HK1']);
            $schedule->sessions()->forceCreate($slot + ['session_date' => $item === $subject ? '2026-12-21' : '2026-12-28']);
        }
        $courses = route('student.courses');
        $this->actingAs($student->user)->post(route('student.enrollments.store', $subject))->assertSessionHasNoErrors();
        $this->get($courses)->assertOk()->assertDontSee('Trùng lịch với môn');
        $admin = $this->administrator();
        $decision = route('admin.enrollments.decision', ['schoolClass' => $student->class_id, 'subject' => $subject]);
        $this->actingAs($admin)->patch($decision, ['status' => 'opened'])->assertSessionHasNoErrors();
        $schedule->sessions()->update(['session_date' => '2026-12-21']);
        $message = 'Trùng lịch với môn '.$subject->subject_name.' · Thứ 2, tiết 1–3';
        $this->actingAs($student->user)->get($courses)->assertOk()->assertSee($message);
        $this->postJson(route('student.enrollments.store', $target), ['class_id' => $other->class_id])
            ->assertUnprocessable()->assertJsonPath('errors.enrollment.0', $message);
        $this->actingAs($admin)->patch($decision, ['status' => 'cancelled'])->assertSessionHasNoErrors();
        $this->actingAs($student->user)->get($courses)->assertOk()->assertDontSee('Trùng lịch với môn');
        $this->post(route('student.enrollments.store', $target), ['class_id' => $other->class_id])->assertSessionHasNoErrors();
    }

    public function test_grade_deadline_history_and_confirmed_exam_exclusion(): void
    {
        [$student, , $subject] = $this->classroom();
        $schedule = Schedule::where('subject_id', $subject->id)->firstOrFail();
        $teacher = $schedule->teacher->user;
        $student->enrollments()->create(['subject_id' => $subject->id]);
        $offering = CourseOffering::create([
            'class_id' => $student->class_id, 'subject_id' => $subject->id, 'status' => CourseOffering::OPENED,
        ]);
        $this->travelTo(\Carbon\CarbonImmutable::parse('2026-12-14 12:00', 'Asia/Ho_Chi_Minh'));
        $semester = 'HK1';
        $schedule->update(['semester' => $semester]);
        $deadline = route('admin.records.grades.deadline', $schedule);
        $scores = ['attendance_score' => 9, 'midterm_score' => 7, 'final_score' => 9];
        $payload = ['semester' => $semester, 'records' => [$student->id => $scores]];
        $admin = $this->administrator();
        $this->actingAs($admin)->patch($deadline, ['semester' => $semester, 'entry_deadline' => '2026-12-14T11:59'])
            ->assertSessionHasNoErrors();
        $this->actingAs($teacher)->getJson(route('teacher.records.grades.template', $schedule))
            ->assertUnprocessable()->assertJsonValidationErrors('workbook');
        $this->actingAs($admin)->patch($deadline, ['semester' => $semester, 'entry_deadline' => null])->assertSessionHasNoErrors();
        $this->actingAs($teacher);
        $this->importTestGrades($schedule, 50, array_values($scores));
        $grade = StudentGrade::firstOrFail();
        $this->assertDatabaseHas('grade_changes', ['student_grade_id' => $grade->id, 'user_id' => $teacher->id]);
        $this->actingAs($admin)->get(route('admin.records.grades.deadline.show', $schedule))->assertOk()->assertSee('Hạn nhập điểm');
        $this->patchJson("/admin/grades/{$grade->id}", $scores)->assertNotFound();
        $this->postJson("/admin/schedules/{$schedule->id}/grades", $payload)->assertNotFound();

        $exclude = route('teacher.attendance.exam-exclusion', [$schedule, $student]);
        $this->actingAs($teacher)->patchJson($exclude, ['excluded' => true])->assertUnprocessable();
        $this->post(route('teacher.attendance.store', $schedule), [
            'date' => '2026-12-14', 'records' => [$student->id => ['status' => 'absent', 'note' => 'Nghỉ ốm']],
        ])->assertSessionHasNoErrors();
        $this->get(route('teacher.attendance.show', $schedule))->assertOk()->assertSee('Xác nhận cấm thi');
        $this->patch($exclude, ['excluded' => true])->assertSessionHasNoErrors();
        $this->actingAs($admin)->get(route('admin.attendance.index'))->assertOk()->assertDontSee('Nghỉ ốm');
        $this->get(route('admin.attendance.index', ['class_id' => $student->class_id]))
            ->assertOk()->assertSee($student->student_code)->assertSee('Nghỉ ốm');
        $this->assertDatabaseHas('exam_exclusions', ['course_offering_id' => $offering->id, 'student_id' => $student->id]);
        $this->actingAs($student->user)->get(route('student.attendance'))->assertOk()->assertSee('Giảng viên đã xác nhận cấm thi.');
        $this->actingAs($teacher)->patch($exclude, ['excluded' => false])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('exam_exclusions', 0);
        $this->travelBack();
    }

    public function test_admin_can_open_a_student_and_see_only_their_enrolled_schedule(): void
    {
        [$student, $other, $subject, $otherSubject] = $this->classroom();
        $student->enrollments()->create(['subject_id' => $subject->id, 'status' => StudentEnrollment::APPROVED]);
        $schedule = Schedule::where('subject_id', $subject->id)->firstOrFail();
        $schedule->replicate()->fill(['class_id' => $other->class_id, 'room' => 'ROOM-OTHER-CLASS'])->save();
        $schedule->replicate()->fill(['subject_id' => $otherSubject->id, 'room' => 'ROOM-NOT-ENROLLED'])->save();

        $admin = User::factory()->create(['role_id' => Role::create(['name' => 'Admin'])->id]);
        $detail = route('admin.students.show', ['student' => $student, 'keyword' => $student->student_code]);

        $this->actingAs($admin)
            ->get(route('admin.students.index', ['keyword' => $student->student_code]))
            ->assertOk()->assertSee('href="'.$detail.'"', false);
        $this->get($detail)->assertOk()
            ->assertSee($student->user->name)
            ->assertSee($subject->subject_name)
            ->assertSee('ROOM-A')
            ->assertDontSee('ROOM-OTHER-CLASS')
            ->assertDontSee('ROOM-NOT-ENROLLED')
            ->assertDontSee($otherSubject->subject_name);
        $this->get(route('admin.students.show', $other))
            ->assertOk()->assertSee('Sinh viên này chưa đăng ký môn học nào.');
        $this->actingAs($student->user)->get($detail)->assertForbidden();
    }

    public function test_timetable_only_shows_registered_lessons_even_with_old_class_links(): void
    {
        [$student, $other, $subject, $otherSubject] = $this->classroom();
        CourseOffering::create(['class_id' => $student->class_id, 'subject_id' => $subject->id, 'status' => CourseOffering::OPENED, 'minimum_enrollment' => 1]);
        $other->enrollments()->create(['subject_id' => $otherSubject->id]);
        $this->actingAs($student->user);
        $this->get(route('student.dashboard'))->assertOk()->assertSee($student->student_code);
        $this->get(route('student.courses'))->assertOk()->assertSee($subject->subject_name)->assertSee($otherSubject->subject_name);
        $this->get(route('student.timetable'))->assertOk()->assertDontSee('ROOM-A')->assertDontSee('ROOM-B');
        $this->get(route('student.timetable', ['scope' => 'class']))->assertOk()
            ->assertDontSee('ROOM-A')->assertDontSee('Phạm vi')->assertDontSee('ROOM-B');
        $this->post(route('student.enrollments.store', $subject))->assertSessionHasNoErrors();
        $this->get(route('student.timetable', ['day' => 3]))->assertOk()->assertDontSee('ROOM-A');
        $this->get(route('student.timetable', ['mode' => 'week', 'scope' => 'class', 'date' => '2026-12-09']))
            ->assertOk()->assertSee('Thứ 2')->assertSee('Chủ nhật')->assertSee('ROOM-A')
            ->assertSee(route('student.timetable', ['mode' => 'week', 'date' => '2026-12-16']));
        $this->get(route('student.timetable', ['mode' => 'day', 'date' => '2026-12-08']))
            ->assertOk()->assertSee('Lịch ngày 08/12/2026')->assertDontSee('ROOM-A')->assertDontSee('Chủ nhật');
        $this->post(route('student.enrollments.store', $otherSubject))->assertNotFound();
        $register = route('student.enrollments.store', $subject);
        $this->post($register)->assertRedirect(route('student.enrollments'));
        $this->post($register)->assertRedirect(route('student.enrollments'));
        $this->assertDatabaseCount('student_enrollments', 2);
        $this->get(route('student.enrollments'))->assertOk()->assertSee($subject->subject_name);
        $this->delete(route('student.enrollments.destroy', $otherSubject));
        $this->assertDatabaseHas('student_enrollments', ['student_id' => $other->id, 'subject_id' => $otherSubject->id]);
        $this->deleteJson(route('student.enrollments.destroy', $subject))->assertUnprocessable();
        $this->assertDatabaseHas('student_enrollments', [
            'student_id' => $student->id, 'subject_id' => $subject->id, 'status' => StudentEnrollment::APPROVED,
        ]);
    }

    public function test_calendar_includes_only_the_requested_weekly_slot(): void
    {
        [$student, , $subject] = $this->classroom();
        $schedule = Schedule::where('subject_id', $subject->id)->sole();
        $schedule->secondSlot()->forceCreate([
            'day_of_week' => 8, 'start_period' => 4, 'end_period' => 6,
            'start_time' => '09:30:00', 'end_time' => '12:00:00', 'room' => 'A101',
        ]);
        $sunday = \Carbon\CarbonImmutable::parse('2026-12-20');
        $this->assertSame(['A101'], Schedule::calendar(Schedule::query(), $sunday, $sunday)->pluck('room')->all());
        $week = Schedule::calendar(Schedule::whereKey($schedule->id), $sunday->startOfWeek(), $sunday);
        $this->assertSame(['ROOM-A', 'A101'], $week->pluck('room')->all());
    }

    public function test_registration_blocks_clock_overlap_across_different_period_numbers(): void
    {
        [$student, $other, $subject, $target] = $this->classroom();
        $candidate = Schedule::where('subject_id', $target->id)->sole();
        $candidate->update(['start_period' => 3, 'end_period' => 5, 'start_time' => '08:10:00', 'end_time' => '11:10:00']);
        $this->actingAs($student->user)->post(route('student.enrollments.store', $subject))->assertSessionHasNoErrors();
        $url = route('student.enrollments.store', $target);
        $this->get(route('student.courses'))->assertOk()->assertSee('08:10–08:40');
        $this->postJson($url, ['class_id' => $other->class_id])->assertUnprocessable()->assertJsonValidationErrors('enrollment');
        $candidate->update(['start_time' => '08:40:00']);
        $this->postJson($url, ['class_id' => $other->class_id])->assertRedirect()->assertSessionHasNoErrors();
    }

    public function test_weekly_second_room_is_reserved_for_both_schedule_forms(): void
    {
        [, , $subject, $target] = $this->classroom();
        $schedule = Schedule::where('subject_id', $subject->id)->sole();
        $schedule->secondSlot()->forceCreate([
            'day_of_week' => 3, 'start_period' => 1, 'end_period' => 3,
            'start_time' => '06:30:00', 'end_time' => '09:00:00', 'room' => 'A101',
        ]);
        $other = Schedule::where('subject_id', $target->id)->sole();
        $payload = array_replace($other->getAttributes(), [
            'day_of_week' => 3, 'end_period' => 3, 'room' => 'A101', 'start_time' => '06:30', 'end_time' => '09:00',
        ]);
        $url = route('admin.schedules.update', $other);
        $this->actingAs($this->administrator())->putJson($url, $payload)->assertUnprocessable()->assertJsonValidationErrors('room');
        $this->putJson($url, array_replace($payload, ['type' => 'theory', 'semester' => 'HK1', 'starts_on' => '2026-12-14']))
            ->assertUnprocessable()->assertJsonValidationErrors('room');
    }

    public function test_registration_lists_weekly_times_once_per_class(): void
    {
        [$student, , $subject] = $this->classroom();
        $schedule = Schedule::where('subject_id', $subject->id)->sole();
        $schedule->secondSlot()->forceCreate([
            'day_of_week' => 8, 'start_period' => 4, 'end_period' => 6,
            'start_time' => '09:30:00', 'end_time' => '12:00:00', 'room' => 'A101',
        ]);
        $this->actingAs($student->user)->get(route('student.courses'))->assertOk()
            ->assertSeeInOrder(['Lịch học', $subject->subject_name, 'Thứ 2 · Tiết 1–2', '07:00–08:40',
                'Chủ nhật · Tiết 4–6', '09:30–12:00'])
            ->assertViewHas('classes', fn ($classes) => $classes->count() === 2);
    }

    public function test_students_can_register_for_another_class_in_their_major(): void
    {
        [$student, $other, $subject, $otherSubject] = $this->classroom();
        $schedule = Schedule::where('subject_id', $otherSubject->id)->firstOrFail();
        $offering = CourseOffering::create([
            'class_id' => $other->class_id, 'subject_id' => $otherSubject->id,
            'status' => CourseOffering::OPENED, 'capacity' => 1,
        ]);

        $this->actingAs($student->user)->get(route('student.courses'))
            ->assertOk()->assertSee($otherSubject->subject_name);
        $this->post(route('student.enrollments.store', $otherSubject), ['class_id' => $other->class_id])
            ->assertRedirect(route('student.enrollments'))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('student_enrollments', [
            'student_id' => $student->id, 'course_offering_id' => $offering->id, 'status' => StudentEnrollment::APPROVED,
        ]);
        $this->get(route('student.timetable', ['scope' => 'registered']))
            ->assertOk()->assertSee('ROOM-B')->assertDontSee('ROOM-A');
        CourseOffering::create(['class_id' => $student->class_id, 'subject_id' => $subject->id, 'status' => CourseOffering::OPENED]);
        $this->get(route('student.timetable'))->assertOk()->assertSee('LB · MHB')->assertSee('ROOM-B')->assertDontSee('ROOM-A');
        $this->get(route('student.timetable', ['scope' => 'class']))->assertOk()
            ->assertSee('LB · MHB')->assertSee('ROOM-B')->assertDontSee('ROOM-A')->assertDontSee('Tham khảo')
            ->assertViewHas('schedules', fn ($rows) => $rows->count() === 1);
        $this->get(route('student.dashboard'))->assertOk()->assertViewHas('weeklySessions', 1);
        $this->actingAs($this->administrator())->get(route('admin.students.show', $student))
            ->assertOk()->assertSee('ROOM-B');
        $this->actingAs($schedule->teacher->user)->get(route('teacher.attendance.show', $schedule))
            ->assertOk()->assertSee($student->student_code);
        $this->actingAs($other->user)->postJson(route('student.enrollments.store', $otherSubject), ['class_id' => $other->class_id])
            ->assertUnprocessable()->assertJsonValidationErrors('enrollment');

        $newMajor = Major::create([
            'department_id' => $other->schoolClass->department_id, 'major_code' => 'OTHER', 'major_name' => 'Ngành khác',
        ]);
        $other->schoolClass->update(['major_id' => $newMajor->id]);
        $this->get(route('student.courses'))->assertOk()->assertDontSee($subject->subject_name);
        $this->post(route('student.enrollments.store', $subject), ['class_id' => $student->class_id])->assertNotFound();
    }

    public function test_archived_students_keep_their_records_and_can_be_restored(): void
    {
        [$student, , $subject] = $this->classroom();
        $student->user->update(['password' => 'test-password']);
        $enrollment = $student->enrollments()->create(['subject_id' => $subject->id]);
        $admin = $this->administrator();
        $index = route('admin.students.index', ['keyword' => $student->student_code]);
        $restore = route('admin.students.restore', $student);

        $this->actingAs($admin)->delete('/admin/students/'.$student->id)->assertRedirect();
        $this->assertSoftDeleted($student);
        $this->assertDatabaseHas('users', ['id' => $student->user_id]);
        $this->assertDatabaseHas('student_enrollments', ['id' => $enrollment->id]);
        $this->get($index)->assertOk()->assertDontSee($restore);
        $this->get(route('admin.students.index', ['archived' => 1, 'keyword' => $student->student_code]))
            ->assertOk()->assertSee($restore);

        $this->actingAs($student->user)->get(route('student.dashboard'))->assertRedirect(route('login'));
        $credentials = ['email' => $student->user->email, 'password' => 'test-password'];
        $this->post(route('login'), $credentials)->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($admin)->patch($restore)->assertRedirect();
        $this->assertNotSoftDeleted($student);
        $this->post(route('logout'));
        $this->post(route('login'), $credentials)->assertRedirect(route('student.dashboard'));
    }

    public function test_admin_can_update_personal_details_but_cannot_change_role_from_profile(): void
    {
        [$student] = $this->classroom();
        $admin = $this->administrator();
        $profile = [
            'name' => 'Quản trị viên cập nhật',
            'phone' => '0901112233',
            'gender' => 'Nam',
            'date_of_birth' => '2000-01-01',
            'address' => 'TP. Hồ Chí Minh',
        ];

        $this->actingAs($student->user)->patchJson(route('admin.profile.update'), $profile)->assertForbidden();
        $this->actingAs($admin)->get(route('admin.profile'))->assertOk()
            ->assertSee('Lưu thay đổi')->assertDontSee('name="role_id"', false);
        $this->patchJson(route('admin.profile.update'), $profile + [
            'role' => 'Student', 'role_id' => $student->user->role_id,
        ])->assertUnprocessable()->assertJsonValidationErrors(['role', 'role_id']);
        $this->assertSame($admin->name, $admin->fresh()->name);

        $this->patch(route('admin.profile.update'), $profile + ['user_id' => $student->user_id])
            ->assertRedirect(route('admin.profile'))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', $profile + ['id' => $admin->id, 'role_id' => $admin->role_id]);
        $this->assertNotSame($profile['name'], $student->user->fresh()->name);
    }

    public function test_teacher_can_view_and_update_only_their_own_personal_profile(): void
    {
        [$student, , $subject] = $this->classroom();
        $teacher = Schedule::where('subject_id', $subject->id)->firstOrFail()->teacher;
        $this->actingAs($student->user)->get(route('teacher.profile'))->assertForbidden();
        $this->actingAs($teacher->user)->get(route('teacher.profile'))
            ->assertOk()->assertSee('Thông tin cá nhân')->assertSee($teacher->teacher_code);
        $this->patch(route('teacher.profile.update'), [
            'name' => 'Giảng viên mẫu',
            'phone' => '0901112233',
            'gender' => null,
            'date_of_birth' => null,
            'address' => null,
            'user_id' => $student->user_id,
            'department_id' => 999,
        ])->assertRedirect(route('teacher.profile'));
        $this->assertDatabaseHas('teachers', [
            'id' => $teacher->id, 'user_id' => $teacher->user_id,
            'department_id' => $teacher->department_id, 'phone' => '0901112233',
        ]);
        \Illuminate\Support\Facades\Storage::fake('local');
        $profile = [
            'name' => 'Giảng viên mẫu', 'phone' => '0901112233',
            'gender' => null, 'date_of_birth' => null, 'address' => null,
        ];
        $image = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aP9sAAAAASUVORK5CYII=');
        $photo = fn () => \Illuminate\Http\UploadedFile::fake()->createWithContent('avatar.png', $image);
        $this->patch(route('teacher.profile.update'), $profile + ['photo' => $photo()])->assertSessionHasNoErrors();
        $firstPhoto = $teacher->user->fresh()->profile_photo_path;
        \Illuminate\Support\Facades\Storage::disk('local')->assertExists($firstPhoto);
        $this->actingAs(auth()->user()->fresh())->get(route('profile.photo'))->assertOk();
        $this->patch(route('teacher.profile.update'), $profile + ['photo' => $photo()])->assertSessionHasNoErrors();
        \Illuminate\Support\Facades\Storage::disk('local')->assertMissing($firstPhoto);
        $this->actingAs($student->user)->get(route('profile.photo'))->assertNotFound();
        $this->patch(route('student.profile.update'), array_replace($profile, ['name' => $student->user->name, 'phone' => null, 'photo' => $photo()]))
            ->assertSessionHasNoErrors();
        $this->actingAs(auth()->user()->fresh())->get(route('profile.photo'))->assertOk();
        $this->actingAs($teacher->user);

        $this->assertSame('Giảng viên mẫu', $teacher->user->fresh()->name);
        $this->assertNull($student->fresh()->phone);
        $this->get(route('student.profile'))->assertForbidden();
    }

    public function test_profile_and_password_updates_apply_only_to_the_current_user(): void
    {
        [$student, $other] = $this->classroom();
        $this->actingAs($student->user);
        $this->get(route('student.profile'))->assertOk()->assertSee($student->student_code);
        $this->patch(route('student.profile.update'), [
            'name' => 'Tên cập nhật', 'phone' => '0123456789', 'gender' => 'Nữ',
            'date_of_birth' => '2005-01-01', 'address' => null, 'student_id' => $other->id, 'class_id' => $other->class_id,
        ])->assertRedirect(route('student.profile'));
        $this->assertDatabaseHas('students', ['id' => $student->id, 'class_id' => $student->class_id, 'phone' => '0123456789']);
        $this->assertDatabaseMissing('students', ['id' => $other->id, 'phone' => '0123456789']);
        $this->assertDatabaseHas('users', ['id' => $student->user_id, 'name' => 'Tên cập nhật']);
        $this->get(route('student.password'))->assertOk();
        $this->patch(route('student.password.update'), [
            'current_password' => 'wrong-password', 'password' => 'test-new-password', 'password_confirmation' => 'test-new-password',
        ])->assertSessionHasErrors('current_password');
        $this->patch(route('student.password.update'), [
            'current_password' => 'password', 'password' => 'test-new-password', 'password_confirmation' => 'test-new-password',
        ])->assertRedirect(route('student.password'))->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('test-new-password', $student->user->fresh()->password));
        $this->assertTrue(Hash::check('password', $other->user->fresh()->password));
        $this->post(route('logout'))->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_learning_records_and_notices_are_scoped_to_the_student(): void
    {
        [$student, $other, $subject, $otherSubject] = $this->classroom();
        DB::table('student_attendances')->insert([
            ['student_id' => $student->id, 'subject_id' => $subject->id, 'session_date' => '2026-12-01', 'start_period' => 1, 'status' => 'present'],
            ['student_id' => $other->id, 'subject_id' => $otherSubject->id, 'session_date' => '2026-12-01', 'start_period' => 1, 'status' => 'late'],
        ]);
        DB::table('student_grades')->insert([
            ['student_id' => $student->id, 'subject_id' => $subject->id, 'semester' => 'HK1', 'overall_score' => 9.5],
            ['student_id' => $student->id, 'subject_id' => $subject->id, 'semester' => 'HK2', 'overall_score' => 7.5],
            ['student_id' => $other->id, 'subject_id' => $otherSubject->id, 'semester' => 'HK1', 'overall_score' => 4.3],
        ]);
        $classNotice = DB::table('student_notices')->insertGetId([
            'class_id' => $student->class_id, 'title' => 'Thông báo đúng lớp', 'body' => 'Nội dung thuộc lớp.', 'published_at' => now(),
        ]);
        $privateNotice = DB::table('student_notices')->insertGetId([
            'student_id' => $other->id, 'title' => 'Thông báo riêng', 'body' => 'Nội dung riêng.', 'published_at' => now(),
        ]);
        $futureNotice = DB::table('student_notices')->insertGetId([
            'title' => 'Thông báo tương lai', 'body' => 'Nội dung chưa công bố.', 'published_at' => now()->addDay(),
        ]);
        $this->actingAs($student->user)
            ->get(route('student.attendance'))->assertOk()->assertSee('Có mặt')->assertDontSee('100,0%')->assertDontSee($otherSubject->subject_name);
        $this->get(route('student.grades'))->assertOk()
            ->assertSeeInOrder(['HK2', '7,50', 'Điểm trung bình học kỳ', 'HK1', '9,50', 'Điểm trung bình học kỳ'])
            ->assertDontSee('Chọn học kỳ')->assertDontSee($otherSubject->subject_name);
        $this->get(route('student.notices'))->assertOk()->assertSee('Thông báo đúng lớp')->assertDontSee('Thông báo riêng')->assertDontSee('Thông báo tương lai');
        $this->get(route('student.notices.show', $classNotice))->assertOk()->assertSee('Nội dung thuộc lớp.');
        $this->get(route('student.notices.show', $privateNotice))->assertNotFound();
        $this->get(route('student.notices.show', $futureNotice))->assertNotFound();
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('protectedClassRecords')]
    public function test_admin_cannot_cancel_a_class_with_learning_records(bool $attendance, bool $grades, string $reason, bool $legacy = false, bool $second = false): void
    {
        [$student, , $subject] = $this->classroom();
        $schedule = Schedule::where('subject_id', $subject->id)->sole();
        $schedule->update(['semester' => 'HK1']);
        $this->actingAs($student->user)->post(route('student.enrollments.store', $subject))->assertSessionHasNoErrors();
        $offering = $student->enrollments()->sole()->courseOffering;
        $url = route('admin.enrollments.decision', ['schoolClass' => $student->class_id, 'subject' => $subject]);
        $this->actingAs($this->administrator())->patch($url, ['status' => 'opened'])->assertSessionHasNoErrors();
        $page = route('admin.enrollments.index', ['keyword' => $subject->subject_code]);
        $key = ['student_id' => $student->id, 'subject_id' => $subject->id];
        DB::table('student_grades')->insert($key + ['semester' => 'HK2', 'final_score' => 8]);
        $this->get($page)->assertOk()->assertDontSee('Không thể hủy lớp')->assertDontSee('value="cancelled" disabled', false);
        if ($second) {
            $schedule->secondSlot()->forceCreate([
                'day_of_week' => 3, 'start_period' => 1, 'end_period' => 3,
                'start_time' => '06:30:00', 'end_time' => '09:00:00', 'room' => 'A101',
            ]);
        }
        if ($attendance) {
            DB::table('student_attendances')->insert($key + [
                'course_offering_id' => $legacy ? null : $offering->id, 'session_date' => $second ? '2026-12-15' : '2026-12-14', 'start_period' => 1, 'status' => 'present',
            ]);
        }
        if ($grades) {
            DB::table('student_grades')->insert($key + ['semester' => 'HK1', 'midterm_score' => 0]);
        }
        $message = 'Không thể hủy lớp vì đã có dữ liệu '.$reason.'.';
        $this->get($page)->assertOk()->assertSee('value="cancelled" disabled', false)->assertSee($message);
        $this->patchJson($url, ['status' => 'cancelled', 'schedule_id' => $schedule->id])
            ->assertUnprocessable()->assertJsonValidationErrors(['status' => $message]);
        $this->assertSame(CourseOffering::OPENED, $offering->refresh()->status);
        $this->assertNull($schedule->refresh()->cancelled_at);
        $this->actingAs($student->user)->get(route('student.notices'))->assertOk()->assertSee('[ĐÃ MỞ LỚP]');
    }

    public static function protectedClassRecords(): array
    {
        return [
            [true, false, 'điểm danh'],
            [true, false, 'điểm danh', true],
            [true, false, 'điểm danh', true, true],
            [false, true, 'điểm số'],
            [true, true, 'điểm danh và điểm số'],
        ];
    }

    public function test_admin_decides_the_whole_class_only_after_it_reaches_the_minimum(): void
    {
        [$student, , $subject] = $this->classroom();
        $target = ['schoolClass' => $student->class_id, 'subject' => $subject];
        $decision = route('admin.enrollments.decision', $target);
        $settings = route('admin.enrollments.settings', $target);
        $register = route('student.enrollments.store', $subject);
        $timetable = route('student.timetable', ['scope' => 'registered']);

        $admin = $this->administrator();
        $this->actingAs($admin)->patch($settings, ['capacity' => 3])->assertSessionHasNoErrors();
        $this->get(route('admin.enrollments.index', ['keyword' => $subject->subject_code]))->assertOk()->assertSee('Thiếu 1 sinh viên');
        $this->patchJson($decision, ['status' => 'opened'])->assertUnprocessable()->assertJsonValidationErrors('status');

        $this->actingAs($student->user)->post($register)->assertRedirect()->assertSessionHas('status', 'Đã giữ chỗ. Lớp học phần đang chờ xét mở.');
        $enrollment = $student->enrollments()->firstOrFail();
        $this->assertSame(StudentEnrollment::APPROVED, $enrollment->status);
        $this->get($timetable)->assertOk()->assertDontSee('ROOM-A');
        $this->patch($decision, ['status' => 'opened'])->assertForbidden();
        $this->actingAs($admin)->get(route('admin.enrollments.index', ['keyword' => $subject->subject_code]))->assertOk()->assertSee('Đủ điều kiện mở');
        $this->patch($decision, ['status' => 'opened'])->assertSessionHasNoErrors();
        $this->actingAs($student->user)->get($timetable)->assertOk()->assertSee('ROOM-A');
        $this->get(route('student.enrollments'))->assertOk()
            ->assertSee('Đã khóa hủy đăng ký')
            ->assertDontSee('aria-label="Hủy đăng ký '.$subject->subject_name.'"', false);
        $this->deleteJson(route('student.enrollments.destroy', $subject))
            ->assertUnprocessable()->assertJsonValidationErrors('status');
        $this->assertSame(StudentEnrollment::APPROVED, $enrollment->refresh()->status);
        $this->actingAs($admin)->patch($decision, ['status' => 'cancelled'])->assertSessionHasNoErrors();
        $this->get(route('admin.enrollments.index', ['keyword' => $subject->subject_code]))
            ->assertOk()->assertDontSee($subject->subject_name);
        $this->get(route('admin.enrollments.index', ['keyword' => $subject->subject_code, 'status' => CourseOffering::CANCELLED]))
            ->assertOk()->assertSee($subject->subject_name);
        $this->actingAs($student->user)->get($timetable)->assertOk()->assertDontSee('ROOM-A');
        $this->get(route('student.enrollments'))->assertOk()->assertSee('Đã hủy lớp');
        $this->postJson($register)->assertUnprocessable()->assertJsonValidationErrors('enrollment');
        $this->assertSame(1, $enrollment->courseOffering->occupied()->count());
    }

    public function test_admin_can_group_and_filter_course_classes_by_department(): void
    {
        [$student, $other, $subject, $otherSubject] = $this->classroom();
        $department = Department::create(['department_code' => 'KT', 'department_name' => 'Kinh tế']);
        $other->schoolClass->update(['department_id' => $department->id]);

        $this->actingAs($this->administrator())->get(route('admin.enrollments.index'))
            ->assertOk()->assertSee('Khoa Công nghệ thông tin')->assertSee('Khoa Kinh tế');
        $this->get(route('admin.enrollments.index', ['department_id' => $department->id]))
            ->assertOk()->assertSee('Khoa Kinh tế')->assertSee($otherSubject->subject_name)
            ->assertDontSee('Khoa Công nghệ thông tin')->assertDontSee($subject->subject_name);
        $this->get(route('admin.enrollments.index', ['department_id' => $student->schoolClass->department_id]))
            ->assertOk()->assertSee($subject->subject_name)->assertDontSee($otherSubject->subject_name);
    }

    public function test_fifo_confirms_first_seats_rejects_overflow_and_releases_cancellations(): void
    {
        [$first, $otherClass, $subject] = $this->classroom();
        $admin = $this->administrator();
        $settings = route('admin.enrollments.settings', ['schoolClass' => $first->class_id, 'subject' => $subject]);
        $this->actingAs($admin)->patch($settings, ['minimum' => 1, 'capacity' => 2])
            ->assertSessionHasNoErrors();
        $this->get(route('admin.enrollments.index'))->assertOk()->assertSee('Số chỗ tối đa');
        $second = Student::create([
            'user_id' => User::factory()->create(['role_id' => $first->user->role_id])->id,
            'class_id' => $first->class_id, 'student_code' => 'SVA02',
        ]);
        $third = Student::create([
            'user_id' => User::factory()->create(['role_id' => $first->user->role_id])->id,
            'class_id' => $first->class_id, 'student_code' => 'SVA03',
        ]);
        $register = route('student.enrollments.store', $subject);
        $this->actingAs($first->user)->post($register)->assertSessionHasNoErrors();
        $this->post($register)->assertSessionHasNoErrors();
        $this->actingAs($second->user)->post($register)->assertSessionHasNoErrors();
        $one = $first->enrollments()->firstOrFail();
        $two = $second->enrollments()->firstOrFail();
        $this->assertSame(1, $one->queue_position);
        $this->assertSame(2, $two->queue_position);
        $this->assertSame(StudentEnrollment::APPROVED, $one->status);
        $this->assertSame(StudentEnrollment::APPROVED, $two->status);

        $this->actingAs($third->user)->get(route('student.courses'))->assertOk()->assertSee('2/2')->assertSee('Lớp đã đầy');
        $this->postJson($register)->assertUnprocessable()->assertJsonValidationErrors('enrollment');
        $this->assertSame(0, $third->enrollments()->count());
        $this->actingAs($otherClass->user)->postJson($register)->assertNotFound();
        $this->actingAs($admin)->patchJson($settings, ['minimum' => 1, 'capacity' => 1])
            ->assertUnprocessable()->assertJsonValidationErrors('capacity');

        $this->actingAs($first->user)->delete(route('student.enrollments.destroy', $subject))->assertSessionHasNoErrors();
        $this->actingAs($third->user)->post($register)->assertSessionHasNoErrors();
        $three = $third->enrollments()->firstOrFail();
        $this->assertSame(3, $three->queue_position);
        $this->assertSame(StudentEnrollment::APPROVED, $three->status);
        $this->assertSame(2, CourseOffering::withOccupiedCount()->firstOrFail()->occupied_count);
    }

    public function test_teacher_can_preview_and_confirm_grade_workbook_for_the_assigned_class(): void
    {
        [$student, $other, $subject] = $this->classroom();
        $schedule = Schedule::where('subject_id', $subject->id)->firstOrFail();
        $schedule->update(['semester' => 'HK1 (2026 - 2027)']);
        $offering = CourseOffering::create([
            'class_id' => $student->class_id, 'subject_id' => $subject->id, 'status' => CourseOffering::OPENED,
        ]);
        $registration = $student->enrollments()->make(['subject_id' => $subject->id]);
        $registration->courseOffering()->associate($offering);
        $registration->save();

        $grades = route('teacher.records.grades', $schedule);
        $upload = route('teacher.records.grades.import', $schedule);
        $confirm = route('teacher.records.grades.confirm', $schedule);
        $this->actingAs($other->user)->get(route('teacher.records.grades.template', $schedule))->assertForbidden();
        $download = $this->actingAs($schedule->teacher->user)
            ->get(route('teacher.records.grades.template', $schedule))->assertOk();
        $template = tempnam(sys_get_temp_dir(), 'grades-');
        $file = tempnam(sys_get_temp_dir(), 'grades-');
        file_put_contents($template, $download->streamedContent());
        $book = (new \PhpOffice\PhpSpreadsheet\Reader\Xlsx)->load($template);
        $sheet = $book->getActiveSheet();
        $this->assertSame('F', $sheet->getHighestDataColumn());
        $this->assertSame('D3', $sheet->getFreezePane());
        $this->assertSame('Họ và tên đệm', $sheet->getCell('B2')->getValue());
        $this->assertSame('Tên', $sheet->getCell('C2')->getValue());
        $this->assertSame($student->user->name, trim($sheet->getCell('B3')->getValue().' '.$sheet->getCell('C3')->getValue()));
        $send = function () use ($book, $file, $grades, $upload) {
            (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($book))->save($file);

            return $this->from($grades)->post($upload, [
                'workbook' => new \Illuminate\Http\UploadedFile($file, 'bang-diem.xlsx', null, null, true),
            ]);
        };

        try {
            $sheet->setCellValue('C1', 'WRONG');
            $send()->assertSessionHasErrors(['workbook' => 'Dòng 1: Mẫu không khớp môn, lớp hoặc học kỳ của bảng điểm đang mở.']);
            $sheet->setCellValue('C1', 'Mã Lớp : '.$schedule->schoolClass->class_code);
            $sheet->setCellValue('E1', 'Hệ (4,5)');
            $send()->assertSessionHasErrors(['workbook' => 'Dòng 1 (ô E1): Chỉ chấp nhận Hệ(5,5) hoặc Hệ(4,6).']);
            $sheet->setCellValue('E1', 'Hệ(4,6)');
            $sheet->setCellValue('E2', 'Sai tiêu đề');
            $send()->assertSessionHasErrors(['workbook' => 'Dòng 2: Tiêu đề cột không đúng mẫu bảng điểm.']);
            $sheet->setCellValue('E2', 'Giữa kỳ');
            $sheet->setCellValue('D3', '10,5');
            $sheet->setCellValue('A4', $other->student_code);
            $sheet->setCellValue('D4', '8');
            $send()->assertSessionHasErrors([
                'workbook' => 'Dòng 3 (SVA): Chuyên cần phải từ 0 đến 10 và tối đa 1 chữ số thập phân.',
            ]);
            $this->assertContains('Dòng 4: Mã sinh viên không thuộc bảng điểm của lớp.', session('errors')->get('workbook'));
            $this->assertDatabaseCount('student_grades', 0);

            $sheet->removeRow(4);
            $sheet->setCellValue('D3', '7,9');
            $sheet->setCellValue('E3', 10);
            $sheet->setCellValue('F3', 10);
            $send()->assertRedirect($grades)->assertSessionHasNoErrors();
            $this->get($grades)->assertOk()->assertSee('class="grade-failed"', false)->assertSee('0,0');
            $this->assertSame(9.8, StudentGrade::overall([
                'attendance_score' => 8, 'midterm_score' => 10, 'final_score' => 10,
            ], 40));
            $sheet->setCellValue('D3', '8,5');
            $sheet->setCellValue('E3', 7);
            $sheet->setCellValue('F3', 9);
            $send()->assertRedirect($grades)->assertSessionHasNoErrors();
            $this->assertDatabaseCount('student_grades', 0);
            $this->get($grades)->assertOk()->assertSee('Xem trước 1 sinh viên')->assertSee('8,5')->assertSee('8,4')->assertSee('Cuối kỳ (60%)');
            $token = session('grade_import.token');
            $this->from($grades)->post($confirm, ['token' => $token])->assertRedirect($grades)->assertSessionHasNoErrors();
            $this->assertDatabaseHas('student_grades', ['student_id' => $student->id, 'attendance_score' => 8.5, 'final_score' => 9]);
            $this->assertDatabaseCount('grade_changes', 1);
            $this->from($grades)->post($confirm, ['token' => $token])->assertSessionHasErrors('workbook');
        } finally {
            $book->disconnectWorksheets();
            unlink($template);
            unlink($file);
        }
    }

    public function test_teacher_records_flow_to_student_and_admin_reports(): void
    {
        [$student, $other, $subject] = $this->classroom();
        $schedule = Schedule::where('subject_id', $subject->id)->firstOrFail();
        $teacher = $schedule->teacher->user;
        $student->enrollments()->create(['subject_id' => $subject->id, 'status' => 'approved']);
        $offering = CourseOffering::create(['class_id' => $student->class_id, 'subject_id' => $subject->id, 'minimum_enrollment' => 1]);
        $this->actingAs($teacher)->get(route('teacher.attendance.show', $schedule))->assertStatus(409);
        $offering->update(['status' => CourseOffering::OPENED]);
        $date = '2026-12-07';
        $this->travelTo(CarbonImmutable::parse('2026-12-08 09:00:00'));
        $this->actingAs($teacher)->get(route('teacher.schedules.index', ['mode' => 'day', 'date' => $date]))
            ->assertOk()->assertSee('Điểm danh')->assertSee('ROOM-A');
        $this->get(route('teacher.schedules.index', ['date' => '2026-12-09']))
            ->assertOk()->assertSee('Chủ nhật')->assertSee('ROOM-A')
            ->assertSee(route('teacher.attendance.show', ['schedule' => $schedule, 'date' => $date]));
        $this->get(route('teacher.schedules.index', ['mode' => 'day', 'date' => '2026-12-08']))->assertOk()->assertDontSee('ROOM-A');
        $this->get(route('teacher.attendance.show', ['schedule' => $schedule, 'date' => $date]))->assertOk()->assertSee('Lưu điểm danh');
        $this->postJson(route('teacher.attendance.store', $schedule), [
            'date' => $date, 'records' => [$other->id => ['status' => 'present']],
        ])->assertUnprocessable()->assertJsonValidationErrors('records');
        $this->postJson(route('teacher.attendance.store', $schedule), [
            'date' => '2026-12-08', 'records' => [$student->id => ['status' => 'present']],
        ])->assertUnprocessable()->assertJsonValidationErrors('date');
        $this->post(route('teacher.attendance.store', $schedule), [
            'date' => $date, 'records' => [$student->id => ['status' => 'present']],
        ])->assertSessionHasNoErrors();

        $semester = 'HK1 2026–2027';
        $schedule->update(['semester' => $semester]);
        $this->get(route('teacher.records.grades', ['schedule' => $schedule, 'semester' => 'HK-khac']))
            ->assertOk()->assertSee($semester)->assertDontSee('Mở bảng điểm');
        $this->postJson(route('teacher.records.grades', $schedule), [
            'semester' => $semester, 'records' => [$student->id => ['midterm_score' => 8]],
        ])->assertMethodNotAllowed();
        $this->get(route('teacher.records.grades', $schedule))
            ->assertOk()->assertSee('Tải mẫu Excel')->assertSee('Hướng dẫn nhập điểm')->assertDontSee('Trọng số cuối kỳ');
        $this->importTestGrades($schedule, 50, [9, 10, 8.6]);
        $grade = StudentGrade::firstOrFail();
        $this->assertEquals(9.2, $grade->overall_score);
        $this->importTestGrades($schedule, 40, [9, 10, 8.6]);
        $this->assertEquals(9.1, $grade->fresh()->overall_score);
        $this->get(route('teacher.records.grades', $schedule))
            ->assertOk()->assertSee('Giữa kỳ (30%)')->assertSee('Cuối kỳ (60%)')
            ->assertDontSee('name="records[', false);

        $unassigned = User::factory()->create(['role_id' => $teacher->role_id]);
        $this->actingAs($unassigned)->get(route('teacher.attendance.show', $schedule))->assertNotFound();
        $this->post(route('teacher.records.grades.confirm', $schedule), ['token' => str_repeat('x', 32)])
            ->assertNotFound();

        $this->actingAs($student->user)->get(route('student.attendance'))->assertOk()->assertSee('Có mặt');
        $this->get(route('student.grades'))->assertOk()->assertSee('9,10');
        $this->actingAs($this->administrator())->get(route('admin.attendance.index', ['date' => $date, 'class_id' => $student->class_id]))
            ->assertOk()->assertDontSee('SVA');
        $this->get(route('admin.grades.index', ['semester' => $semester]))
            ->assertOk()->assertSee('Chọn lớp để xem điểm')->assertDontSee('9,10');
        $this->get(route('admin.grades.index', ['class_id' => $student->class_id]))
            ->assertOk()->assertSee($student->student_code)->assertDontSee('Tổng kết');
        $this->get(route('admin.grades.index', ['all_classes' => 1, 'keyword' => $other->student_code]))
            ->assertOk()->assertSee($other->student_code)->assertDontSee($student->student_code);
        $this->get(route('admin.grades.index', ['class_id' => $student->class_id, 'student_id' => $student->id, 'semester' => $semester]))
            ->assertOk()->assertSee('9,1')->assertDontSee('Sửa điểm')->assertDontSee('Nhập điểm');
        $this->get(route('admin.grades.index', ['class_id' => $other->class_id, 'student_id' => $student->id]))
            ->assertNotFound();
        $this->get(route('admin.grades.index', ['class_id' => $other->class_id, 'semester' => $semester]))
            ->assertOk()->assertDontSee('9,10');
        $this->travelBack();
    }

    public function test_teacher_can_choose_an_open_subject_and_its_assigned_classes(): void
    {
        [$student, $other, $subject, $otherSubject] = $this->classroom();
        $schedule = Schedule::where('subject_id', $subject->id)->firstOrFail();
        $duplicate = $schedule->replicate()->fill(['day_of_week' => 3]);
        $duplicate->save();
        $otherClass = $schedule->replicate()->fill(['class_id' => $other->class_id]);
        $otherClass->save();
        foreach ([$student, $other] as $enrolledStudent) {
            CourseOffering::create([
                'class_id' => $enrolledStudent->class_id, 'subject_id' => $subject->id, 'status' => CourseOffering::OPENED,
            ]);
        }

        $teacher = $schedule->teacher;
        $this->actingAs($teacher->user)->get(route('teacher.grades.index'))
            ->assertOk()->assertSee($subject->subject_name)->assertDontSee($otherSubject->subject_name);
        $this->get(route('teacher.assignments.index'))->assertOk()->assertSee(route('teacher.grades.index', $subject));
        $this->get(route('teacher.grades.index', $subject))->assertOk()
            ->assertSee(route('teacher.records.grades', $schedule))->assertSee(route('teacher.records.grades', $otherClass))
            ->assertDontSee(route('teacher.records.grades', $duplicate));
        $this->get(route('teacher.grades.index', $otherSubject))->assertNotFound();

        $unassigned = User::factory()->create(['role_id' => $teacher->user->role_id]);
        Teacher::create([
            'user_id' => $unassigned->id, 'department_id' => $teacher->department_id, 'teacher_code' => 'GV02',
        ]);
        $this->actingAs($unassigned)->get(route('teacher.grades.index', $subject))->assertNotFound();
    }

    public function test_admin_can_manage_classes_and_subjects(): void
    {
        [$student, , $subject] = $this->classroom();
        $this->actingAs($this->administrator())->get(route('admin.classes.create'))->assertOk()->assertSee('Lưu lớp');
        $classData = ['department_id' => $student->schoolClass->department_id, 'class_code' => 'TEST', 'class_name' => 'Lớp thử'];
        $this->post(route('admin.classes.store'), $classData)->assertSessionHasNoErrors();
        $class = SchoolClass::where('class_code', 'TEST')->firstOrFail();
        $classData['class_name'] = 'Lớp đã cập nhật';
        $this->patch(route('admin.classes.update', $class), $classData)->assertSessionHasNoErrors();
        $this->get(route('admin.classes.index', ['keyword' => 'TEST']))->assertOk()->assertSee('Lớp đã cập nhật');

        $this->get(route('admin.subjects.create'))->assertOk()->assertSee('Lưu môn');
        $subjectData = ['major_id' => $subject->major_id, 'subject_code' => 'TEST', 'subject_name' => 'Môn thử', 'credits' => 3];
        $this->post(route('admin.subjects.store'), $subjectData)->assertSessionHasNoErrors();
        $newSubject = Subject::where('subject_code', 'TEST')->firstOrFail();
        $subjectData['subject_name'] = 'Môn đã cập nhật';
        $this->patch(route('admin.subjects.update', $newSubject), $subjectData)->assertSessionHasNoErrors();
        $this->get(route('admin.subjects.index', ['keyword' => 'TEST']))->assertOk()->assertSee('Môn đã cập nhật');
        $this->delete(route('admin.subjects.destroy', $newSubject))->assertSessionHasNoErrors();
        $this->delete(route('admin.classes.destroy', $class))->assertSessionHasNoErrors();
        $this->assertSoftDeleted($class);
        $this->assertSoftDeleted($newSubject);
        $this->get(route('admin.classes.index', ['archived' => 1]))->assertOk()->assertSee($class->class_code);
        $this->get(route('admin.subjects.index', ['archived' => 1]))->assertOk()->assertSee($newSubject->subject_code);
        $this->patch(route('admin.classes.restore', $class))->assertRedirect();
        $this->patch(route('admin.subjects.restore', $newSubject))->assertRedirect();
        $this->assertNotSoftDeleted($class);
        $this->assertNotSoftDeleted($newSubject);
        $this->delete(route('admin.classes.destroy', $student->schoolClass))->assertSessionHasErrors('catalog');
    }

    public function test_admin_validates_teacher_code_when_creating_and_editing_teachers(): void
    {
        $this->classroom();
        $teacher = Teacher::firstOrFail();
        $data = [
            'name' => 'Giảng viên mới', 'email' => 'teacher@example.test', 'password' => 'safe-test-password',
            'department_id' => $teacher->department_id, 'teacher_code' => 'GVFDFDF',
        ];

        $this->actingAs($this->administrator())->postJson('/admin/teachers', $data)
            ->assertUnprocessable()->assertJsonValidationErrors('teacher_code');
        $this->post('/admin/teachers', array_replace($data, ['teacher_code' => 'GV011']))
            ->assertSessionHasNoErrors()->assertRedirect('/admin/teachers');
        $created = Teacher::where('teacher_code', 'GV011')->sole();

        $this->putJson("/admin/teachers/{$created->id}", $data)
            ->assertUnprocessable()->assertJsonValidationErrors('teacher_code');
        $this->assertSame('GV011', $created->fresh()->teacher_code);
    }

    public function test_admin_can_archive_and_restore_an_unassigned_teacher(): void
    {
        [, , $subject] = $this->classroom();
        $assigned = Schedule::where('subject_id', $subject->id)->firstOrFail()->teacher;
        $teacher = Teacher::create([
            'user_id' => User::factory()->create(['role_id' => $assigned->user->role_id])->id,
            'department_id' => $assigned->department_id, 'teacher_code' => 'GV-ARCHIVE',
        ]);

        $this->actingAs($this->administrator())->delete('/admin/teachers/'.$teacher->id)->assertRedirect();
        $this->assertSoftDeleted($teacher);
        $this->assertDatabaseHas('users', ['id' => $teacher->user_id]);
        $this->get(route('admin.teachers.index', ['archived' => 1]))->assertOk()->assertSee($teacher->teacher_code);
        $this->patch(route('admin.teachers.restore', $teacher))->assertRedirect();
        $this->assertNotSoftDeleted($teacher);
        $this->delete('/admin/teachers/'.$assigned->id)->assertSessionHas('error');
        $this->assertNotSoftDeleted($assigned);
    }

    public function test_teacher_can_publish_only_to_an_assigned_open_offering(): void
    {
        [$recipient, $nonRecipient, , $subject] = $this->classroom();
        $schedule = Schedule::where('subject_id', $subject->id)->firstOrFail();
        $offering = CourseOffering::create([
            'class_id' => $schedule->class_id, 'subject_id' => $subject->id, 'status' => CourseOffering::OPENED,
        ]);
        $enrollment = $recipient->enrollments()->make(['subject_id' => $subject->id]);
        $enrollment->courseOffering()->associate($offering);
        $enrollment->save();
        $payload = ['course_offering_id' => $offering->id, 'title' => 'Lịch nộp bài', 'body' => 'Nộp bài vào thứ hai.'];

        $this->actingAs($nonRecipient->user)->post(route('teacher.notices.store'), $payload)->assertForbidden();
        $this->actingAs($schedule->teacher->user)->get(route('teacher.notices.create'))
            ->assertOk()->assertSee($subject->subject_name);
        $this->post(route('teacher.notices.store'), $payload)
            ->assertRedirect(route('teacher.notices.create'))->assertSessionHasNoErrors();
        $notice = \App\Models\StudentNotice::where('title', $payload['title'])->firstOrFail();
        $this->assertSame($offering->id, $notice->course_offering_id);
        $this->actingAs($recipient->user)->get(route('student.notices.show', $notice))->assertOk();
        $this->actingAs($nonRecipient->user)->get(route('student.notices.show', $notice))->assertNotFound();

        $offering->update(['status' => CourseOffering::CANCELLED]);
        $this->actingAs($schedule->teacher->user)->post(route('teacher.notices.store'), $payload)->assertNotFound();
    }

    public function test_admin_can_archive_and_restore_a_published_notice(): void
    {
        [$student] = $this->classroom();
        $notice = new \App\Models\StudentNotice;
        $notice->title = 'Thông báo cần lưu';
        $notice->body = 'Nội dung cần khôi phục';
        $notice->published_at = now();
        $notice->save();
        $admin = $this->administrator();
        $detail = route('student.notices.show', $notice);

        $this->actingAs($student->user)->get($detail)->assertOk();
        $this->actingAs($admin)->delete(route('admin.notices.destroy', $notice))->assertRedirect();
        $this->assertSoftDeleted($notice);
        $this->get(route('admin.notices.index'))->assertOk()->assertDontSee($notice->title);
        $this->get(route('admin.notices.index', ['archived' => 1]))->assertOk()->assertSee($notice->title);
        $this->actingAs($student->user)->get($detail)->assertNotFound();
        $this->actingAs($admin)->patch(route('admin.notices.restore', $notice))->assertRedirect();
        $this->actingAs($student->user)->get($detail)->assertOk()->assertSee($notice->body);
    }

    public function test_admin_can_publish_targeted_notices(): void
    {
        [$student, $other] = $this->classroom();
        $admin = $this->administrator();
        $this->actingAs($admin)->get(route('admin.notices.create'))->assertOk()->assertSee('Lưu thông báo');
        $data = [
            'title' => 'Thông báo bài tập', 'body' => 'Nội dung bài tập',
            'audience' => 'student', 'student_code' => $student->student_code, 'published' => 0,
        ];
        $this->post(route('admin.notices.store'), $data)->assertSessionHasNoErrors();
        $notice = StudentNotice::firstOrFail();
        $this->actingAs($student->user)->get(route('student.notices.show', $notice))->assertNotFound();
        $data['published'] = 1;
        $this->actingAs($admin)->patch(route('admin.notices.update', $notice), $data)->assertSessionHasNoErrors();
        $this->get(route('admin.notices.index'))->assertOk()->assertSee('Thông báo bài tập');
        $this->actingAs($other->user)->get(route('student.notices.show', $notice))->assertNotFound();
        $this->actingAs($student->user)->get(route('student.notices.show', $notice))->assertOk()->assertSee('Nội dung bài tập');
        $this->actingAs($admin)->delete(route('admin.notices.destroy', $notice))->assertSessionHasNoErrors();
        $this->assertSoftDeleted($notice);
    }

    public function test_admin_can_create_assign_and_lock_an_account_with_username_login(): void
    {
        [$student] = $this->classroom();
        $admin = $this->administrator();
        $this->actingAs($admin)->get(route('admin.accounts.create'))->assertOk()->assertSee('Lưu tài khoản');
        $password = 'safe-test-password';
        $data = [
            'name' => 'Sinh viên demo', 'email' => 'new@example.test', 'username' => 'new.student',
            'role_id' => $student->user->role_id, 'class_id' => $student->class_id,
            'student_code' => 'SV-TEST', 'password' => $password, 'password_confirmation' => $password,
        ];
        $this->post(route('admin.accounts.store'), $data)->assertSessionHasNoErrors();
        $account = User::where('username', 'new.student')->firstOrFail();
        $this->assertSame('SV-TEST', $account->student->student_code);
        $this->get(route('admin.accounts.index', ['keyword' => 'new.student']))->assertOk()->assertSee('new.student');
        $this->patch(route('admin.accounts.status', $admin), ['is_active' => 0])->assertSessionHasErrors('is_active');
        $teacher = Teacher::firstOrFail();
        $data['role_id'] = $teacher->user->role_id;
        $data['department_id'] = $teacher->department_id;
        $data['teacher_code'] = 'GV-TEST';
        unset($data['password'], $data['password_confirmation']);
        $this->patchJson(route('admin.accounts.update', $account), $data)
            ->assertUnprocessable()->assertJsonValidationErrors('teacher_code');
        $data['teacher_code'] = 'GV011';
        $this->patch(route('admin.accounts.update', $account), $data)->assertSessionHasNoErrors();
        $this->assertSame('Teacher', $account->fresh()->role->name);
        $this->assertNotNull($account->fresh()->student);
        $this->post(route('logout'));
        $this->post(route('login'), ['email' => 'new.student', 'password' => $password])->assertRedirect('/teacher');
        $this->actingAs($admin)->patch(route('admin.accounts.status', $account), ['is_active' => 0])->assertSessionHasNoErrors();
        $this->actingAs($account->fresh())->get('/teacher')->assertRedirect(route('login'));
        $this->assertGuest();
        $this->post(route('login'), ['email' => 'new.student', 'password' => $password])->assertSessionHasErrors('email');
        $this->actingAs($admin)->patch(route('admin.accounts.status', $account), ['is_active' => 1])->assertSessionHasNoErrors();
        $this->post(route('logout'));
        $this->post(route('login'), ['email' => 'new@example.test', 'password' => $password])->assertRedirect('/teacher');
    }

    private function administrator(): User
    {
        return User::factory()->create(['role_id' => Role::firstOrCreate(['name' => 'Admin'])->id]);
    }

    /** @return array{Student, Student, Subject, Subject} */
    private function importTestGrades(Schedule $schedule, int $share, array $scores): void
    {
        $download = $this->get(route('teacher.records.grades.template', $schedule))->assertOk();
        $template = tempnam(sys_get_temp_dir(), 'grades-');
        $file = tempnam(sys_get_temp_dir(), 'grades-');
        file_put_contents($template, $download->streamedContent());
        $book = (new \PhpOffice\PhpSpreadsheet\Reader\Xlsx)->load($template);
        try {
            $book->getActiveSheet()->setCellValue('E1', $share === 50 ? 'Hệ(5,5)' : 'Hệ(4,6)');
            $book->getActiveSheet()->fromArray($scores, null, 'D3');
            (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($book))->save($file);
            $page = route('teacher.records.grades', $schedule);
            $this->from($page)->post(route('teacher.records.grades.import', $schedule), [
                'workbook' => new \Illuminate\Http\UploadedFile($file, 'bang-diem.xlsx', null, null, true),
            ])->assertRedirect($page)->assertSessionHasNoErrors();
            $this->from($page)->post(route('teacher.records.grades.confirm', $schedule), [
                'token' => session('grade_import.token'),
            ])->assertRedirect($page)->assertSessionHasNoErrors();
        } finally {
            $book->disconnectWorksheets();
            unlink($template);
            unlink($file);
        }
    }

    private function classroom(): array
    {
        $department = Department::create(['department_code' => 'CNTT', 'department_name' => 'Công nghệ thông tin']);
        $major = Major::create(['department_id' => $department->id, 'major_code' => 'IT', 'major_name' => 'Tin học']);
        $studentRole = Role::create(['name' => 'Student']);
        $teacher = Teacher::create([
            'user_id' => User::factory()->create(['role_id' => Role::create(['name' => 'Teacher'])->id])->id,
            'department_id' => $department->id, 'teacher_code' => 'GV01',
        ]);

        $students = [];
        $subjects = [];
        foreach (['A', 'B'] as $code) {
            $class = SchoolClass::create([
                'department_id' => $department->id, 'major_id' => $major->id, 'class_code' => "L$code", 'class_name' => "Lớp $code",
            ]);
            $students[] = Student::create([
                'user_id' => User::factory()->create(['role_id' => $studentRole->id])->id,
                'class_id' => $class->id, 'student_code' => "SV$code",
            ]);
            $subject = Subject::create([
                'major_id' => $major->id, 'subject_code' => "MH$code", 'subject_name' => "Môn học $code", 'credits' => 3,
            ]);
            $subjects[] = $subject;
            Schedule::create([
                'class_id' => $class->id, 'subject_id' => $subject->id, 'teacher_id' => $teacher->id,
                'day_of_week' => 2, 'start_period' => 1, 'end_period' => 2, 'start_time' => '07:00:00', 'end_time' => '08:40:00', 'room' => "ROOM-$code",
            ]);
        }

        return [...$students, ...$subjects];
    }
}
