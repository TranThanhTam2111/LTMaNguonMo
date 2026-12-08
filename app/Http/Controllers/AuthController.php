<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLoginForm()
    {
        if (Auth::check()) {
            return $this->redirectByRole();
        }

        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();

            return $this->redirectByRole();
        }

        return back()->withErrors([
            'email' => 'Email hoặc mật khẩu không chính xác.',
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
