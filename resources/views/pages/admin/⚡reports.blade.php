<?php

use App\Models\AdminUser;
use App\Models\Course;
use App\Models\CourseAssigned;
use App\Models\Lead;
use App\Models\Student;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Reports')] class extends Component {
    public string $period = 'weekly';
    public string $weekDate = '';
    public string $monthValue = '';

    public bool $showBreakdownModal = false;
    public string $breakdownTitle = '';
    public string $breakdownRole = '';
    public int $breakdownTotal = 0;
    public array $breakdownCourses = [];

    public function mount(): void
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);

        $this->weekDate = now()->toDateString();
        $this->monthValue = now()->format('Y-m');
    }

    #[Computed]
    public function dateRange(): array
    {
        if ($this->period === 'monthly') {
            try {
                $start = Carbon::createFromFormat('Y-m', $this->monthValue ?: now()->format('Y-m'))->startOfMonth();
            } catch (\Throwable) {
                $start = now()->startOfMonth();
            }

            return [
                'start' => $start,
                'end' => $start->copy()->endOfMonth(),
                'label' => $start->format('F Y'),
            ];
        }

        try {
            $anchor = Carbon::parse($this->weekDate ?: now()->toDateString());
        } catch (\Throwable) {
            $anchor = now();
        }

        $start = $anchor->copy()->startOfWeek();
        $end = $anchor->copy()->endOfWeek();

        return [
            'start' => $start,
            'end' => $end,
            'label' => $start->format('d/m/Y').' - '.$end->format('d/m/Y'),
        ];
    }

    #[Computed]
    public function newStudents()
    {
        $range = $this->dateRange;

        return Student::query()
            ->whereBetween('start_date', [$range['start']->toDateString(), $range['end']->toDateString()])
            ->orderByDesc('start_date')
            ->orderByDesc('student_id')
            ->get();
    }

    #[Computed]
    public function oldStudents()
    {
        $range = $this->dateRange;

        return Student::query()
            ->whereDate('start_date', '<', $range['start']->toDateString())
            ->orderByDesc('start_date')
            ->orderByDesc('student_id')
            ->get();
    }

    #[Computed]
    public function ongoingStudents()
    {
        $range = $this->dateRange;

        return Student::query()
            ->where(function ($q) use ($range) {
                $q->whereNull('start_date')
                    ->orWhereDate('start_date', '<=', $range['end']->toDateString());
            })
            ->where(function ($q) use ($range) {
                $q->whereNull('end_date')
                    ->orWhereDate('end_date', '>=', $range['start']->toDateString());
            })
            ->orderByDesc('student_id')
            ->get();
    }

    #[Computed]
    public function topSalesPeople()
    {
        $range = $this->dateRange;

        $activeSalesUsers = AdminUser::query()
            ->where('role', 'sales')
            ->where('active_status', true)
            ->orderBy('name')
            ->pluck('name');

        $fallbackSalesName = $activeSalesUsers->first() ?: __('Sales Team');

        $bySalesPerson = [];

        $recordBooking = function (string $salesName, string $courseName) use (&$bySalesPerson): void {
            if (! isset($bySalesPerson[$salesName])) {
                $bySalesPerson[$salesName] = [
                    'sales_person' => $salesName,
                    'count' => 0,
                    'courses' => [],
                ];
            }
            $bySalesPerson[$salesName]['count']++;
            $bySalesPerson[$salesName]['courses'][$courseName] = ($bySalesPerson[$salesName]['courses'][$courseName] ?? 0) + 1;
        };

        $assignments = CourseAssigned::query()
            ->with('lead')
            ->whereNotNull('lead_id')
            ->whereBetween('start_date', [$range['start']->toDateString(), $range['end']->toDateString()])
            ->get();

        if ($assignments->isNotEmpty()) {
            foreach ($assignments as $assignment) {
                $recordBooking(
                    $assignment->lead?->booked_by_name ?: $fallbackSalesName,
                    $assignment->course_name ?: __('Unspecified')
                );
            }
        } else {
            $bookedLeads = Lead::query()
                ->where('status', 'booked')
                ->whereBetween('lead_date', [$range['start']->toDateString(), $range['end']->toDateString()])
                ->get();

            foreach ($bookedLeads as $lead) {
                $salesName = $lead->booked_by_name ?: $fallbackSalesName;
                $names = array_filter(array_map('trim', explode(',', (string) $lead->course_interested)));
                foreach ($names as $courseName) {
                    $recordBooking($salesName, $courseName);
                }
            }
        }

        return collect(array_values($bySalesPerson))
            ->map(function (array $item): array {
                arsort($item['courses']);
                $item['course'] = collect($item['courses'])
                    ->map(fn ($c, $name) => $name.' ('.$c.')')
                    ->implode(', ');

                return $item;
            })
            ->sortByDesc('count')
            ->values();
    }

    #[Computed]
    public function topCoursesBookedBySales()
    {
        $range = $this->dateRange;

        $counts = [];

        $assignments = CourseAssigned::query()
            ->whereNotNull('lead_id')
            ->whereBetween('start_date', [$range['start']->toDateString(), $range['end']->toDateString()])
            ->get();

        if ($assignments->isNotEmpty()) {
            foreach ($assignments as $assignment) {
                $name = $assignment->course_name ?: __('Unspecified');
                $counts[$name] = ($counts[$name] ?? 0) + 1;
            }
        } else {
            $bookedLeads = Lead::query()
                ->where('status', 'booked')
                ->whereBetween('lead_date', [$range['start']->toDateString(), $range['end']->toDateString()])
                ->get();

            foreach ($bookedLeads as $lead) {
                $names = array_filter(array_map('trim', explode(',', (string) $lead->course_interested)));
                foreach ($names as $name) {
                    $counts[$name] = ($counts[$name] ?? 0) + 1;
                }
            }
        }

        arsort($counts);

        return collect($counts)->map(fn ($count, $course) => [
            'course' => $course,
            'count' => $count,
        ])->values();
    }

    #[Computed]
    public function topCoursesByTrainer()
    {
        $range = $this->dateRange;

        $assignments = CourseAssigned::query()
            ->whereBetween('start_date', [$range['start']->toDateString(), $range['end']->toDateString()])
            ->whereNotNull('teacher_name')
            ->where('teacher_name', '!=', '')
            ->get();

        $grouped = [];

        if ($assignments->isNotEmpty()) {
            foreach ($assignments as $assignment) {
                $key = $assignment->teacher_name;
                $courseName = $assignment->course_name ?: __('Unspecified');
                if (! isset($grouped[$key])) {
                    $grouped[$key] = [
                        'teacher' => $assignment->teacher_name,
                        'count' => 0,
                        'courses' => [],
                    ];
                }
                $grouped[$key]['count']++;
                $grouped[$key]['courses'][$courseName] = ($grouped[$key]['courses'][$courseName] ?? 0) + 1;
            }
        } else {
            $bookedLeads = Lead::query()
                ->where('status', 'booked')
                ->whereBetween('lead_date', [$range['start']->toDateString(), $range['end']->toDateString()])
                ->whereNotNull('demo_teacher_name')
                ->where('demo_teacher_name', '!=', '')
                ->get();

            foreach ($bookedLeads as $lead) {
                $names = array_filter(array_map('trim', explode(',', (string) $lead->course_interested)));
                foreach ($names as $courseName) {
                    $key = $lead->demo_teacher_name;
                    if (! isset($grouped[$key])) {
                        $grouped[$key] = [
                            'teacher' => $lead->demo_teacher_name,
                            'count' => 0,
                            'courses' => [],
                        ];
                    }
                    $grouped[$key]['count']++;
                    $grouped[$key]['courses'][$courseName] = ($grouped[$key]['courses'][$courseName] ?? 0) + 1;
                }
            }
        }

        return collect(array_values($grouped))->sortByDesc('count')->values();
    }

    public function openBreakdown(string $type, string $name): void
    {
        $row = $type === 'sales'
            ? $this->topSalesPeople->firstWhere('sales_person', $name)
            : $this->topCoursesByTrainer->firstWhere('teacher', $name);

        if (! $row) {
            return;
        }

        $coursesMap = $row['courses'] ?? [];
        arsort($coursesMap);

        $courseModels = Course::query()
            ->whereIn('course_name', array_keys($coursesMap))
            ->get()
            ->keyBy('course_name');

        $this->breakdownTitle = $name;
        $this->breakdownRole = $type === 'sales' ? __('Sales Team') : __('Trainer');
        $this->breakdownTotal = (int) ($row['count'] ?? 0);
        $this->breakdownCourses = collect($coursesMap)->map(function ($count, $courseName) use ($courseModels) {
            $course = $courseModels->get($courseName);

            return [
                'name' => $courseName,
                'count' => $count,
                'category' => $course?->category,
                'language' => $course?->course_language,
                'time_period' => $course?->time_period,
            ];
        })->values()->all();

        $this->showBreakdownModal = true;
    }
}; ?>

