@props([
    'schedules', 'mode', 'reference', 'weekStart', 'today', 'routeName',
    'scope' => null, 'classCode' => null, 'offeringStatuses' => null,
])

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/weekly-timetable.css') }}">
@endpush

@php
    $days = [2 => 'Thứ 2', 3 => 'Thứ 3', 4 => 'Thứ 4', 5 => 'Thứ 5', 6 => 'Thứ 6', 7 => 'Thứ 7', 8 => 'Chủ nhật'];
    $singleDay = $mode === 'day';
    if ($singleDay) {
        $days = array_intersect_key($days, [$reference->dayOfWeekIso + 1 => true]);
    }

    $sessions = ['morning' => 'Sáng', 'afternoon' => 'Chiều', 'evening' => 'Tối'];
    $scheduledDays = $schedules->groupBy(['day_of_week', fn ($schedule) => match (true) {
        $schedule->start_period <= 6 => 'morning',
        $schedule->start_period <= 12 => 'afternoon',
        default => 'evening',
    }]);
    $types = ['theory' => 'Lý thuyết', 'practice' => 'Thực hành', 'other' => 'Chưa phân loại'];
    $filters = ['mode' => $mode] + ($scope === null ? [] : ['scope' => $scope]);
    $step = $singleDay ? 1 : 7;
@endphp

<section class="weekly-calendar" aria-labelledby="calendar-range">
    <div class="weekly-toolbar">
        <div>
            <h2 id="calendar-range">
                @if ($singleDay)
                    Lịch ngày {{ $reference->format('d/m/Y') }}
                @else
                    Lịch tuần {{ $weekStart->format('d/m') }} – {{ $weekStart->addDays(6)->format('d/m/Y') }}
                @endif
            </h2>
            @if ($classCode)
                <p>Lớp {{ $classCode }}</p>
            @endif
        </div>

        <form class="weekly-filters" method="get" action="{{ route($routeName) }}">
            @if ($scope !== null)
                <label>Phạm vi
                    <select name="scope">
                        <option value="class" @selected($scope === 'class')>Lịch của lớp</option>
                        <option value="registered" @selected($scope === 'registered')>Môn đã đăng ký</option>
                    </select>
                </label>
            @endif
            <label>Chế độ
                <select name="mode">
                    <option value="week" @selected(! $singleDay)>Cả tuần</option>
                    <option value="day" @selected($singleDay)>Một ngày</option>
                </select>
            </label>
            <label>Ngày
                <input name="date" type="date" value="{{ $reference->toDateString() }}">
            </label>
            <button class="weekly-control weekly-control-primary" type="submit">Xem lịch</button>
        </form>
    </div>

    <div class="weekly-navigation">
        <a class="weekly-control" href="{{ route($routeName, $filters + ['date' => $reference->subDays($step)->toDateString()]) }}">{{ $singleDay ? 'Ngày trước' : 'Tuần trước' }}</a>
        <a class="weekly-control" href="{{ route($routeName, $filters + ['date' => $today->toDateString()]) }}">Hôm nay</a>
        <a class="weekly-control" href="{{ route($routeName, $filters + ['date' => $reference->addDays($step)->toDateString()]) }}">{{ $singleDay ? 'Ngày sau' : 'Tuần sau' }}</a>
        <button class="weekly-control weekly-print" type="button" onclick="window.print()">In lịch</button>
    </div>

    @if ($schedules->isEmpty())
        <p class="weekly-empty">Không có buổi học trong khoảng đã chọn.</p>
    @endif

    <div class="weekly-scroll" role="region" tabindex="0" aria-labelledby="calendar-range">
        <table class="weekly-grid {{ $singleDay ? 'weekly-grid-day' : '' }}" aria-labelledby="calendar-range">
            <thead>
                <tr>
                    <th scope="col">Ca học</th>
                    @foreach ($days as $day => $label)
                        @php($date = $weekStart->addDays($day - 2))
                        <th scope="col" @class(['weekly-today' => $date->isSameDay($today)])>
                            {{ $label }}
                            <time datetime="{{ $date->toDateString() }}" @if($date->isSameDay($today)) aria-current="date" @endif>{{ $date->format('d/m') }}</time>
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($sessions as $session => $label)
                    <tr>
                        <th scope="row">{{ $label }}</th>
                        @foreach (array_keys($days) as $day)
                            <td>
                                <div class="weekly-cell">
                                    @foreach ($scheduledDays->get($day)?->get($session) ?? [] as $schedule)
                                        @php($type = match ($schedule->type) { 'theory', 'practice' => $schedule->type, default => 'other' })
                                        <article @class(['weekly-lesson', 'weekly-'.$type, 'weekly-suspended' => $schedule->suspended_for_date])>
                                            @if ($schedule->suspended_for_date)
                                                <span class="weekly-suspended-ribbon">Tạm ngưng</span>
                                            @endif
                                            <h3>{{ $schedule->subject?->subject_name ?? 'Chưa có môn học' }}</h3>
                                            <p class="weekly-course-code">{{ $classCode ?? $schedule->schoolClass?->class_code }} · {{ $schedule->subject?->subject_code }}</p>
                                            <p>{{ $types[$type] }}{{ $schedule->is_makeup ? ' · Học bù' : '' }}</p>
                                            <p>Tiết {{ $schedule->start_period }}–{{ $schedule->end_period }}<br>{{ substr($schedule->start_time, 0, 5) }}–{{ substr($schedule->end_time, 0, 5) }}</p>
                                            <p>Phòng {{ $schedule->room }}</p>
                                            @if ($schedule->suspended_for_date)
                                                <p><a href="{{ route($routeName, ['mode' => 'day', 'scope' => $scope, 'date' => $schedule->suspended_for_date]) }}">
                                                    Học bù {{ \Carbon\CarbonImmutable::parse($schedule->suspended_for_date)->format('d/m/Y') }}
                                                </a></p>
                                            @endif
                                            @if ($offeringStatuses === null)
                                                <p>GV {{ $schedule->teacher?->user?->name }}</p>
                                            @else
                                                @include('teacher.schedules.actions', ['sessionDate' => $weekStart->addDays($day - 2)])
                                            @endif
                                        </article>
                                    @endforeach
                                </div>
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <ul class="weekly-legend" aria-label="Chú giải">
        @foreach ($types as $type => $label)
            <li><span class="weekly-{{ $type }}" aria-hidden="true"></span>{{ $label }}</li>
        @endforeach
    </ul>
</section>
