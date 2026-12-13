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

    public function test_only_students_can_enter_the_portal(): void
    {
        $this->get(route('student.dashboard'))->assertRedirect(route('login'));
        foreach (['Admin', 'Teacher'] as $name) {
            $this->actingAs(User::factory()->create(['role_id' => Role::create(['name' => $name])->id]))
                ->get(route('student.dashboard'))->assertForbidden();
        }

        $this->actingAs(User::factory()->create(['role_id' => Role::create(['name' => 'Student'])->id]))
            ->get(route('student.dashboard'))->assertOk()->assertSee('Tài khoản chưa có hồ sơ sinh viên');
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

    public function test_enrollment_and_schedule_are_limited_to_the_students_class(): void
    {
        [$student, $other, $subject, $otherSubject] = $this->classroom();
        CourseOffering::create(['class_id' => $student->class_id, 'subject_id' => $subject->id, 'status' => CourseOffering::OPENED, 'minimum_enrollment' => 1]);
        $other->enrollments()->create(['subject_id' => $otherSubject->id]);
        $this->actingAs($student->user);
        $this->get(route('student.dashboard'))->assertOk()->assertSee($student->student_code);
        $this->get(route('student.courses'))->assertOk()->assertSee($subject->subject_name)->assertDontSee($otherSubject->subject_name);
        $this->get(route('student.timetable'))->assertOk()->assertSee('ROOM-A')->assertDontSee('ROOM-B');
        $this->get(route('student.timetable', ['day' => 3]))->assertOk()->assertDontSee('ROOM-A');
        $this->get(route('student.timetable', ['mode' => 'week', 'date' => '2026-12-09']))
            ->assertOk()->assertSee('Thứ 2')->assertSee('Chủ nhật')->assertSee('ROOM-A')
            ->assertSee(route('student.timetable', ['mode' => 'week', 'scope' => 'class', 'date' => '2026-12-16']));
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
        $this->delete(route('student.enrollments.destroy', $subject))->assertRedirect(route('student.enrollments'));
        $this->assertDatabaseHas('student_enrollments', [
            'student_id' => $student->id, 'subject_id' => $subject->id, 'status' => StudentEnrollment::CANCELLED,
        ]);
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
            ->get(route('student.attendance'))->assertOk()->assertSee('100,0%')->assertDontSee($otherSubject->subject_name);
        $this->get(route('student.grades', ['semester' => 'HK1']))->assertOk()->assertSee('9,50')->assertDontSee($otherSubject->subject_name);
        $this->get(route('student.notices'))->assertOk()->assertSee('Thông báo đúng lớp')->assertDontSee('Thông báo riêng')->assertDontSee('Thông báo tương lai');
        $this->get(route('student.notices.show', $classNotice))->assertOk()->assertSee('Nội dung thuộc lớp.');
        $this->get(route('student.notices.show', $privateNotice))->assertNotFound();
        $this->get(route('student.notices.show', $futureNotice))->assertNotFound();
    }

    public function test_admin_decides_the_whole_class_only_after_it_reaches_the_minimum(): void
    {
        [$student, , $subject] = $this->classroom();
        $target = ['schoolClass' => $student->class_id, 'subject' => $subject];
        $decision = route('admin.enrollments.decision', $target);
        $settings = route('admin.enrollments.settings', $target);
        $register = route('student.enrollments.store', $subject);
        $timetable = route('student.timetable', ['scope' => 'registered']);

        $this->actingAs($student->user)->post($register)->assertRedirect()->assertSessionHas('status', 'Đã giữ chỗ. Lớp học phần đang chờ xét mở.');
        $enrollment = $student->enrollments()->firstOrFail();
        $this->assertSame(StudentEnrollment::APPROVED, $enrollment->status);
        $this->get($timetable)->assertOk()->assertDontSee('ROOM-A');
        $this->patch($decision, ['status' => 'opened'])->assertForbidden();
        $admin = $this->administrator();
        $this->actingAs($admin)->patch($settings, ['minimum' => 2, 'capacity' => 3])->assertSessionHasNoErrors();
        $this->get(route('admin.enrollments.index', ['keyword' => $subject->subject_code]))->assertOk()->assertSee('Thiếu 1 sinh viên');
        $this->patchJson($decision, ['status' => 'opened'])->assertUnprocessable()->assertJsonValidationErrors('status');

        $second = Student::create([
            'user_id' => User::factory()->create(['role_id' => $student->user->role_id])->id,
            'class_id' => $student->class_id, 'student_code' => 'SV-ELIGIBLE',
        ]);
        $this->actingAs($second->user)->post($register)->assertRedirect();
        $this->actingAs($admin)->get(route('admin.enrollments.index', ['keyword' => $subject->subject_code]))->assertOk()->assertSee('Đủ điều kiện mở');
        $this->patch($decision, ['status' => 'opened'])->assertSessionHasNoErrors();
        $this->actingAs($student->user)->get($timetable)->assertOk()->assertSee('ROOM-A');
        $this->actingAs($admin)->patch($decision, ['status' => 'cancelled'])->assertSessionHasNoErrors();
        $this->actingAs($student->user)->get($timetable)->assertOk()->assertDontSee('ROOM-A');
        $this->get(route('student.enrollments'))->assertOk()->assertSee('Đã hủy lớp');
        $this->postJson($register)->assertUnprocessable()->assertJsonValidationErrors('enrollment');
        $this->assertSame(2, $enrollment->courseOffering->occupied()->count());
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
        $this->get(route('teacher.records.grades', ['schedule' => $schedule, 'semester' => $semester]))
            ->assertOk()->assertSee('Lưu điểm');
        $this->postJson(route('teacher.records.grades.store', $schedule), [
            'semester' => $semester, 'records' => [$student->id => ['overall_score' => 9]],
        ])->assertUnprocessable()->assertJsonValidationErrors('records.'.$student->id);
        $this->postJson(route('teacher.records.grades.store', $schedule), [
            'semester' => $semester, 'midterm_share' => 101, 'records' => [$student->id => ['midterm_score' => 10]],
        ])->assertUnprocessable()->assertJsonValidationErrors('midterm_share');
        $this->post(route('teacher.records.grades.store', $schedule), [
            'semester' => $semester, 'midterm_share' => 50,
            'records' => [$student->id => ['attendance_score' => 7, 'midterm_score' => 10, 'final_score' => 9]],
        ])->assertSessionHasNoErrors();
        $grade = StudentGrade::firstOrFail();
        $this->assertEquals(9.25, $grade->overall_score);
        $this->post(route('teacher.records.grades.store', $schedule), [
            'semester' => $semester, 'midterm_share' => 40, 'records' => [$student->id => []],
        ])->assertSessionHasNoErrors();
        $this->assertEquals(9.16, $grade->fresh()->overall_score);
        $this->get(route('teacher.records.grades', ['schedule' => $schedule, 'semester' => $semester]))
            ->assertOk()->assertSee('36%')->assertSee('54%')->assertSee('readonly', false);
        $this->get(route('teacher.records.grades', $schedule))
            ->assertOk()->assertSee('36%')->assertSee('readonly', false);

        $unassigned = User::factory()->create(['role_id' => $teacher->role_id]);
        $this->actingAs($unassigned)->get(route('teacher.attendance.show', $schedule))->assertNotFound();
        $this->post(route('teacher.records.grades.store', $schedule), [
            'semester' => $semester, 'records' => [$student->id => ['overall_score' => 10]],
        ])->assertNotFound();

        $this->actingAs($student->user)->get(route('student.attendance'))->assertOk()->assertSee('Có mặt');
        $this->get(route('student.grades'))->assertOk()->assertSee('9,16');
        $this->actingAs($this->administrator())->get(route('admin.attendance.index', ['date' => $date]))->assertOk()->assertSee('SVA');
        $this->get(route('admin.grades.index', ['semester' => $semester]))->assertOk()->assertSee('9,16');
        $this->get(route('admin.grades.edit', $grade))->assertOk()->assertSee('Lưu điểm');
        $this->patchJson(route('admin.grades.update', $grade), [
            'attendance_score' => 10, 'midterm_score' => 8, 'final_score' => 9, 'overall_score' => 10,
        ])->assertUnprocessable()->assertJsonValidationErrors('overall_score');
        $this->patch(route('admin.grades.update', $grade), [
            'attendance_score' => 10, 'midterm_score' => 8, 'final_score' => 9,
        ])->assertSessionHasNoErrors();
        $this->assertEquals(8.74, $grade->fresh()->overall_score);
        $this->patch(route('admin.grades.update', $grade), [
            'attendance_score' => 10, 'midterm_score' => 8, 'final_score' => null,
        ])->assertSessionHasNoErrors();
        $this->assertNull($grade->fresh()->overall_score);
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
        $this->assertModelMissing($class);
        $this->assertModelMissing($newSubject);
        $this->delete(route('admin.classes.destroy', $student->schoolClass))->assertSessionHasErrors('catalog');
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
        $this->assertModelMissing($notice);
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