<div class="space-y-6">
    <!-- Header & Period Filter -->
    <div class="relative overflow-hidden rounded-2xl border border-zinc-200/90 bg-white/95 p-6 shadow-sm dark:border-zinc-800 dark:bg-zinc-900/95">
        <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-indigo-500 via-emerald-500 to-amber-500"></div>
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <flux:heading size="xl">{{ __('Weekly & Monthly Reports') }}</flux:heading>
                <flux:text class="mt-1">
                    {{ __('Student activity and top booked courses for :range', ['range' => $this->dateRange['label']]) }}
                </flux:text>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <div class="inline-flex rounded-xl border border-zinc-200 bg-zinc-50 p-1 dark:border-zinc-700 dark:bg-zinc-800">
                    <button type="button" wire:click="$set('period', 'weekly')" @class([
                        'cursor-pointer rounded-lg px-3 py-1.5 text-xs font-semibold transition',
                        'bg-zinc-900 text-white shadow-xs dark:bg-white dark:text-zinc-950' => $period === 'weekly',
                        'text-zinc-600 hover:text-zinc-900 dark:text-zinc-300 dark:hover:text-white' => $period !== 'weekly',
                    ])>
                        {{ __('Weekly') }}
                    </button>
                    <button type="button" wire:click="$set('period', 'monthly')" @class([
                        'cursor-pointer rounded-lg px-3 py-1.5 text-xs font-semibold transition',
                        'bg-zinc-900 text-white shadow-xs dark:bg-white dark:text-zinc-950' => $period === 'monthly',
                        'text-zinc-600 hover:text-zinc-900 dark:text-zinc-300 dark:hover:text-white' => $period !== 'monthly',
                    ])>
                        {{ __('Monthly') }}
                    </button>
                </div>

                @if ($period === 'weekly')
                    <flux:input wire:model.live="weekDate" type="date" aria-label="{{ __('Select week date') }}" />
                @else
                    <flux:input wire:model.live="monthValue" type="month" aria-label="{{ __('Select month') }}" />
                @endif
            </div>
        </div>
    </div>

    <!-- Summary KPI Cards -->
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
        <div class="relative overflow-hidden rounded-2xl border border-zinc-200/90 bg-white/95 p-5 shadow-sm dark:border-zinc-800 dark:bg-zinc-900/95">
            <div class="absolute inset-x-0 top-0 h-1 bg-emerald-500"></div>
            <p class="text-xs font-semibold tracking-wider text-zinc-500 uppercase dark:text-zinc-400">{{ __('New Students') }}</p>
            <p class="mt-2 text-3xl font-semibold text-zinc-950 dark:text-white">{{ $this->newStudents->count() }}</p>
            <p class="mt-1 text-xs text-emerald-600 dark:text-emerald-400">{{ __('Joined in selected period') }}</p>
        </div>

        <div class="relative overflow-hidden rounded-2xl border border-zinc-200/90 bg-white/95 p-5 shadow-sm dark:border-zinc-800 dark:bg-zinc-900/95">
            <div class="absolute inset-x-0 top-0 h-1 bg-amber-500"></div>
            <p class="text-xs font-semibold tracking-wider text-zinc-500 uppercase dark:text-zinc-400">{{ __('Old Students') }}</p>
            <p class="mt-2 text-3xl font-semibold text-zinc-950 dark:text-white">{{ $this->oldStudents->count() }}</p>
            <p class="mt-1 text-xs text-amber-600 dark:text-amber-400">{{ __('Enrolled before period') }}</p>
        </div>

        <div class="relative overflow-hidden rounded-2xl border border-zinc-200/90 bg-white/95 p-5 shadow-sm dark:border-zinc-800 dark:bg-zinc-900/95">
            <div class="absolute inset-x-0 top-0 h-1 bg-sky-500"></div>
            <p class="text-xs font-semibold tracking-wider text-zinc-500 uppercase dark:text-zinc-400">{{ __('Ongoing Students') }}</p>
            <p class="mt-2 text-3xl font-semibold text-zinc-950 dark:text-white">{{ $this->ongoingStudents->count() }}</p>
            <p class="mt-1 text-xs text-sky-600 dark:text-sky-400">{{ __('Currently studying') }}</p>
        </div>

        <div class="relative overflow-hidden rounded-2xl border border-zinc-200/90 bg-white/95 p-5 shadow-sm dark:border-zinc-800 dark:bg-zinc-900/95">
            <div class="absolute inset-x-0 top-0 h-1 bg-indigo-500"></div>
            <p class="text-xs font-semibold tracking-wider text-zinc-500 uppercase dark:text-zinc-400">{{ __('Top Sales Person') }}</p>
            @php($topSales = $this->topSalesPeople->first())
            <p class="mt-2 text-3xl font-semibold text-zinc-950 dark:text-white">{{ $topSales['count'] ?? 0 }}</p>
            <p class="mt-1 break-words text-xs text-indigo-600 dark:text-indigo-400">{{ $topSales['sales_person'] ?? __('No bookings') }}</p>
        </div>

        <div class="relative overflow-hidden rounded-2xl border border-zinc-200/90 bg-white/95 p-5 shadow-sm dark:border-zinc-800 dark:bg-zinc-900/95">
            <div class="absolute inset-x-0 top-0 h-1 bg-violet-500"></div>
            <p class="text-xs font-semibold tracking-wider text-zinc-500 uppercase dark:text-zinc-400">{{ __('Top Trainer Course') }}</p>
            @php($topTrainer = $this->topCoursesByTrainer->first())
            <p class="mt-2 text-3xl font-semibold text-zinc-950 dark:text-white">{{ $topTrainer['count'] ?? 0 }}</p>
            <p class="mt-1 break-words text-xs text-violet-600 dark:text-violet-400">{{ $topTrainer ? $topTrainer['teacher'] : __('No bookings') }}</p>
        </div>
    </div>

    <!-- Course Rankings: Sales Team & Trainers -->
    <div class="grid gap-6 lg:grid-cols-2">
        <div class="overflow-hidden rounded-2xl border border-zinc-200/90 bg-white/95 shadow-lg shadow-zinc-900/5 dark:border-zinc-800 dark:bg-zinc-900/95">
            <div class="border-b border-indigo-100 bg-indigo-50/70 px-6 py-4 dark:border-indigo-500/20 dark:bg-indigo-500/10">
                <h2 class="text-base font-semibold text-zinc-950 dark:text-white">{{ __('Top Sales People (Highest Courses Booked)') }}</h2>
                <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ $this->dateRange['label'] }}</p>
            </div>
            <div class="divide-y divide-zinc-200/80 dark:divide-zinc-800">
                @forelse ($this->topSalesPeople as $row)
                    <div class="flex items-center justify-between gap-3 px-6 py-3.5 text-sm">
                        <span class="break-words font-medium text-zinc-900 dark:text-white">{{ $row['sales_person'] }}</span>
                        <button type="button" wire:click="openBreakdown('sales', {{ \Illuminate\Support\Js::from($row['sales_person']) }})" class="cursor-pointer inline-flex min-w-8 shrink-0 items-center justify-center rounded-full bg-indigo-50 px-2.5 py-0.5 text-xs font-semibold text-indigo-700 transition hover:bg-indigo-100 dark:bg-indigo-500/15 dark:text-indigo-300 dark:hover:bg-indigo-500/30">
                            {{ $row['count'] }}
                        </button>
                    </div>
                @empty
                    <div class="px-6 py-10 text-center text-xs text-zinc-500 dark:text-zinc-400">{{ __('No course bookings in this period.') }}</div>
                @endforelse
            </div>
        </div>

        <div class="overflow-hidden rounded-2xl border border-zinc-200/90 bg-white/95 shadow-lg shadow-zinc-900/5 dark:border-zinc-800 dark:bg-zinc-900/95">
            <div class="border-b border-violet-100 bg-violet-50/70 px-6 py-4 dark:border-violet-500/20 dark:bg-violet-500/10">
                <h2 class="text-base font-semibold text-zinc-950 dark:text-white">{{ __('Highest Course Booked by Trainer') }}</h2>
                <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ $this->dateRange['label'] }}</p>
            </div>
            <div class="divide-y divide-zinc-200/80 dark:divide-zinc-800">
                @forelse ($this->topCoursesByTrainer as $row)
                    <div class="flex items-center justify-between gap-3 px-6 py-3.5 text-sm">
                        <span class="break-words font-medium text-zinc-900 dark:text-white">{{ $row['teacher'] }}</span>
                        <button type="button" wire:click="openBreakdown('trainer', {{ \Illuminate\Support\Js::from($row['teacher']) }})" class="cursor-pointer inline-flex min-w-8 shrink-0 items-center justify-center rounded-full bg-violet-50 px-2.5 py-0.5 text-xs font-semibold text-violet-700 transition hover:bg-violet-100 dark:bg-violet-500/15 dark:text-violet-300 dark:hover:bg-violet-500/30">
                            {{ $row['count'] }}
                        </button>
                    </div>
                @empty
                    <div class="px-6 py-10 text-center text-xs text-zinc-500 dark:text-zinc-400">{{ __('No trainer bookings in this period.') }}</div>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Student Lists: New, Old, Ongoing -->
    <div class="grid gap-6 lg:grid-cols-3">
        <div class="overflow-hidden rounded-2xl border border-zinc-200/90 bg-white/95 shadow-sm dark:border-zinc-800 dark:bg-zinc-900/95">
            <div class="flex items-center justify-between border-b border-emerald-100 bg-emerald-50/70 px-5 py-3.5 dark:border-emerald-500/20 dark:bg-emerald-500/10">
                <h3 class="text-sm font-semibold text-zinc-950 dark:text-white">{{ __('New Students') }}</h3>
                <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300">{{ $this->newStudents->count() }}</span>
            </div>
            <div class="max-h-72 divide-y divide-zinc-200/80 overflow-y-auto dark:divide-zinc-800">
                @forelse ($this->newStudents as $s)
                    <div class="px-5 py-3 text-xs">
                        <p class="font-medium text-zinc-900 dark:text-white">{{ $s->student_name ?: $s->student_phone_no }} <span class="font-mono text-zinc-400">{{ $s->student_number }}</span></p>
                        <p class="text-zinc-500 dark:text-zinc-400">{{ $s->course_studying }} · {{ $s->start_date?->format('d/m/Y') ?: '—' }}</p>
                    </div>
                @empty
                    <div class="px-5 py-8 text-center text-xs text-zinc-500 dark:text-zinc-400">{{ __('No new students.') }}</div>
                @endforelse
            </div>
        </div>

        <div class="overflow-hidden rounded-2xl border border-zinc-200/90 bg-white/95 shadow-sm dark:border-zinc-800 dark:bg-zinc-900/95">
            <div class="flex items-center justify-between border-b border-amber-100 bg-amber-50/70 px-5 py-3.5 dark:border-amber-500/20 dark:bg-amber-500/10">
                <h3 class="text-sm font-semibold text-zinc-950 dark:text-white">{{ __('Old Students') }}</h3>
                <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-700 dark:bg-amber-500/20 dark:text-amber-300">{{ $this->oldStudents->count() }}</span>
            </div>
            <div class="max-h-72 divide-y divide-zinc-200/80 overflow-y-auto dark:divide-zinc-800">
                @forelse ($this->oldStudents as $s)
                    <div class="px-5 py-3 text-xs">
                        <p class="font-medium text-zinc-900 dark:text-white">{{ $s->student_name ?: $s->student_phone_no }} <span class="font-mono text-zinc-400">{{ $s->student_number }}</span></p>
                        <p class="text-zinc-500 dark:text-zinc-400">{{ $s->course_studying }} · {{ $s->start_date?->format('d/m/Y') ?: '—' }}</p>
                    </div>
                @empty
                    <div class="px-5 py-8 text-center text-xs text-zinc-500 dark:text-zinc-400">{{ __('No old students.') }}</div>
                @endforelse
            </div>
        </div>

        <div class="overflow-hidden rounded-2xl border border-zinc-200/90 bg-white/95 shadow-sm dark:border-zinc-800 dark:bg-zinc-900/95">
            <div class="flex items-center justify-between border-b border-sky-100 bg-sky-50/70 px-5 py-3.5 dark:border-sky-500/20 dark:bg-sky-500/10">
                <h3 class="text-sm font-semibold text-zinc-950 dark:text-white">{{ __('Ongoing Students') }}</h3>
                <span class="rounded-full bg-sky-100 px-2.5 py-0.5 text-xs font-semibold text-sky-700 dark:bg-sky-500/20 dark:text-sky-300">{{ $this->ongoingStudents->count() }}</span>
            </div>
            <div class="max-h-72 divide-y divide-zinc-200/80 overflow-y-auto dark:divide-zinc-800">
                @forelse ($this->ongoingStudents as $s)
                    <div class="px-5 py-3 text-xs">
                        <p class="font-medium text-zinc-900 dark:text-white">{{ $s->student_name ?: $s->student_phone_no }} <span class="font-mono text-zinc-400">{{ $s->student_number }}</span></p>
                        <p class="text-zinc-500 dark:text-zinc-400">{{ $s->course_studying }} · {{ $s->teacher_assigned ?: '—' }}</p>
                    </div>
                @empty
                    <div class="px-5 py-8 text-center text-xs text-zinc-500 dark:text-zinc-400">{{ __('No ongoing students.') }}</div>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Course Breakdown Popup -->
    <flux:modal wire:model="showBreakdownModal" class="w-full max-w-lg">
        <div class="space-y-4">
            <div class="flex items-start justify-between gap-3 border-b border-zinc-200 pb-3 pr-8 dark:border-zinc-800">
                <div>
                    <flux:heading size="lg">{{ $breakdownTitle }}</flux:heading>
                    <flux:text class="mt-0.5">
                        {{ $breakdownRole }} · {{ $this->dateRange['label'] }}
                    </flux:text>
                </div>
                <span class="inline-flex shrink-0 items-center rounded-full bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300">
                    {{ __(':count booked', ['count' => $breakdownTotal]) }}
                </span>
            </div>

            <div class="max-h-80 space-y-2 overflow-y-auto">
                @forelse ($breakdownCourses as $courseItem)
                    <div class="flex items-center justify-between gap-3 rounded-xl border border-zinc-200 bg-zinc-50/70 px-4 py-3 text-sm dark:border-zinc-800 dark:bg-zinc-900/60">
                        <div class="min-w-0">
                            <p class="font-medium text-zinc-900 dark:text-white">{{ $courseItem['name'] }}</p>
                            @if ($courseItem['category'] || $courseItem['language'] || $courseItem['time_period'])
                                <p class="mt-0.5 text-xs text-zinc-500 dark:text-zinc-400">
                                    {{ collect([$courseItem['category'], $courseItem['language'], $courseItem['time_period']])->filter()->implode(' · ') }}
                                </p>
                            @endif
                        </div>
                        <span class="inline-flex min-w-8 shrink-0 items-center justify-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300">
                            {{ $courseItem['count'] }}
                        </span>
                    </div>
                @empty
                    <p class="py-6 text-center text-xs text-zinc-500 dark:text-zinc-400">{{ __('No course details found.') }}</p>
                @endforelse
            </div>

            <div class="flex justify-end pt-2">
                <flux:button variant="primary" type="button" wire:click="$set('showBreakdownModal', false)">{{ __('Close') }}</flux:button>
            </div>
        </div>
    </flux:modal>
</div>
