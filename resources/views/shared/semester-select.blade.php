@php
    $standardSemesters = [];
    $currentYear = now('Asia/Ho_Chi_Minh')->year;
    foreach ([$currentYear, $currentYear + 1] as $year) {
        foreach ([1, 2, 3] as $term) {
            $standardSemesters[] = "HK{$term} ({$year} - ".($year + 1).')';
        }
    }
    $options = collect($standardSemesters)->merge($existing ?? [])->push($selected)->filter()->unique();
@endphp
<select name="{{ $name ?? 'semester' }}" class="{{ $selectClass ?? 'form-select' }}" @required($required ?? false)>
    <option value="">{{ ($required ?? false) ? 'Chọn học kỳ' : 'Tất cả học kỳ' }}</option>
    @foreach ($options as $option)
        <option value="{{ $option }}" @selected($selected === $option)>{{ $option }}</option>
    @endforeach
</select>
