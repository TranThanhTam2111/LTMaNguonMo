<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Major;
use App\Models\Role;
use App\Models\Schedule;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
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
        $student->enrollments()->create(['subject_id' => $subject->id]);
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
        $other->enrollments()->create(['subject_id' => $otherSubject->id]);
        $this->actingAs($student->user);
        $this->get(route('student.dashboard'))->assertOk()->assertSee($student->student_code);
        $this->get(route('student.courses'))->assertOk()->assertSee($subject->subject_name)->assertDontSee($otherSubject->subject_name);
        $this->get(route('student.timetable'))->assertOk()->assertSee('ROOM-A')->assertDontSee('ROOM-B');
        $this->get(route('student.timetable', ['day' => 3]))->assertOk()->assertDontSee('ROOM-A');
        $this->post(route('student.enrollments.store', $otherSubject))->assertNotFound();
        $register = route('student.enrollments.store', $subject);
        $this->post($register)->assertRedirect(route('student.enrollments'));
        $this->post($register)->assertRedirect(route('student.enrollments'));
        $this->assertDatabaseCount('student_enrollments', 2);
        $this->get(route('student.enrollments'))->assertOk()->assertSee($subject->subject_name);
        $this->delete(route('student.enrollments.destroy', $otherSubject));
        $this->assertDatabaseHas('student_enrollments', ['student_id' => $other->id, 'subject_id' => $otherSubject->id]);
        $this->delete(route('student.enrollments.destroy', $subject))->assertRedirect(route('student.enrollments'));
        $this->assertDatabaseMissing('student_enrollments', ['student_id' => $student->id, 'subject_id' => $subject->id]);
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
