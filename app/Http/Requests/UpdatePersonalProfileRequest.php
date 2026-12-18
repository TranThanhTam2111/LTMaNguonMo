<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class UpdatePersonalProfileRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'photo' => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:2048'],
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['present', 'nullable', 'string', 'max:15'],
            'gender' => ['present', 'nullable', 'in:Nam,Nữ,Khác'],
            'date_of_birth' => ['present', 'nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'address' => ['present', 'nullable', 'string', 'max:255'],
            'role' => ['missing'],
            'role_id' => ['missing'],
        ];
    }

    public function saveProfile(?Model $profile = null): void
    {
        $data = $this->validated();
        $photo = $this->file('photo');
        $path = $photo?->store('profile-photos', 'local');
        if ($photo && ! $path) {
            throw ValidationException::withMessages(['photo' => 'Không thể lưu ảnh. Vui lòng thử lại.']);
        }

        try {
            $previous = DB::transaction(function () use ($data, $profile, $path): ?string {
                $user = User::lockForUpdate()->findOrFail($this->user()->id);
                $previous = $user->profile_photo_path;
                $user->name = $data['name'];
                if ($path !== null) {
                    $user->profile_photo_path = $path;
                }
                $details = Arr::only($data, ['phone', 'gender', 'date_of_birth', 'address']);
                if ($profile === null) {
                    $user->forceFill($details);
                }

                $user->save();
                $profile?->update($details);

                return $previous;
            });
        } catch (Throwable $exception) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $exception;
        }

        if ($path && $previous) {
            Storage::disk('local')->delete($previous);
        }
    }
}
