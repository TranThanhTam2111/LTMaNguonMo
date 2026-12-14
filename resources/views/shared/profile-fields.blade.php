@php
    $fieldClass = $bootstrap ? 'col-sm-6' : '';
    $inputClass = $bootstrap ? 'form-control' : '';
@endphp
<label class="{{ $fieldClass }}">Họ và tên
    <input class="{{ $inputClass }}" name="name" value="{{ old('name', auth()->user()->name) }}" maxlength="255" autocomplete="name" required>
</label>
<label class="{{ $fieldClass }}">Số điện thoại
    <input class="{{ $inputClass }}" type="tel" name="phone" value="{{ old('phone', $profile->phone) }}" maxlength="15" autocomplete="tel">
</label>
<label class="{{ $fieldClass }}">Ngày sinh
    <input class="{{ $inputClass }}" type="date" name="date_of_birth" value="{{ old('date_of_birth', $profile->date_of_birth) }}" max="{{ now()->toDateString() }}">
</label>
<label class="{{ $fieldClass }}">Giới tính
    <select class="{{ $bootstrap ? 'form-select' : '' }}" name="gender">
        <option value="">Chưa chọn</option>
        @foreach (['Nam', 'Nữ', 'Khác'] as $gender)
            <option value="{{ $gender }}" @selected(old('gender', $profile->gender) === $gender)>{{ $gender }}</option>
        @endforeach
    </select>
</label>
<label class="{{ $bootstrap ? 'col-12' : 'full' }}">Địa chỉ
    <input class="{{ $inputClass }}" name="address" value="{{ old('address', $profile->address) }}" maxlength="255" autocomplete="street-address">
</label>
<label class="{{ $bootstrap ? 'col-12' : 'full' }}">Tải ảnh đại diện
    <input class="{{ $inputClass }}" type="file" name="photo" accept="image/jpeg,image/png,image/webp">
    <small>JPG, PNG hoặc WebP, tối đa 2 MB.</small>
</label>
