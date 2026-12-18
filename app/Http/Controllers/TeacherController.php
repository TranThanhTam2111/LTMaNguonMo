<?php

namespace App\Http\Controllers;

use App\Models\Schedule;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Http\Request;
use App\Services\CatalogSearch;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class TeacherController extends Controller
{
    // Danh sách và tìm kiếm giảng viên
    public function index(Request $request)
    {
        $keyword = $request->validate(['keyword' => ['nullable', 'string', 'max:150']])['keyword'] ?? '';
        $archived = $request->boolean('archived');
        $teachers = Teacher::with(['user', 'department'])
            ->when($archived, fn ($query) => $query->onlyTrashed())
            ->when($keyword !== '', function ($query) use ($keyword): void {
                $query->join('users', 'users.id', '=', 'teachers.user_id')->select('teachers.*');
                CatalogSearch::apply($query, $keyword, ['users.name', 'teachers.teacher_code', 'users.email']);
            })
            ->when($request->department_id, function ($query, $departmentId) {
                $query->where('department_id', $departmentId);
            })
            ->orderBy('teacher_code')
            ->paginate(10)
            ->withQueryString();

        $departments = DB::table('departments')
            ->orderBy('department_name')
            ->get();

        return view('admin.teachers.index', compact('teachers', 'departments', 'archived'));
    }

    // Hiển thị form thêm
    public function create()
    {
        $departments = DB::table('departments')
            ->orderBy('department_name')
            ->get();

        return view('admin.teachers.create', compact('departments'));
    }

    // Lưu giảng viên mới
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:8',
            'teacher_code' => ['required', 'string', 'max:20', Teacher::CODE_RULE, 'unique:teachers,teacher_code'],
            'department_id' => 'required|exists:departments,id',
            'phone' => 'nullable|string|max:15',
            'gender' => 'nullable|in:Nam,Nữ,Khác',
            'date_of_birth' => 'nullable|date|before_or_equal:today',
            'address' => 'nullable|string|max:255',
        ], ['teacher_code.regex' => Teacher::CODE_FORMAT_MESSAGE]);

        $role = DB::table('roles')->where('name', 'Teacher')->first();

        if (!$role) {
            return back()->withInput()
                ->withErrors(['role' => 'Chưa có vai trò Teacher trong hệ thống.']);
        }

        DB::transaction(function () use ($validated, $role) {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
                'role_id' => $role->id,
            ]);

            Teacher::create([
                'user_id' => $user->id,
                'department_id' => $validated['department_id'],
                'teacher_code' => $validated['teacher_code'],
                'phone' => $validated['phone'] ?? null,
                'gender' => $validated['gender'] ?? null,
                'date_of_birth' => $validated['date_of_birth'] ?? null,
                'address' => $validated['address'] ?? null,
            ]);
        });

        return redirect('/admin/teachers')
            ->with('success', 'Thêm giảng viên thành công!');
    }

    // Hiển thị form sửa
    public function edit(Teacher $teacher)
    {
        $teacher->load(['user', 'department']);

        $departments = DB::table('departments')
            ->orderBy('department_name')
            ->get();

        return view('admin.teachers.edit', compact('teacher', 'departments'));
    }

    // Cập nhật giảng viên
    public function update(Request $request, Teacher $teacher)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($teacher->user_id),
            ],
            'teacher_code' => [
                'required',
                'string',
                'max:20',
                Teacher::CODE_RULE,
                Rule::unique('teachers', 'teacher_code')->ignore($teacher->id),
            ],
            'department_id' => 'required|exists:departments,id',
            'phone' => 'nullable|string|max:15',
            'gender' => 'nullable|in:Nam,Nữ,Khác',
            'date_of_birth' => 'nullable|date|before_or_equal:today',
            'address' => 'nullable|string|max:255',
        ], ['teacher_code.regex' => Teacher::CODE_FORMAT_MESSAGE]);

        DB::transaction(function () use ($validated, $teacher) {
            $teacher->user->update([
                'name' => $validated['name'],
                'email' => $validated['email'],
            ]);

            $teacher->update([
                'teacher_code' => $validated['teacher_code'],
                'department_id' => $validated['department_id'],
                'phone' => $validated['phone'] ?? null,
                'gender' => $validated['gender'] ?? null,
                'date_of_birth' => $validated['date_of_birth'] ?? null,
                'address' => $validated['address'] ?? null,
            ]);
        });

        return redirect('/admin/teachers')
            ->with('success', 'Cập nhật giảng viên thành công!');
    }

    // Xóa giảng viên
    public function destroy(Teacher $teacher)
    {
        if ($teacher->classes()->withTrashed()->exists() || Schedule::where('teacher_id', $teacher->id)->exists()) {
            return back()->with('error',
                'Giảng viên đang có lớp phụ trách hoặc lịch giảng dạy.');
        }

        $teacher->delete();

        return redirect('/admin/teachers')
            ->with('success', 'Đã chuyển giảng viên vào danh sách đã xóa.');
    }

    public function restore(int $teacher)
    {
        Teacher::onlyTrashed()->findOrFail($teacher)->restore();

        return to_route('admin.teachers.index', ['archived' => 1])->with('success', 'Đã khôi phục giảng viên.');
    }
}
