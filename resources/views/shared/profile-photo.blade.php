@if (auth()->user()->profile_photo_path)
    <img class="personal-profile-photo" src="{{ route('profile.photo') }}" alt="Ảnh đại diện">
@else
    <span class="personal-profile-photo" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
@endif
