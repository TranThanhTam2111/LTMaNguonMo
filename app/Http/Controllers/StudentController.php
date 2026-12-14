<?php

namespace App\Http\Controllers;

use App\Models\Schedule;
use App\Models\Student;
use App\Models\User;
use App\Models\Role;
use App\Models\SchoolClass;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use App\Services\CatalogSearch;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
class StudentController extends Controller
{
    // Hiển thị danh sách sinh viên
    private function validateCohort(string $attribute, string $value, \Closure $fail): void
    {
        [$start, $end] = explode('-', $value);
        if ((int) $start < 1900 || (int) $end <= (int) $start) {
            $fail('Niên khóa phải có năm kết thúc sau năm nhập học.');
        }
    }

    public function index(Request $request)
    {
        $keyword = $request->validate(['keyword' => ['nullable', 'string', 'max:150']])['keyword'] ?? '';

        $archived = $request->boolean('archived');
        $students = Student::with([
            'user',
            'schoolClass.major',
        ])
        ->when($archived, fn ($query) => $query->onlyTrashed())
        ->when($keyword !== '', function ($query) use ($keyword): void {
            $query->join('users', 'users.id', '=', 'students.user_id')
                ->join('school_classes', 'school_classes.id', '=', 'students.class_id')->select('students.*');
            CatalogSearch::apply($query, $keyword, ['users.name', 'students.student_code', 'users.email', 'school_classes.class_code', 'school_classes.class_name']);
        })
        ->orderByDesc('students.id')
        ->paginate(15)
        ->withQueryString();

        return view('admin.students.index', compact('students', 'keyword', 'archived'));
    }

    public function show(Student $student): View
    {
        $student->load(['user', 'schoolClass']);
        $enrollments = $student->enrollments()->active()->with(['subject', 'courseOffering'])->latest()->get();
        $schedulesBySubject = Schedule::registeredBy($student)
            ->with('teacher.user')
            ->orderBy('day_of_week')
            ->orderBy('start_period')
            ->get()
            ->groupBy('subject_id');

        return view('admin.students.show', compact('student', 'enrollments', 'schedulesBySubject'));
    }

    // Hiển thị form thêm sinh viên
    public function create()
    {
        $classes = SchoolClass::with('major')
            ->orderBy('class_code')
            ->get();

        return view('admin.students.create', compact('classes'));
    }

    // Lưu sinh viên mới
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:8',
            'student_code' => 'required|string|max:20|unique:students,student_code',
            'class_id' => ['required', \Illuminate\Validation\Rule::exists('school_classes', 'id')->whereNull('deleted_at')],
            'cohort' => ['sometimes', 'nullable', 'bail', 'regex:/^[0-9]{4}-[0-9]{4}$/', $this->validateCohort(...)],
            'phone' => 'nullable|string|max:15',
            'gender' => 'nullable|in:Nam,Nữ,Khác',
            'date_of_birth' => 'nullable|date|before_or_equal:today',
            'address' => 'nullable|string|max:255',
        ], [
            'name.required' => 'Vui lòng nhập họ và tên.',
            'email.required' => 'Vui lòng nhập email.',
            'email.email' => 'Email không đúng định dạng.',
            'email.unique' => 'Email này đã được sử dụng.',
            'password.required' => 'Vui lòng nhập mật khẩu.',
            'password.min' => 'Mật khẩu phải có ít nhất 8 ký tự.',
            'student_code.required' => 'Vui lòng nhập mã sinh viên.',
            'student_code.unique' => 'Mã sinh viên đã tồn tại.',
            'class_id.required' => 'Vui lòng chọn lớp.',
            'class_id.exists' => 'Lớp được chọn không tồn tại.',
            'date_of_birth.before_or_equal' => 'Ngày sinh không được lớn hơn ngày hiện tại.',
        ]);

        $role = Role::where('name', 'Student')->first();

        if (!$role) {
            return back()
                ->withInput()
                ->withErrors(['role' => 'Không tìm thấy vai trò Student trong hệ thống.']);
        }

        DB::transaction(function () use ($validated, $role) {

            // Tạo tài khoản đăng nhập
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
                'role_id' => $role->id,
            ]);

            // Tạo thông tin sinh viên
            Student::create([
                'user_id' => $user->id,
                'class_id' => $validated['class_id'],
                ...array_intersect_key($validated, ['cohort' => true]),
                'student_code' => $validated['student_code'],
                'phone' => $validated['phone'] ?? null,
                'gender' => $validated['gender'] ?? null,
                'date_of_birth' => $validated['date_of_birth'] ?? null,
                'address' => $validated['address'] ?? null,
            ]);
        });

        return redirect('/admin/students')
            ->with('success', 'Thêm sinh viên thành công!');
    }
    // Hiển thị form sửa sinh viên
public function edit(Student $student)
{
    $student->load('user', 'schoolClass');

    $classes = SchoolClass::with('major')
        ->orderBy('class_code')
        ->get();

    return view('admin.students.edit', compact('student', 'classes'));
}

// Cập nhật thông tin sinh viên
public function update(Request $request, Student $student)
{
    $validated = $request->validate([
        'name' => 'required|string|max:255',
        'email' => [
            'required',
            'email',
            'max:255',
            Rule::unique('users', 'email')->ignore($student->user_id),
        ],
        'student_code' => [
            'required',
            'string',
            'max:20',
            Rule::unique('students', 'student_code')->ignore($student->id),
        ],
        'class_id' => ['required', \Illuminate\Validation\Rule::exists('school_classes', 'id')->whereNull('deleted_at')],
        'cohort' => ['sometimes', 'nullable', 'bail', 'regex:/^[0-9]{4}-[0-9]{4}$/', $this->validateCohort(...)],
        'phone' => 'nullable|string|max:15',
        'gender' => 'nullable|in:Nam,Nữ,Khác',
        'date_of_birth' => 'nullable|date|before_or_equal:today',
        'address' => 'nullable|string|max:255',
    ], [
        'name.required' => 'Vui lòng nhập họ và tên.',
        'email.required' => 'Vui lòng nhập email.',
        'email.email' => 'Email không đúng định dạng.',
        'email.unique' => 'Email này đã được sử dụng.',
        'student_code.required' => 'Vui lòng nhập mã sinh viên.',
        'student_code.unique' => 'Mã sinh viên đã tồn tại.',
        'class_id.required' => 'Vui lòng chọn lớp.',
        'class_id.exists' => 'Lớp được chọn không tồn tại.',
        'date_of_birth.before_or_equal' => 'Ngày sinh không được lớn hơn ngày hiện tại.',
    ]);

    DB::transaction(function () use ($validated, $student) {

        $student->user->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
        ]);

        $student->update([
            'student_code' => $validated['student_code'],
            'class_id' => $validated['class_id'],
            ...array_intersect_key($validated, ['cohort' => true]),
            'phone' => $validated['phone'] ?? null,
            'gender' => $validated['gender'] ?? null,
            'date_of_birth' => $validated['date_of_birth'] ?? null,
            'address' => $validated['address'] ?? null,
        ]);
    });

    return redirect('/admin/students')
        ->with('success', 'Cập nhật thông tin sinh viên thành công!');
}
    public function destroy(Student $student)
    {
        $student->delete();

        return to_route('admin.students.index')->with('success', 'Đã chuyển sinh viên vào danh sách đã xóa.');
    }

    public function restore(int $student)
    {
        Student::onlyTrashed()->findOrFail($student)->restore();

        return to_route('admin.students.index', ['archived' => 1])->with('success', 'Đã khôi phục sinh viên.');
    }
}
