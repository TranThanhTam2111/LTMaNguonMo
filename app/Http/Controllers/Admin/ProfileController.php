<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdatePersonalProfileRequest;
use Illuminate\Http\RedirectResponse;

class ProfileController extends Controller
{
    public function update(UpdatePersonalProfileRequest $request): RedirectResponse
    {
        $request->saveProfile();

        return to_route('admin.profile')->with('success', 'Đã cập nhật thông tin cá nhân.');
    }
}
