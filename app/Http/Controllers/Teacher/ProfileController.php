<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdatePersonalProfileRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        $teacher = $request->user()->teacher()->with('department')->first();

        return view('teacher.profile', compact('teacher'));
    }

    public function update(UpdatePersonalProfileRequest $request): RedirectResponse
    {
        $user = $request->user();
        $teacher = $user->teacher()->firstOrFail();
        $request->saveProfile($teacher);

        return to_route('teacher.profile')->with('success', 'Đã cập nhật thông tin cá nhân.');
    }
}
