<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Role;
use App\Models\SchoolClass;
use App\Models\Teacher;
use App\Models\User;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use App\Services\CatalogSearch;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AccountController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'keyword' => ['nullable', 'string', 'max:150'],
            'role_id' => ['nullable', 'integer', 'exists:roles,id'],
        ]);
        $keyword = $filters['keyword'] ?? '';
        $roleId = $filters['role_id'] ?? null;
        $accounts = User::with('role')->whereDoesntHave('archivedStudent')->whereDoesntHave('archivedTeacher')
            ->when($keyword !== '', fn ($query) => CatalogSearch::apply($query, $keyword, ['name', 'email', 'username']))
            ->when($roleId !== null, fn ($query) => $query->where('role_id', $roleId))
            ->orderBy('name')->orderBy('id')->paginate(20)->withQueryString();

        return view('admin.accounts.index', ['roles' => Role::orderBy('name')->get(), ...compact('accounts', 'keyword', 'roleId')]);
    }

    public function form(?User $account = null): View
    {
        abort_if($account?->hasArchivedProfile(), 404);

        return view('admin.accounts.form', [
            'account' => $account?->load(['student', 'teacher', 'role']),
            'roles' => Role::whereIn('name', ['Admin', 'Teacher', 'Student'])->orderBy('name')->get(),
            'classes' => SchoolClass::orderBy('class_code')->get(),
            'departments' => Department::orderBy('department_name')->get(),
        ]);
    }

    public function save(Request $request, ?User $account = null): RedirectResponse
    {
        abort_if($account?->hasArchivedProfile(), 404);

        $roleId = $request->validate([
            'role_id' => ['required', 'integer', Rule::exists('roles', 'id')->whereIn('name', ['Admin', 'Teacher', 'Student'])],
        ])['role_id'];
        $role = Role::findOrFail($roleId);
        if ($account?->is($request->user()) && (int) $roleId !== (int) $account->role_id) {
            throw ValidationException::withMessages(['role_id' => 'Bạn không thể tự đổi vai trò của mình.']);
        }

        $needsStudent = $role->name === 'Student' && ! $account?->student()->exists();
        $needsTeacher = $role->name === 'Teacher' && ! $account?->teacher()->exists();
        $request->merge([
            'email' => is_string($request->input('email')) ? strtolower($request->input('email')) : $request->input('email'),
            'username' => is_string($request->input('username')) ? strtolower($request->input('username')) : $request->input('username'),
        ]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($account?->id)],
            'username' => ['nullable', 'string', 'max:50', 'regex:/\A[a-z0-9_.-]+\z/', Rule::unique('users')->ignore($account?->id)],
            'password' => ['bail', Rule::requiredIf($account === null), 'nullable', 'string', 'min:8', 'max:72', 'confirmed',
                function (string $attribute, string $value, Closure $fail): void {
                    if (strlen($value) > 72 || str_contains($value, "\0")) {
                        $fail('Mật khẩu không hợp lệ.');
                    }
                },
            ],
            'student_code' => [Rule::excludeIf(! $needsStudent), 'required', 'string', 'max:20', 'unique:students'],
            'class_id' => [Rule::excludeIf(! $needsStudent), 'required', 'integer', \Illuminate\Validation\Rule::exists('school_classes', 'id')->whereNull('deleted_at')],
            'teacher_code' => [Rule::excludeIf(! $needsTeacher), 'required', 'string', 'max:20', Teacher::CODE_RULE, 'unique:teachers'],
            'department_id' => [Rule::excludeIf(! $needsTeacher), 'required', 'integer', 'exists:departments,id'],
        ], ['teacher_code.regex' => Teacher::CODE_FORMAT_MESSAGE]);

        DB::transaction(function () use ($account, $data, $roleId, $needsStudent, $needsTeacher): void {
            $user = $account ?? new User;
            $user->fill([
                'name' => $data['name'],
                'email' => $data['email'],
                'username' => $data['username'] ?? null,
                'role_id' => $roleId,
            ]);
            if (isset($data['password'])) {
                $user->password = $data['password'];
                $user->setRememberToken(null);
            }
            $user->save();

            if ($needsStudent) {
                $user->student()->firstOrCreate([], ['student_code' => $data['student_code'], 'class_id' => $data['class_id']]);
            }
            if ($needsTeacher) {
                $user->teacher()->firstOrCreate([], ['teacher_code' => $data['teacher_code'], 'department_id' => $data['department_id']]);
            }
        });

        return to_route('admin.accounts.index')->with('success', 'Đã lưu tài khoản.');
    }

    public function status(Request $request, User $account): RedirectResponse
    {
        abort_if($account?->hasArchivedProfile(), 404);

        $request->validate(['is_active' => ['required', 'boolean']]);
        if ($account->is($request->user())) {
            throw ValidationException::withMessages(['is_active' => 'Bạn không thể tự khóa tài khoản của mình.']);
        }

        $account->is_active = $request->boolean('is_active');
        if (! $account->is_active) {
            $account->setRememberToken(null);
        }
        $account->save();

        return back()->with('success', $account->is_active ? 'Đã mở khóa tài khoản.' : 'Đã khóa tài khoản.');
    }
}
