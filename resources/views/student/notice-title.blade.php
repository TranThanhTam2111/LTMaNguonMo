@php
    $state = match ($notice->notice_type) {
        'enrollment' => $notice->courseOffering?->status,
        'makeup' => 'makeup',
        default => null,
    };
    $label = match ($state) {
        'collecting' => '[CHỜ DUYỆT]',
        'opened' => '[ĐÃ MỞ LỚP]',
        'cancelled' => '[ĐÃ HUỶ]',
        'makeup' => '[LỊCH HỌC BÙ]',
        default => null,
    };
@endphp
@if ($label)
    <strong class="notice-state notice-{{ $state }}">{{ $label }}</strong>
@endif
{{ $state === 'makeup' ? \Illuminate\Support\Str::after($notice->title, 'Lịch học bù: ') : $notice->title }}
