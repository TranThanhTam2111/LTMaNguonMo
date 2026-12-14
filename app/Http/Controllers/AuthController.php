<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLoginForm()
    {
        if (Auth::check() && Auth::user()->is_active && ! Auth::user()->hasArchivedProfile()) {
            return $this->redirectByRole();
        }

        return view('auth.login', ['demoAccounts' => $this->demoAccounts()]);
    }

    /** @return list<array{label: string, email: string, password: string}> */
    private function demoAccounts(): array
    {
        if (! app()->isLocal()) {
            return [];
        }

        $demoPassword = '12345678';
        $examples = [
            'admin@huit.edu.vn' => ['Admin', 'Admin'],
            'an.gv@huit.edu.vn' => ['Teacher', 'Giảng viên'],
            'sv153@huit.edu.vn' => ['Student', 'Sinh viên'],
        ];
        $users = User::with('role')->where('is_active', true)->whereDoesntHave('archivedStudent')->whereDoesntHave('archivedTeacher')
            ->whereIn('email', array_keys($examples))->get()->keyBy('email');

        $accounts = [];
        foreach ($examples as $email => [$role, $label]) {
            $user = $users->get($email);
            if ($user?->role?->name === $role && password_verify($demoPassword, $user->password)) {
                $accounts[] = ['label' => $label, 'email' => $user->email, 'password' => $demoPassword];
            }
        }

        return $accounts;
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'max:255'],
            'password' => ['required'],
        ]);

        $identifier = strtolower(trim($credentials['email']));
        $identifierField = str_contains($identifier, '@') ? 'email' : 'username';

        if (Auth::attempt([
            $identifierField => $identifier,
            'password' => $credentials['password'],
            'is_active' => true,
            fn ($query) => $query->whereDoesntHave('archivedStudent')->whereDoesntHave('archivedTeacher'),
        ], $request->boolean('remember'))) {
            $request->session()->regenerate();

            return $this->redirectByRole();
        }

        return back()->withErrors([
            'email' => 'Thông tin đăng nhập không đúng hoặc tài khoản đã bị khóa.',
        ])->onlyInput('email');
    }

    private function redirectByRole()
    {
        $role = Auth::user()->role?->name;

        switch ($role) {
            case 'Admin':
                return redirect('/admin');

            case 'Teacher':
                return redirect('/teacher');

            case 'Student':
                return redirect('/student');

            default:
                Auth::logout();

                return redirect('/login')->withErrors([
                    'email' => 'Tài khoản chưa được phân quyền hợp lệ.',
                ]);
        }
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }
}
