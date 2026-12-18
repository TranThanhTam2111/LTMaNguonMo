<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MakeupRequest;
use App\Services\MakeupScheduling;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MakeupController extends Controller
{
    public function index(): View
    {
        $requests = MakeupRequest::with(['teacher.user', 'session.schedule.subject', 'session.schedule.schoolClass'])
            ->whereHas('session.schedule')
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->latest('id')->paginate(15);

        return view('admin.makeup.index', compact('requests'));
    }

    public function update(Request $request, MakeupRequest $proposal, MakeupScheduling $makeup): RedirectResponse
    {
        $data = $request->validate(['decision' => ['required', Rule::in(['approved', 'rejected'])]]);
        $makeup->decide($proposal, $data['decision']);

        return to_route('admin.makeup.index')->with('success', $data['decision'] === 'approved'
            ? 'Đã cập nhật lịch dạy bù và gửi thông báo cho sinh viên.'
            : 'Đã từ chối yêu cầu xin nghỉ và dạy bù.');
    }
}
