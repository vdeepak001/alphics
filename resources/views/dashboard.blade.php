<x-layouts::app :title="__('Dashboard')">
    @php
        $adminUsersCount = \App\Models\AdminUser::count();
        $coursesCount = \App\Models\Course::count();
        $leadsCount = \App\Models\Lead::visibleToUser(auth()->user())->count();
        $studentsCount = \App\Models\Student::visibleToUser(auth()->user())->count();
        $isTeacher = auth()->user()?->isTeacher() ?? false;
        $isSales = auth()->user()?->isSales() ?? false;
        $isSalesAdmin = auth()->user()?->isSalesAdmin() ?? false;
        $isSalesDashboard = $isSales || $isSalesAdmin;
        $salesStatusCounts = $isSalesDashboard
            ? ($isSalesAdmin ? \App\Models\Lead::query() : \App\Models\Lead::visibleToUser(auth()->user()))
                ->selectRaw('status, COUNT(*) as aggregate')
                ->groupBy('status')
                ->pluck('aggregate', 'status')
            : collect();
        $teacherName = auth()->user()?->name;
        $recentLeads = \App\Models\Lead::query()
            ->when($isSales, function ($query) use ($teacherName) {
                $query->where(function ($q) use ($teacherName) {
                    $q->where('status', 'open')
                        ->orWhere(function ($blockQ) use ($teacherName) {
                            $blockQ->where('status', 'block')
                                ->where('sales_person_name', $teacherName)
                                ->where(function ($b) use ($teacherName) {
                                    $b->whereNull('booked_by_name')
                                        ->orWhere('booked_by_name', $teacherName);
                                });
                        });
                });
            })
            ->when($isTeacher, function ($query) use ($teacherName) {
                $query->whereIn('status', ['block', 'demo'])
                    ->where(function ($q) use ($teacherName) {
                        $q->whereNull('demo_teacher_name')->orWhere('demo_teacher_name', $teacherName);
                    });
            })
            ->when($isSalesAdmin, fn ($q) => $q->whereIn('status', ['open', 'block']))
            ->when(! $isSalesDashboard && ! $isTeacher, fn ($q) => $q->whereIn('status', ['open', 'block', 'demo']))
            ->orderByDesc('lead_id')
            ->when(! $isSalesDashboard, fn ($q) => $q->limit(5))
            ->get();
        $bookedLeadsQuery = $isTeacher
            ? \App\Models\Lead::query()
                ->where('status', 'booked')
                ->where(function ($q) use ($teacherName) {
                    $q->whereNull('demo_teacher_name')->orWhere('demo_teacher_name', $teacherName);
                })
            : null;
        $activeStudentsCount = $bookedLeadsQuery ? (clone $bookedLeadsQuery)->count() : 0;
        $bookedLeads = $bookedLeadsQuery ? $bookedLeadsQuery->orderByDesc('lead_id')->limit(5)->get() : collect();
        $reminderDate = request()->string('reminder_date')->toString() ?: now()->toDateString();
        $callLaterReminders = !$isTeacher
            ? \App\Models\Lead::query()
                ->visibleToUser(auth()->user())
                ->where('status', 'call_later')
                ->whereDate('call_later_date', '<=', $reminderDate)
                ->orderByDesc('call_later_date')
                ->orderByDesc('lead_id')
                ->get()
            : collect();

        $isSuperAdmin = auth()->user()?->isSuperAdmin() ?? false;
        $chartDay = now()->startOfDay();
        $chartMonth = $chartDay->copy()->startOfMonth();
        $sourceMonth = now()->startOfMonth();
        $leadStatusChart = [];
        $leadSourceChart = [];
        $teacherOccupation = collect();
        $totalActiveStudentsCount = 0;
        $dailyLeadChart = [];
        $leadsOnChartDate = 0;
        $leadsInChartMonth = 0;
        $bookedInChartMonth = 0;
        $leadsInSourceMonth = 0;
        $chartMax = 1;
        $leadStatusStyles = [
            'open' => ['bar' => 'bg-sky-500', 'dot' => 'bg-sky-500'],
            'call_later' => ['bar' => 'bg-amber-500', 'dot' => 'bg-amber-500'],
            'details_shared' => ['bar' => 'bg-cyan-500', 'dot' => 'bg-cyan-500'],
            'not_interested' => ['bar' => 'bg-zinc-400', 'dot' => 'bg-zinc-400'],
            'no_response' => ['bar' => 'bg-slate-400', 'dot' => 'bg-slate-400'],
            'block' => ['bar' => 'bg-rose-500', 'dot' => 'bg-rose-500'],
            'demo' => ['bar' => 'bg-purple-600', 'dot' => 'bg-purple-600'],
            'booked' => ['bar' => 'bg-emerald-500', 'dot' => 'bg-emerald-500'],
        ];

        if ($isSuperAdmin) {
            $leadsChartDateInput = request()->string('leads_chart_date')->toString();
            $leadsChartMonthInput = request()->string('leads_chart_month')->toString();

            try {
                $chartDay =
                    $leadsChartDateInput !== ''
                        ? \Illuminate\Support\Carbon::parse($leadsChartDateInput)->startOfDay()
                        : now()->startOfDay();
            } catch (\Throwable) {
                $chartDay = now()->startOfDay();
            }

            try {
                $chartMonth =
                    $leadsChartMonthInput !== ''
                        ? \Illuminate\Support\Carbon::createFromFormat('Y-m', $leadsChartMonthInput)->startOfMonth()
                        : $chartDay->copy()->startOfMonth();
            } catch (\Throwable) {
                $chartMonth = $chartDay->copy()->startOfMonth();
            }

            $monthStart = $chartMonth->copy()->startOfMonth();
            $monthEnd = $monthStart->copy()->endOfMonth();
            $countsByDay = \App\Models\Lead::query()
                ->whereBetween('lead_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
                ->selectRaw('lead_date, COUNT(*) as aggregate')
                ->groupBy('lead_date')
                ->pluck('aggregate', 'lead_date')
                ->mapWithKeys(
                    fn($total, $day) => [
                        \Illuminate\Support\Carbon::parse((string) $day)->toDateString() => (int) $total,
                    ],
                )
                ->all();

            $bookedByDay = \App\Models\Lead::query()
                ->where('status', 'booked')
                ->whereBetween('lead_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
                ->selectRaw('lead_date, COUNT(*) as aggregate')
                ->groupBy('lead_date')
                ->pluck('aggregate', 'lead_date')
                ->mapWithKeys(
                    fn($total, $day) => [
                        \Illuminate\Support\Carbon::parse((string) $day)->toDateString() => (int) $total,
                    ],
                )
                ->all();

            for ($dayNumber = 1; $dayNumber <= $monthStart->daysInMonth; $dayNumber++) {
                $date = $monthStart->copy()->day($dayNumber);
                $key = $date->toDateString();
                $dailyLeadChart[] = [
                    'date' => $key,
                    'day' => (string) $dayNumber,
                    'count' => (int) ($countsByDay[$key] ?? 0),
                    'booked_count' => (int) ($bookedByDay[$key] ?? 0),
                    'selected' => $key === $chartDay->toDateString(),
                ];
            }

            $chartMax = max(1, ...array_column($dailyLeadChart, 'count'));
            $leadsInChartMonth = array_sum(array_column($dailyLeadChart, 'count'));
            $bookedInChartMonth = array_sum(array_column($dailyLeadChart, 'booked_count'));

            $statusRows = \App\Models\Lead::query()
                ->whereDate('lead_date', $chartDay->toDateString())
                ->selectRaw('status, COUNT(*) as aggregate')
                ->groupBy('status')
                ->pluck('aggregate', 'status');
            $leadsOnChartDate = (int) $statusRows->sum();

            foreach (\App\Models\Lead::STATUSES as $status => $label) {
                $count = (int) ($statusRows[$status] ?? 0);
                $leadStatusChart[] = [
                    'label' => $label,
                    'count' => $count,
                    'percent' => $leadsOnChartDate > 0 ? (int) round(($count / $leadsOnChartDate) * 100) : 0,
                    'bar' => $leadStatusStyles[$status]['bar'] ?? 'bg-zinc-500',
                    'dot' => $leadStatusStyles[$status]['dot'] ?? 'bg-zinc-500',
                ];
            }

            $sourceMonthInput = request()->string('source_month')->toString();
            try {
                $sourceMonth =
                    $sourceMonthInput !== ''
                        ? \Illuminate\Support\Carbon::createFromFormat('Y-m', $sourceMonthInput)->startOfMonth()
                        : now()->startOfMonth();
            } catch (\Throwable) {
                $sourceMonth = now()->startOfMonth();
            }

            $sourceMonthStart = $sourceMonth->copy()->startOfMonth();
            $sourceMonthEnd = $sourceMonth->copy()->endOfMonth();
            $sourceRows = \App\Models\Lead::query()
                ->whereBetween('lead_date', [$sourceMonthStart->toDateString(), $sourceMonthEnd->toDateString()])
                ->selectRaw('lead_from, COUNT(*) as aggregate')
                ->groupBy('lead_from')
                ->pluck('aggregate', 'lead_from');
            $leadsInSourceMonth = (int) $sourceRows->sum();

            $sourceStyles = [
                'Whatsapp' => ['bar' => 'bg-emerald-500', 'dot' => 'bg-emerald-500', 'hex' => '#10b981'],
                'Instagram' => ['bar' => 'bg-pink-500', 'dot' => 'bg-pink-500', 'hex' => '#ec4899'],
                'Facebook' => ['bar' => 'bg-blue-500', 'dot' => 'bg-blue-500', 'hex' => '#3b82f6'],
                'Website' => ['bar' => 'bg-indigo-500', 'dot' => 'bg-indigo-500', 'hex' => '#6366f1'],
                'Linkedin' => ['bar' => 'bg-sky-600', 'dot' => 'bg-sky-600', 'hex' => '#0284c7'],
                'Reference' => ['bar' => 'bg-amber-500', 'dot' => 'bg-amber-500', 'hex' => '#f59e0b'],
                'School' => ['bar' => 'bg-teal-500', 'dot' => 'bg-teal-500', 'hex' => '#14b8a6'],
                'Offline' => ['bar' => 'bg-orange-500', 'dot' => 'bg-orange-500', 'hex' => '#f97316'],
                'Vacancy' => ['bar' => 'bg-purple-500', 'dot' => 'bg-purple-500', 'hex' => '#a855f7'],
            ];

            $sourceDailyRaw = \App\Models\Lead::query()
                ->whereBetween('lead_date', [$sourceMonthStart->toDateString(), $sourceMonthEnd->toDateString()])
                ->selectRaw('lead_date, lead_from, COUNT(*) as aggregate')
                ->groupBy('lead_date', 'lead_from')
                ->get();

            $sourceDailyLookup = [];
            foreach ($sourceDailyRaw as $row) {
                $dKey = \Illuminate\Support\Carbon::parse((string) $row->lead_date)->toDateString();
                $sourceDailyLookup[$row->lead_from][$dKey] = (int) $row->aggregate;
            }

            $sourceDailyMax = 1;
            foreach (\App\Models\Lead::LEAD_SOURCES as $source) {
                $count = (int) ($sourceRows[$source] ?? 0);
                $dailySeries = [];
                for ($dayNumber = 1; $dayNumber <= $sourceMonthStart->daysInMonth; $dayNumber++) {
                    $dKey = $sourceMonthStart->copy()->day($dayNumber)->toDateString();
                    $dayCount = (int) ($sourceDailyLookup[$source][$dKey] ?? 0);
                    $sourceDailyMax = max($sourceDailyMax, $dayCount);
                    $dailySeries[] = [
                        'date' => $dKey,
                        'day' => (string) $dayNumber,
                        'count' => $dayCount,
                    ];
                }
                $leadSourceChart[] = [
                    'label' => $source,
                    'count' => $count,
                    'percent' => $leadsInSourceMonth > 0 ? (int) round(($count / $leadsInSourceMonth) * 100) : 0,
                    'bar' => $sourceStyles[$source]['bar'] ?? 'bg-zinc-500',
                    'dot' => $sourceStyles[$source]['dot'] ?? 'bg-zinc-500',
                    'hex' => $sourceStyles[$source]['hex'] ?? '#71717a',
                    'daily' => $dailySeries,
                ];
            }

            $activeStudentCountsByTeacher = \App\Models\Student::query()
                ->whereNull('end_date')
                ->selectRaw('teacher_assigned, COUNT(*) as aggregate')
                ->groupBy('teacher_assigned')
                ->pluck('aggregate', 'teacher_assigned');

            $totalActiveStudentsCount = (int) $activeStudentCountsByTeacher->sum();

            $teacherNames = \App\Models\AdminUser::query()
                ->where('role', 'teacher')
                ->where('active_status', true)
                ->orderBy('name')
                ->pluck('name')
                ->merge($activeStudentCountsByTeacher->keys()->filter())
                ->unique()
                ->values();

            $teacherOccupation = $teacherNames
                ->map(
                    fn($name) => [
                        'name' => $name,
                        'count' => (int) ($activeStudentCountsByTeacher[$name] ?? 0),
                    ],
                )
                ->sortByDesc('count')
                ->values();
        }
    @endphp

    <div class="space-y-6">
        <!-- Hero Command Banner -->
        <div class="relative overflow-hidden rounded-2xl bg-zinc-950 p-6 text-white shadow-xl sm:p-8">
            <div class="pointer-events-none absolute inset-0" aria-hidden="true">
                <div class="absolute -top-20 -right-12 size-64 rounded-full bg-indigo-500/25 blur-3xl"></div>
                <div class="absolute -bottom-24 left-1/3 size-64 rounded-full bg-emerald-500/20 blur-3xl"></div>
                <div
                    class="absolute inset-0 bg-[radial-gradient(#ffffff12_1px,transparent_1px)] [background-size:22px_22px]">
                </div>
            </div>

            <div class="relative z-10 flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <div
                        class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/5 px-3 py-1 text-xs font-medium text-indigo-300">
                        <span class="size-1.5 rounded-full bg-emerald-400"></span>
                        {{ str(auth()->user()->role ?? 'user')->replace('_', ' ')->title() }} {{ __('Workspace') }}
                    </div>
                    <h1 class="mt-3 text-2xl font-semibold tracking-tight sm:text-3xl">
                        {{ __('Welcome back, :name', ['name' => auth()->user()->name]) }}
                    </h1>
                    <p class="mt-1.5 text-sm text-zinc-400">
                        {{ __('Monitor online teachers, active courses, admissions leads, and enrolled students in real time.') }}
                    </p>
                </div>

                <div class="flex flex-wrap gap-2.5">
                    @if (auth()->user()?->isSuperAdmin())
                        <a href="{{ route('courses.index') }}" wire:navigate
                            class="rounded-xl border border-white/15 bg-white/10 px-4 py-2.5 text-xs font-medium text-white backdrop-blur-xs transition hover:bg-white/20">
                            {{ __('+ Manage Courses') }}
                        </a>
                    @endif
                    @if (auth()->user()?->canManageLeads())
                        <a href="{{ route('leads.index', ['create' => 1]) }}" wire:navigate
                            class="rounded-xl bg-white px-4 py-2.5 text-xs font-medium text-zinc-950 shadow-sm transition hover:bg-zinc-200">
                            {{ __('+ Add Leads') }}
                        </a>
                    @endif
                </div>
            </div>
        </div>

        <!-- Summary KPI Cards -->
        @if ($isSalesDashboard)
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5">
                <a href="{{ route('leads.index', ['status' => 'block']) }}" wire:navigate
                    class="group relative overflow-hidden rounded-2xl border border-zinc-200/90 bg-white/95 p-5 shadow-sm transition duration-200 hover:-translate-y-0.5 hover:border-rose-300 hover:shadow-lg dark:border-zinc-800 dark:bg-zinc-900/95 dark:hover:border-rose-500/50">
                    <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-rose-500 to-pink-500"></div>
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-semibold tracking-wider text-zinc-500 uppercase dark:text-zinc-400">
                            {{ __('Lock') }}</p>
                        <span class="flex size-8 items-center justify-center rounded-lg bg-rose-50 text-rose-600 dark:bg-rose-500/15 dark:text-rose-400">
                            <flux:icon name="lock-closed" class="size-4" />
                        </span>
                    </div>
                    <p class="mt-3 text-3xl font-semibold tracking-tight text-zinc-950 dark:text-white">
                        {{ (int) ($salesStatusCounts['block'] ?? 0) }}</p>
                    <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ __('Locked leads') }}</p>
                </a>

                <a href="{{ route('leads.index', ['status' => 'demo']) }}" wire:navigate
                    class="group relative overflow-hidden rounded-2xl border border-zinc-200/90 bg-white/95 p-5 shadow-sm transition duration-200 hover:-translate-y-0.5 hover:border-purple-300 hover:shadow-lg dark:border-zinc-800 dark:bg-zinc-900/95 dark:hover:border-purple-500/50">
                    <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-purple-500 to-violet-500"></div>
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-semibold tracking-wider text-zinc-500 uppercase dark:text-zinc-400">
                            {{ __('Demo') }}</p>
                        <span class="flex size-8 items-center justify-center rounded-lg bg-purple-50 text-purple-600 dark:bg-purple-500/15 dark:text-purple-400">
                            <flux:icon name="presentation-chart-line" class="size-4" />
                        </span>
                    </div>
                    <p class="mt-3 text-3xl font-semibold tracking-tight text-zinc-950 dark:text-white">
                        {{ (int) ($salesStatusCounts['demo'] ?? 0) }}</p>
                    <p class="mt-1 text-xs text-purple-600 dark:text-purple-400">{{ __('Demo scheduled') }}</p>
                </a>

                <a href="{{ route('leads.index', ['status' => 'booked']) }}" wire:navigate
                    class="group relative overflow-hidden rounded-2xl border border-zinc-200/90 bg-white/95 p-5 shadow-sm transition duration-200 hover:-translate-y-0.5 hover:border-emerald-300 hover:shadow-lg dark:border-zinc-800 dark:bg-zinc-900/95 dark:hover:border-emerald-500/50">
                    <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-emerald-500 to-teal-500"></div>
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-semibold tracking-wider text-zinc-500 uppercase dark:text-zinc-400">
                            {{ __('Booked') }}</p>
                        <span class="flex size-8 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400">
                            <flux:icon name="check-circle" class="size-4" />
                        </span>
                    </div>
                    <p class="mt-3 text-3xl font-semibold tracking-tight text-zinc-950 dark:text-white">
                        {{ (int) ($salesStatusCounts['booked'] ?? 0) }}</p>
                    <p class="mt-1 text-xs text-emerald-600 dark:text-emerald-400">{{ __('Enrolled students') }}</p>
                </a>

                <a href="{{ route('leads.index', ['status' => 'call_later']) }}" wire:navigate
                    class="group relative overflow-hidden rounded-2xl border border-zinc-200/90 bg-white/95 p-5 shadow-sm transition duration-200 hover:-translate-y-0.5 hover:border-amber-300 hover:shadow-lg dark:border-zinc-800 dark:bg-zinc-900/95 dark:hover:border-amber-500/50">
                    <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-amber-500 to-orange-500"></div>
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-semibold tracking-wider text-zinc-500 uppercase dark:text-zinc-400">
                            {{ __('Call Later') }}</p>
                        <span class="flex size-8 items-center justify-center rounded-lg bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-400">
                            <flux:icon name="phone" class="size-4" />
                        </span>
                    </div>
                    <p class="mt-3 text-3xl font-semibold tracking-tight text-zinc-950 dark:text-white">
                        {{ (int) ($salesStatusCounts['call_later'] ?? 0) }}</p>
                    <p class="mt-1 text-xs text-amber-600 dark:text-amber-400">{{ __('Follow-up scheduled') }}</p>
                </a>

                <a href="{{ route('leads.index', ['status' => 'not_interested']) }}" wire:navigate
                    class="group relative overflow-hidden rounded-2xl border border-zinc-200/90 bg-white/95 p-5 shadow-sm transition duration-200 hover:-translate-y-0.5 hover:border-zinc-300 hover:shadow-lg dark:border-zinc-800 dark:bg-zinc-900/95 dark:hover:border-zinc-600">
                    <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-zinc-400 to-slate-500"></div>
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-semibold tracking-wider text-zinc-500 uppercase dark:text-zinc-400">
                            {{ __('Not Interested / No Response') }}</p>
                        <span class="flex size-8 items-center justify-center rounded-lg bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300">
                            <flux:icon name="x-circle" class="size-4" />
                        </span>
                    </div>
                    <p class="mt-3 text-3xl font-semibold tracking-tight text-zinc-950 dark:text-white">
                        {{ (int) (($salesStatusCounts['not_interested'] ?? 0) + ($salesStatusCounts['no_response'] ?? 0)) }}</p>
                    <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">{{ __('Closed / unreachable') }}</p>
                </a>
            </div>
        @else
        <div @class([
            'grid gap-4 sm:grid-cols-2',
            'xl:grid-cols-4' => auth()->user()?->isSuperAdmin(),
            'xl:grid-cols-3' =>
                !auth()->user()?->isSuperAdmin() && auth()->user()?->canManageLeads(),
            'xl:grid-cols-2' => !auth()->user()?->canManageLeads(),
        ])>
            @if (auth()->user()?->isSuperAdmin())
                <a href="{{ route('admin-users.index') }}" wire:navigate
                    class="group relative overflow-hidden rounded-2xl border border-zinc-200/90 bg-white/95 p-5 shadow-sm transition duration-200 hover:-translate-y-0.5 hover:border-amber-300 hover:shadow-lg dark:border-zinc-800 dark:bg-zinc-900/95 dark:hover:border-amber-500/50">
                    <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-amber-500 to-orange-500"></div>
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-semibold tracking-wider text-zinc-500 uppercase dark:text-zinc-400">
                            {{ __('Admin Users') }}</p>
                        <span
                            class="flex size-8 items-center justify-center rounded-lg bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-400">
                            <flux:icon name="users" class="size-4" />
                        </span>
                    </div>
                    <p class="mt-3 text-3xl font-semibold tracking-tight text-zinc-950 dark:text-white">
                        {{ $adminUsersCount }}</p>
                    <p class="mt-1 text-xs text-amber-600 dark:text-amber-400">
                        {{ __('Super Admins, Teachers & Sales') }}</p>
                </a>
            @endif

            @if (auth()->user()?->canManageLeads())
                <a href="{{ route('leads.index') }}" wire:navigate
                    class="group relative overflow-hidden rounded-2xl border border-zinc-200/90 bg-white/95 p-5 shadow-sm transition duration-200 hover:-translate-y-0.5 hover:border-emerald-300 hover:shadow-lg dark:border-zinc-800 dark:bg-zinc-900/95 dark:hover:border-emerald-500/50">
                    <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-emerald-500 to-teal-500"></div>
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-semibold tracking-wider text-zinc-500 uppercase dark:text-zinc-400">
                            {{ __('Leads') }}</p>
                        <span
                            class="flex size-8 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400">
                            <flux:icon name="funnel" class="size-4" />
                        </span>
                    </div>
                    <p class="mt-3 text-3xl font-semibold tracking-tight text-zinc-950 dark:text-white">
                        {{ $leadsCount }}</p>
                    <p class="mt-1 text-xs text-emerald-600 dark:text-emerald-400">
                        {{ __('Open, Demo & Moved pipeline') }}</p>
                </a>
            @endif

            <a href="{{ route('students.index') }}" wire:navigate
                class="group relative overflow-hidden rounded-2xl border border-zinc-200/90 bg-white/95 p-5 shadow-sm transition duration-200 hover:-translate-y-0.5 hover:border-sky-300 hover:shadow-lg dark:border-zinc-800 dark:bg-zinc-900/95 dark:hover:border-sky-500/50">
                <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-sky-500 to-cyan-500"></div>
                <div class="flex items-center justify-between">
                    <p class="text-xs font-semibold tracking-wider text-zinc-500 uppercase dark:text-zinc-400">
                        {{ __('Students') }}</p>
                    <span
                        class="flex size-8 items-center justify-center rounded-lg bg-sky-50 text-sky-600 dark:bg-sky-500/15 dark:text-sky-400">
                        <flux:icon name="academic-cap" class="size-4" />
                    </span>
                </div>
                <p class="mt-3 text-3xl font-semibold tracking-tight text-zinc-950 dark:text-white">
                    {{ $studentsCount }}</p>
                <p class="mt-1 text-xs text-sky-600 dark:text-sky-400">{{ __('Enrolled & assigned to teachers') }}</p>
            </a>

            <a href="{{ route('courses.index') }}" wire:navigate
                class="group relative overflow-hidden rounded-2xl border border-zinc-200/90 bg-white/95 p-5 shadow-sm transition duration-200 hover:-translate-y-0.5 hover:border-indigo-300 hover:shadow-lg dark:border-zinc-800 dark:bg-zinc-900/95 dark:hover:border-indigo-500/50">
                <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-indigo-500 to-sky-500"></div>
                <div class="flex items-center justify-between">
                    <p class="text-xs font-semibold tracking-wider text-zinc-500 uppercase dark:text-zinc-400">
                        {{ __('Courses') }}</p>
                    <span
                        class="flex size-8 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-400">
                        <flux:icon name="book-open" class="size-4" />
                    </span>
                </div>
                <p class="mt-3 text-3xl font-semibold tracking-tight text-zinc-950 dark:text-white">{{ $coursesCount }}
                </p>
                <p class="mt-1 text-xs text-indigo-600 dark:text-indigo-400">{{ __('Active curriculum catalog') }}</p>
            </a>
        </div>
        @endif

        @if ($isSuperAdmin)
            <div class="grid gap-6 lg:grid-cols-12">
                <div
                    class="overflow-hidden rounded-2xl border border-zinc-200/90 bg-white/95 shadow-lg shadow-zinc-900/5 lg:col-span-7 dark:border-zinc-800 dark:bg-zinc-900/95">
                    <div
                        class="flex flex-wrap items-center justify-between gap-3 border-b border-indigo-100 bg-indigo-50/70 px-6 py-4 dark:border-indigo-500/20 dark:bg-indigo-500/10">
                        <div>
                            <h2 class="text-base font-semibold text-zinc-950 dark:text-white">{{ __('Leads by date') }}
                            </h2>
                            <p class="text-xs text-zinc-500 dark:text-zinc-400">
                                {{ $chartMonth->format('F Y') }}
                                · {{ __(':count leads this month', ['count' => $leadsInChartMonth]) }}
                            </p>
                        </div>
                        <form method="GET" action="{{ route('dashboard') }}">
                            <input type="hidden" name="leads_chart_date" value="{{ $chartDay->toDateString() }}" />
                            <input type="month" name="leads_chart_month" value="{{ $chartMonth->format('Y-m') }}"
                                onchange="this.form.submit()" aria-label="{{ __('Select month and year') }}"
                                class="rounded-lg border border-zinc-200 bg-zinc-50 px-2.5 py-1.5 text-xs font-medium text-zinc-700 transition focus:border-indigo-500 focus:outline-hidden dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-200" />
                        </form>
                    </div>
                    <div class="px-4 py-4 sm:px-6" x-data="{ hovered: null }" x-on:mouseleave="hovered = null">
                        <div
                            class="mb-3 flex flex-wrap items-center gap-4 text-xs font-medium text-zinc-600 dark:text-zinc-300">
                            <span title="{{ __('Total Leads') }} ({{ $leadsInChartMonth }})"
                                class="group relative inline-flex cursor-default items-center gap-1.5 rounded-md px-1.5 py-0.5 transition hover:bg-zinc-100 dark:hover:bg-zinc-800">
                                <span class="size-2.5 rounded-full bg-indigo-500"></span>
                                {{ __('Total Leads') }} ({{ $leadsInChartMonth }})
                                <span
                                    class="pointer-events-none absolute bottom-full left-1/2 z-10 mb-1.5 hidden -translate-x-1/2 whitespace-nowrap rounded-md bg-zinc-900 px-2 py-1 text-[11px] font-medium text-white shadow-sm group-hover:block dark:bg-zinc-700">
                                    {{ __('Total Leads') }}: {{ $leadsInChartMonth }}
                                </span>
                            </span>
                            <span title="{{ __('Booked') }} ({{ $bookedInChartMonth }})"
                                class="group relative inline-flex cursor-default items-center gap-1.5 rounded-md px-1.5 py-0.5 transition hover:bg-zinc-100 dark:hover:bg-zinc-800">
                                <span class="size-2.5 rounded-full bg-emerald-500"></span>
                                {{ __('Booked') }} ({{ $bookedInChartMonth }})
                                <span
                                    class="pointer-events-none absolute bottom-full left-1/2 z-10 mb-1.5 hidden -translate-x-1/2 whitespace-nowrap rounded-md bg-zinc-900 px-2 py-1 text-[11px] font-medium text-white shadow-sm group-hover:block dark:bg-zinc-700">
                                    {{ __('Booked') }}: {{ $bookedInChartMonth }}
                                </span>
                            </span>
                        </div>
                        @php
                            $plot = [
                                'width' => 640,
                                'height' => 260,
                                'left' => 36,
                                'right' => 12,
                                'top' => 20,
                                'bottom' => 28,
                            ];
                            $plotWidth = $plot['width'] - $plot['left'] - $plot['right'];
                            $plotHeight = $plot['height'] - $plot['top'] - $plot['bottom'];
                            $pointCount = count($dailyLeadChart);
                            $linePoints = [];
                            foreach ($dailyLeadChart as $index => $day) {
                                $x =
                                    $plot['left'] +
                                    ($pointCount <= 1 ? $plotWidth / 2 : ($index / ($pointCount - 1)) * $plotWidth);
                                $y = $plot['top'] + $plotHeight - ($day['count'] / $chartMax) * $plotHeight;
                                $bookedY =
                                    $plot['top'] + $plotHeight - ($day['booked_count'] / $chartMax) * $plotHeight;
                                $linePoints[] = array_merge($day, [
                                    'x' => round($x, 1),
                                    'y' => round($y, 1),
                                    'booked_y' => round($bookedY, 1),
                                ]);
                            }
                            $linePath = collect($linePoints)
                                ->map(fn($point) => $point['x'] . ',' . $point['y'])
                                ->implode(' ');
                            $bookedLinePath = collect($linePoints)
                                ->map(fn($point) => $point['x'] . ',' . $point['booked_y'])
                                ->implode(' ');
                            $baseline = $plot['top'] + $plotHeight;
                            $yTicks = array_values(array_unique([0, (int) round($chartMax / 2), $chartMax]));
                            sort($yTicks);
                        @endphp
                        <div class="relative" style="position: relative;">
                            <svg viewBox="0 0 {{ $plot['width'] }} {{ $plot['height'] }}" class="h-72 w-full"
                                role="img" aria-label="{{ __('Leads by date') }}">
                                @foreach ($yTicks as $tick)
                                    @php
                                        $tickY = round(
                                            $plot['top'] + $plotHeight - ($tick / $chartMax) * $plotHeight,
                                            1,
                                        );
                                    @endphp
                                    <line x1="{{ $plot['left'] }}" y1="{{ $tickY }}"
                                        x2="{{ $plot['width'] - $plot['right'] }}" y2="{{ $tickY }}"
                                        stroke="#e4e4e7" class="stroke-zinc-200 dark:stroke-zinc-700" stroke-width="1"
                                        stroke-dasharray="{{ $tick > 0 ? '4 4' : '0' }}" />
                                    <text x="0" y="{{ $tickY + 3 }}" fill="#a1a1aa" class="fill-zinc-400"
                                        font-size="10">{{ $tick }}</text>
                                @endforeach

                                @if ($linePath !== '')
                                    <polyline points="{{ $linePath }}" fill="none" stroke="#6366f1"
                                        class="stroke-indigo-500" stroke-width="2.5" stroke-linejoin="round"
                                        stroke-linecap="round" />
                                    <polyline points="{{ $bookedLinePath }}" fill="none" stroke="#10b981"
                                        class="stroke-emerald-500" stroke-width="2.5" stroke-linejoin="round"
                                        stroke-linecap="round" />
                                @endif

                                @foreach ($linePoints as $point)
                                    @php
                                        $hoverPayload = [
                                            'xPercent' => round(($point['x'] / $plot['width']) * 100, 2),
                                            'date' => \Illuminate\Support\Carbon::parse($point['date'])->format(
                                                'd/m/Y',
                                            ),
                                            'items' => [
                                                [
                                                    'label' => __('Total Leads'),
                                                    'count' => $point['count'],
                                                    'hex' => '#6366f1',
                                                ],
                                                [
                                                    'label' => __('Booked'),
                                                    'count' => $point['booked_count'],
                                                    'hex' => '#10b981',
                                                ],
                                            ],
                                        ];
                                    @endphp
                                    <a href="{{ route('dashboard', ['leads_chart_month' => $chartMonth->format('Y-m'), 'leads_chart_date' => $point['date']]) }}"
                                        x-on:mouseenter='hovered = @json($hoverPayload)'>
                                        <title>
                                            {{ \Illuminate\Support\Carbon::parse($point['date'])->format('d/m/Y') }}:
                                            {{ $point['count'] }} {{ __('leads') }}, {{ $point['booked_count'] }}
                                            {{ __('booked') }}</title>
                                        @if ($point['selected'])
                                            <line x1="{{ $point['x'] }}" y1="{{ $plot['top'] }}"
                                                x2="{{ $point['x'] }}" y2="{{ $baseline }}"
                                                class="stroke-indigo-300 dark:stroke-indigo-500/50" stroke-width="1"
                                                stroke-dasharray="3 3" />
                                        @endif
                                        <rect x="{{ $point['x'] - 9 }}" y="{{ $plot['top'] }}" width="18"
                                            height="{{ $plotHeight }}" fill="transparent" />
                                        <circle cx="{{ $point['x'] }}" cy="{{ $point['y'] }}"
                                            r="{{ $point['selected'] ? 4.5 : 3 }}"
                                            fill="{{ $point['selected'] ? '#4f46e5' : ($point['count'] > 0 ? '#6366f1' : '#d4d4d8') }}"
                                            @class([
                                                'fill-indigo-600 stroke-white dark:stroke-zinc-900' => $point['selected'],
                                                'fill-indigo-500' => !$point['selected'] && $point['count'] > 0,
                                                'fill-zinc-300 dark:fill-zinc-600' =>
                                                    !$point['selected'] && $point['count'] === 0,
                                            ])
                                            stroke-width="{{ $point['selected'] ? 2 : 0 }}" />
                                        <circle cx="{{ $point['x'] }}" cy="{{ $point['booked_y'] }}"
                                            r="{{ $point['selected'] ? 4.5 : 3 }}"
                                            fill="{{ $point['selected'] ? '#059669' : ($point['booked_count'] > 0 ? '#10b981' : '#d4d4d8') }}"
                                            @class([
                                                'fill-emerald-600 stroke-white dark:stroke-zinc-900' => $point['selected'],
                                                'fill-emerald-500' => !$point['selected'] && $point['booked_count'] > 0,
                                                'fill-zinc-300 dark:fill-zinc-600' =>
                                                    !$point['selected'] && $point['booked_count'] === 0,
                                            ])
                                            stroke-width="{{ $point['selected'] ? 2 : 0 }}" />
                                        <text x="{{ $point['x'] }}" y="{{ $plot['height'] - 8 }}"
                                            text-anchor="middle" font-size="9"
                                            fill="{{ $point['selected'] ? '#4f46e5' : '#a1a1aa' }}"
                                            @class([
                                                'fill-indigo-600 font-semibold' => $point['selected'],
                                                'fill-zinc-400' => !$point['selected'],
                                            ])>{{ $point['day'] }}</text>
                                    </a>
                                @endforeach
                            </svg>

                            <div x-show="hovered" x-cloak
                                x-bind:style="hovered ?
                                    `position: absolute; top: 8px; left: ${Math.min(Math.max(hovered.xPercent, 18), 76)}%; transform: translateX(-50%); z-index: 30;` :
                                    ''"
                                class="pointer-events-none min-w-40 overflow-hidden rounded-lg bg-zinc-900/95 text-xs text-white shadow-xl ring-1 ring-white/10">
                                <div class="border-b border-white/10 bg-zinc-950 px-3 py-1.5 font-semibold"
                                    x-text="hovered?.date"></div>
                                <div class="space-y-1 px-3 py-2">
                                    <template x-for="item in (hovered?.items || [])" x-bind:key="item.label">
                                        <div class="flex items-center justify-between gap-4">
                                            <span class="inline-flex items-center gap-1.5 text-zinc-200">
                                                <span class="size-2 rounded-full"
                                                    x-bind:style="`background-color: ${item.hex}`"></span>
                                                <span x-text="item.label"></span>
                                            </span>
                                            <span class="font-semibold text-white" x-text="item.count"></span>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div
                    class="overflow-hidden rounded-2xl border border-zinc-200/90 bg-white/95 shadow-lg shadow-zinc-900/5 lg:col-span-5 dark:border-zinc-800 dark:bg-zinc-900/95">
                    <div
                        class="flex flex-wrap items-center justify-between gap-3 border-b border-sky-100 bg-sky-50/70 px-6 py-4 dark:border-sky-500/20 dark:bg-sky-500/10">
                        <div>
                            <h2 class="text-base font-semibold text-zinc-950 dark:text-white">
                                {{ __('Leads on :date', ['date' => $chartDay->format('d/m/Y')]) }}</h2>
                            <p class="text-xs text-zinc-500 dark:text-zinc-400">
                                {{ __('Split by status for the selected lead date') }}</p>
                        </div>
                        <div class="flex items-center gap-2.5">
                            <form method="GET" action="{{ route('dashboard') }}">
                                <input type="hidden" name="leads_chart_month"
                                    value="{{ $chartMonth->format('Y-m') }}" />
                                <input type="date" name="leads_chart_date"
                                    value="{{ $chartDay->toDateString() }}" onchange="this.form.submit()"
                                    aria-label="{{ __('Select lead date') }}"
                                    class="rounded-lg border border-zinc-200 bg-zinc-50 px-2.5 py-1.5 text-xs font-medium text-zinc-700 transition focus:border-indigo-500 focus:outline-hidden dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-200" />
                            </form>
                            <span
                                class="inline-flex min-w-10 items-center justify-center rounded-lg border border-indigo-200 bg-indigo-50 px-3 py-1 text-lg font-semibold text-indigo-700 dark:border-indigo-500/30 dark:bg-indigo-500/15 dark:text-indigo-300">
                                {{ $leadsOnChartDate }}
                            </span>
                        </div>
                    </div>
                    <div class="space-y-5 px-6 pt-7 pb-6">
                        @foreach ($leadStatusChart as $status)
                            <div>
                                <div class="flex items-center justify-between text-xs">
                                    <span
                                        class="inline-flex items-center gap-2 font-medium text-zinc-700 dark:text-zinc-200">
                                        <span class="size-2 rounded-full {{ $status['dot'] }}"></span>
                                        {{ __($status['label']) }}
                                    </span>
                                    <span class="font-semibold text-zinc-950 dark:text-white">
                                        {{ $status['count'] }}
                                        <span class="font-normal text-zinc-400">({{ $status['percent'] }}%)</span>
                                    </span>
                                </div>
                                <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-800">
                                    <div class="h-full rounded-full {{ $status['bar'] }}"
                                        style="width: {{ $status['percent'] }}%"></div>
                                </div>
                            </div>
                        @endforeach
                        @if ($leadsOnChartDate === 0)
                            <p class="text-center text-sm text-zinc-500 dark:text-zinc-400">
                                {{ __('No leads recorded on this date.') }}</p>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Second Row: Lead Source (Left, Month Filter) & Active Students (Right, Date Filter) -->
            <div class="grid gap-6 lg:grid-cols-12">
                <div
                    class="overflow-hidden rounded-2xl border border-zinc-200/90 bg-white/95 shadow-lg shadow-zinc-900/5 lg:col-span-7 dark:border-zinc-800 dark:bg-zinc-900/95">
                    <div
                        class="flex flex-wrap items-center justify-between gap-3 border-b border-emerald-100 bg-emerald-50/70 px-6 py-4 dark:border-emerald-500/20 dark:bg-emerald-500/10">
                        <div>
                            <h2 class="text-base font-semibold text-zinc-950 dark:text-white">{{ __('Lead Source') }}
                            </h2>
                            <p class="text-xs text-zinc-500 dark:text-zinc-400">
                                {{ $sourceMonth->format('F Y') }}
                                · {{ __(':count leads this month', ['count' => $leadsInSourceMonth]) }}
                            </p>
                        </div>
                        <form method="GET" action="{{ route('dashboard') }}">
                            <input type="hidden" name="leads_chart_month"
                                value="{{ $chartMonth->format('Y-m') }}" />
                            <input type="hidden" name="leads_chart_date"
                                value="{{ $chartDay->toDateString() }}" />
                            <input type="month" name="source_month" value="{{ $sourceMonth->format('Y-m') }}"
                                onchange="this.form.submit()" aria-label="{{ __('Select lead source month') }}"
                                class="rounded-lg border border-zinc-200 bg-zinc-50 px-2.5 py-1.5 text-xs font-medium text-zinc-700 transition focus:border-indigo-500 focus:outline-hidden dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-200" />
                        </form>
                    </div>
                    <div class="px-4 py-5 sm:px-6" x-data="{ hovered: null }" x-on:mouseleave="hovered = null">
                        <div
                            class="mb-4 flex flex-wrap items-center gap-3 text-xs font-medium text-zinc-600 dark:text-zinc-300">
                            @foreach ($leadSourceChart as $sourceItem)
                                <span title="{{ $sourceItem['label'] }} ({{ $sourceItem['count'] }})"
                                    class="group relative inline-flex cursor-default items-center gap-1.5 rounded-md px-1.5 py-0.5 transition hover:bg-zinc-100 dark:hover:bg-zinc-800">
                                    <span class="size-2.5 rounded-full {{ $sourceItem['dot'] }}"></span>
                                    {{ $sourceItem['label'] }} ({{ $sourceItem['count'] }})
                                    <span
                                        class="pointer-events-none absolute bottom-full left-1/2 z-10 mb-1.5 hidden -translate-x-1/2 whitespace-nowrap rounded-md bg-zinc-900 px-2 py-1 text-[11px] font-medium text-white shadow-sm group-hover:block dark:bg-zinc-700">
                                        {{ $sourceItem['label'] }}: {{ $sourceItem['count'] }}
                                        ({{ $sourceItem['percent'] }}%)
                                    </span>
                                </span>
                            @endforeach
                        </div>
                        @php
                            $srcPlot = [
                                'width' => 640,
                                'height' => 240,
                                'left' => 36,
                                'right' => 12,
                                'top' => 24,
                                'bottom' => 28,
                            ];
                            $srcWidth = $srcPlot['width'] - $srcPlot['left'] - $srcPlot['right'];
                            $srcHeight = $srcPlot['height'] - $srcPlot['top'] - $srcPlot['bottom'];
                            $srcMax = max(1, $sourceDailyMax ?? 1);
                            $srcTicks = array_values(array_unique([0, (int) round($srcMax / 2), $srcMax]));
                            sort($srcTicks);
                            $srcDaysCount = $sourceMonth->daysInMonth;
                            $srcBaseline = $srcPlot['top'] + $srcHeight;
                        @endphp
                        <div class="relative" style="position: relative;">
                            <svg viewBox="0 0 {{ $srcPlot['width'] }} {{ $srcPlot['height'] }}"
                                class="h-64 w-full" role="img" aria-label="{{ __('Lead Source') }}">
                                <defs>
                                    @foreach ($leadSourceChart as $gIdx => $sourceItem)
                                        <linearGradient id="leadSourceGrad-{{ $gIdx }}" x1="0"
                                            y1="0" x2="0" y2="1">
                                            <stop offset="0%" stop-color="{{ $sourceItem['hex'] }}"
                                                stop-opacity="0.22" />
                                            <stop offset="100%" stop-color="{{ $sourceItem['hex'] }}"
                                                stop-opacity="0.01" />
                                        </linearGradient>
                                    @endforeach
                                </defs>
                                @foreach ($srcTicks as $tick)
                                    @php
                                        $tickY = round(
                                            $srcPlot['top'] + $srcHeight - ($tick / $srcMax) * $srcHeight,
                                            1,
                                        );
                                    @endphp
                                    <line x1="{{ $srcPlot['left'] }}" y1="{{ $tickY }}"
                                        x2="{{ $srcPlot['width'] - $srcPlot['right'] }}" y2="{{ $tickY }}"
                                        stroke="#e4e4e7" class="stroke-zinc-200 dark:stroke-zinc-700"
                                        stroke-width="1" stroke-dasharray="{{ $tick > 0 ? '4 4' : '0' }}" />
                                    <text x="0" y="{{ $tickY + 3 }}" fill="#a1a1aa" class="fill-zinc-400"
                                        font-size="10">{{ $tick }}</text>
                                @endforeach

                                @for ($dayIdx = 0; $dayIdx < $srcDaysCount; $dayIdx++)
                                    @php
                                        $dayX = round(
                                            $srcPlot['left'] +
                                                ($srcDaysCount <= 1
                                                    ? $srcWidth / 2
                                                    : ($dayIdx / ($srcDaysCount - 1)) * $srcWidth),
                                            1,
                                        );
                                    @endphp
                                    <text x="{{ $dayX }}" y="{{ $srcPlot['height'] - 8 }}"
                                        text-anchor="middle" font-size="9"
                                        fill="#a1a1aa">{{ $dayIdx + 1 }}</text>
                                @endfor

                                @foreach ($leadSourceChart as $sIdx => $sourceItem)
                                    @php
                                        $pts = [];
                                        foreach ($sourceItem['daily'] as $idx => $dPoint) {
                                            $px = round(
                                                $srcPlot['left'] +
                                                    ($srcDaysCount <= 1
                                                        ? $srcWidth / 2
                                                        : ($idx / ($srcDaysCount - 1)) * $srcWidth),
                                                1,
                                            );
                                            $py = round(
                                                $srcPlot['top'] +
                                                    $srcHeight -
                                                    ($dPoint['count'] / $srcMax) * $srcHeight,
                                                1,
                                            );
                                            $pts[] = [
                                                'x' => $px,
                                                'y' => $py,
                                                'count' => $dPoint['count'],
                                                'date' => $dPoint['date'],
                                            ];
                                        }
                                        $smoothPath = '';
                                        $areaPath = '';
                                        foreach ($pts as $i => $pt) {
                                            if ($i === 0) {
                                                $smoothPath = 'M ' . $pt['x'] . ' ' . $pt['y'];
                                                $areaPath =
                                                    'M ' .
                                                    $pt['x'] .
                                                    ' ' .
                                                    $srcBaseline .
                                                    ' L ' .
                                                    $pt['x'] .
                                                    ' ' .
                                                    $pt['y'];
                                            } else {
                                                $prev = $pts[$i - 1];
                                                $cx = round(($prev['x'] + $pt['x']) / 2, 1);
                                                $seg =
                                                    ' C ' .
                                                    $cx .
                                                    ' ' .
                                                    $prev['y'] .
                                                    ', ' .
                                                    $cx .
                                                    ' ' .
                                                    $pt['y'] .
                                                    ', ' .
                                                    $pt['x'] .
                                                    ' ' .
                                                    $pt['y'];
                                                $smoothPath .= $seg;
                                                $areaPath .= $seg;
                                            }
                                        }
                                        if ($pts !== []) {
                                            $lastPt = $pts[array_key_last($pts)];
                                            $areaPath .= ' L ' . $lastPt['x'] . ' ' . $srcBaseline . ' Z';
                                        }
                                    @endphp
                                    @if ($smoothPath !== '')
                                        @if ($sourceItem['count'] > 0)
                                            <path d="{{ $areaPath }}"
                                                fill="url(#leadSourceGrad-{{ $sIdx }})" />
                                        @endif
                                        <path d="{{ $smoothPath }}" fill="none"
                                            stroke="{{ $sourceItem['hex'] }}" stroke-width="2.25"
                                            stroke-linecap="round"
                                            opacity="{{ $sourceItem['count'] > 0 ? '0.95' : '0.25' }}">
                                            <title>{{ $sourceItem['label'] }} ({{ $sourceItem['count'] }})</title>
                                        </path>
                                    @endif
                                    @foreach ($pts as $pt)
                                        @if ($pt['count'] > 0)
                                            <circle cx="{{ $pt['x'] }}" cy="{{ $pt['y'] }}" r="4.5"
                                                fill="{{ $sourceItem['hex'] }}" stroke="#ffffff"
                                                stroke-width="1.5" />
                                        @endif
                                    @endforeach
                                @endforeach

                                @for ($dayIdx = 0; $dayIdx < $srcDaysCount; $dayIdx++)
                                    @php
                                        $dayX = round(
                                            $srcPlot['left'] +
                                                ($srcDaysCount <= 1
                                                    ? $srcWidth / 2
                                                    : ($dayIdx / ($srcDaysCount - 1)) * $srcWidth),
                                            1,
                                        );
                                        $dDate = $sourceMonth->copy()->day($dayIdx + 1);
                                        $srcHoverPayload = [
                                            'xPercent' => round(($dayX / $srcPlot['width']) * 100, 2),
                                            'date' => $dDate->format('d/m/Y'),
                                            'items' => collect($leadSourceChart)
                                                ->map(
                                                    fn($s) => [
                                                        'label' => $s['label'],
                                                        'count' => (int) ($s['daily'][$dayIdx]['count'] ?? 0),
                                                        'hex' => $s['hex'],
                                                    ],
                                                )
                                                ->values()
                                                ->all(),
                                        ];
                                    @endphp
                                    <rect x="{{ $dayX - 9 }}" y="{{ $srcPlot['top'] }}" width="18"
                                        height="{{ $srcHeight }}" fill="transparent" class="cursor-pointer"
                                        x-on:mouseenter='hovered = @json($srcHoverPayload)' />
                                @endfor
                            </svg>

                            <div x-show="hovered" x-cloak
                                x-bind:style="hovered ?
                                    `position: absolute; top: 8px; left: ${Math.min(Math.max(hovered.xPercent, 20), 74)}%; transform: translateX(-50%); z-index: 30;` :
                                    ''"
                                class="pointer-events-none min-w-44 overflow-hidden rounded-lg bg-zinc-900/95 text-xs text-white shadow-xl ring-1 ring-white/10">
                                <div class="border-b border-white/10 bg-zinc-950 px-3 py-1.5 font-semibold"
                                    x-text="hovered?.date"></div>
                                <div class="space-y-1 px-3 py-2">
                                    <template x-for="item in (hovered?.items || [])" x-bind:key="item.label">
                                        <div class="flex items-center justify-between gap-4">
                                            <span class="inline-flex items-center gap-1.5 text-zinc-200">
                                                <span class="size-2 rounded-full"
                                                    x-bind:style="`background-color: ${item.hex}`"></span>
                                                <span x-text="item.label"></span>
                                            </span>
                                            <span class="font-semibold text-white" x-text="item.count"></span>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </div>
                        @if ($leadsInSourceMonth === 0)
                            <p class="pt-1 text-center text-xs text-zinc-500 dark:text-zinc-400">
                                {{ __('No leads recorded for this month.') }}
                            </p>
                        @endif
                    </div>
                </div>

                <div x-data="{ visible: 8, total: {{ $teacherOccupation->count() }} }"
                    class="overflow-hidden rounded-2xl border border-zinc-200/90 bg-white/95 shadow-lg shadow-zinc-900/5 lg:col-span-5 dark:border-zinc-800 dark:bg-zinc-900/95">
                    <div
                        class="flex flex-wrap items-center justify-between gap-3 border-b border-amber-100 bg-amber-50/70 px-6 py-4 dark:border-amber-500/20 dark:bg-amber-500/10">
                        <div>
                            <h2 class="text-base font-semibold text-zinc-950 dark:text-white">
                                {{ __('Teacher Occupancy') }}</h2>
                            <p class="text-xs text-zinc-500 dark:text-zinc-400">
                                {{ __('Active students with teacher') }}</p>
                        </div>
                        <a href="{{ route('students.index', ['status' => 'booked']) }}" wire:navigate
                            class="inline-flex min-w-10 items-center justify-center rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-1 text-lg font-semibold text-emerald-700 transition hover:bg-emerald-100 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300 dark:hover:bg-emerald-500/25">
                            {{ $totalActiveStudentsCount }}
                        </a>
                    </div>
                    <div class="divide-y divide-zinc-200/80 dark:divide-zinc-800">
                        @forelse ($teacherOccupation as $teacherRow)
                            <a href="{{ route('students.index', ['status' => 'booked', 'teacher' => $teacherRow['name']]) }}"
                                wire:navigate
                                x-show="{{ $loop->index }} < visible"
                                @if ($loop->index >= 8) x-cloak @endif
                                class="flex cursor-pointer items-center justify-between gap-3 px-6 py-3.5 text-sm transition hover:bg-zinc-50/70 dark:hover:bg-zinc-800/40">
                                <span class="truncate font-medium text-zinc-900 dark:text-white">
                                    {{ $teacherRow['name'] }}
                                </span>
                                <span
                                    class="inline-flex min-w-8 shrink-0 items-center justify-center rounded-full bg-zinc-100 px-2.5 py-0.5 text-xs font-semibold text-zinc-800 dark:bg-zinc-800 dark:text-zinc-200">
                                    {{ $teacherRow['count'] }}
                                </span>
                            </a>
                        @empty
                            <div class="px-6 py-10 text-center text-xs text-zinc-500 dark:text-zinc-400">
                                {{ __('No teachers found.') }}
                            </div>
                        @endforelse
                    </div>
                    @if ($teacherOccupation->count() > 8)
                        <div x-show="visible < total"
                            class="border-t border-zinc-200/80 px-6 py-3 text-center dark:border-zinc-800">
                            <button type="button" @click="visible += 8"
                                class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-zinc-200 bg-white px-3.5 py-1.5 text-xs font-medium text-zinc-700 transition hover:bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-200 dark:hover:bg-zinc-700">
                                {{ __('View more') }}
                            </button>
                        </div>
                    @endif
                </div>
            </div>
        @endif

        <!-- Two-Column Insights (hidden for Super Admin) -->
        @unless ($isSuperAdmin)
            <div class="grid gap-6 lg:grid-cols-12">
                <!-- Left Panel: Recent Leads (Open/Block/Demo for Sales/Admin, Block/Demo for Teacher) -->
                <div
                    class="overflow-hidden rounded-2xl border border-zinc-200/90 bg-white/95 shadow-lg shadow-zinc-900/5 lg:col-span-7 dark:border-zinc-800 dark:bg-zinc-900/95">
                    <div
                        class="flex items-center justify-between border-b border-zinc-200/80 px-6 py-4 dark:border-zinc-800">
                        <div>
                            <h2 class="text-base font-semibold text-zinc-950 dark:text-white">
                                {{ $isTeacher ? __('Blocked & Demo Leads') : __('Recent Leads') }}
                            </h2>
                            <p class="text-xs text-zinc-500 dark:text-zinc-400">
                                {{ $isTeacher ? __('Scheduled demo and blocked sessions') : __('Latest admissions inquiries across courses') }}
                            </p>
                        </div>
                        @if (auth()->user()?->canManageLeads())
                            <a href="{{ route('leads.index') }}" wire:navigate
                                class="rounded-lg border border-zinc-200 bg-zinc-50 px-3 py-1.5 text-xs font-medium text-zinc-700 transition hover:bg-zinc-100 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-200 dark:hover:bg-zinc-700">
                                {{ __('View all') }} &rarr;
                            </a>
                        @endif
                    </div>
                    <div class="divide-y divide-zinc-200/80 dark:divide-zinc-800">
                        @forelse ($recentLeads as $lead)
                            <div @class([
                                'flex gap-3 px-6 py-3.5 text-sm transition hover:bg-zinc-50/70 dark:hover:bg-zinc-800/40',
                                'flex-col sm:flex-row sm:items-center' => $isSalesDashboard,
                                'items-center justify-between' => ! $isSalesDashboard,
                            ])>
                                <div @class(['min-w-0', 'sm:flex-1' => $isSalesDashboard])>
                                    <p class="font-medium text-zinc-900 dark:text-white">
                                        {{ $lead->student_name ?: $lead->student_phone_no }}
                                        <span
                                            class="ml-1 font-mono text-xs text-zinc-400">{{ $lead->lead_number }}</span>
                                    </p>
                                    <p class="text-xs text-zinc-500 dark:text-zinc-400">
                                        {{ $lead->course_interested ?: __('No course selected') }}
                                        @unless ($isSalesDashboard)
                                            &bull; {{ $lead->student_phone_no }}
                                        @endunless
                                        {{ $lead->student_class ? '• ' . $lead->student_class : '' }}
                                        {{ $lead->student_school ? '• ' . $lead->student_school : '' }}
                                        @if ($isSalesAdmin)
                                            @if ($lead->sales_person_name)
                                                <br><span
                                                    class="font-medium text-emerald-600 dark:text-emerald-400">{{ $lead->sales_person_name }}</span>
                                            @endif
                                        @else
                                            @if ($lead->status === 'block' && $lead->demo_datetime)
                                                &bull; {{ __('Demo:') }} {{ $lead->demo_datetime->format('d/m/Y h:i A') }}
                                            @endif
                                            @if ($lead->demo_teacher_name)
                                                &bull; <span
                                                    class="font-medium text-emerald-600 dark:text-emerald-400">{{ __('Demo by:') }}
                                                    {{ $lead->demo_teacher_name }}</span>
                                            @endif
                                        @endif
                                    </p>
                                </div>
                                @if ($isSalesDashboard)
                                    <div class="flex justify-start sm:flex-1">
                                        <x-phone-actions :number="$lead->student_phone_no" />
                                    </div>
                                @endif
                                @if ($isSalesAdmin)
                                    <div class="flex flex-col justify-start text-xs sm:flex-1">
                                        @if ($lead->status === 'block' && ($lead->demo_teacher_name || $lead->demo_datetime))
                                            @if ($lead->demo_teacher_name)
                                                <span class="font-bold text-emerald-600 dark:text-emerald-400">
                                                    {{ \Illuminate\Support\Str::title($lead->demo_teacher_name) }}
                                                </span>
                                            @endif
                                            @if ($lead->demo_datetime)
                                                <span class="text-[11px] text-zinc-500 dark:text-zinc-400">
                                                    {{ __('Demo:') }} {{ $lead->demo_datetime->format('d/m/Y h:i A') }}
                                                </span>
                                            @endif
                                        @else
                                            <span class="text-zinc-400">—</span>
                                        @endif
                                    </div>
                                @endif
                                <div @class([
                                    'flex items-center gap-2.5',
                                    'justify-end sm:flex-1' => $isSalesDashboard,
                                ])>
                                    <span @class([
                                        'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold',
                                        'bg-sky-500 text-white shadow-xs' => $lead->status === 'open',
                                        'bg-amber-50 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300' =>
                                            $lead->status === 'call_later',
                                        'bg-cyan-50 text-cyan-700 dark:bg-cyan-500/15 dark:text-cyan-300' =>
                                            $lead->status === 'details_shared',
                                        'bg-zinc-100 text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300' =>
                                            $lead->status === 'not_interested',
                                        'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300' =>
                                            $lead->status === 'no_response',
                                        'bg-rose-50 text-rose-700 dark:bg-rose-500/15 dark:text-rose-300' =>
                                            $lead->status === 'block',
                                        'bg-purple-600 text-white shadow-xs' => $lead->status === 'demo',
                                        'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300' =>
                                            $lead->status === 'booked',
                                    ])>
                                        @if ($lead->status === 'demo' && $lead->demo_completed_at)
                                            {{ __('Demo Completed') }}
                                        @else
                                            {{ \App\Models\Lead::STATUSES[$lead->status] ?? str($lead->status)->replace('_', ' ')->title() }}
                                        @endif
                                    </span>
                                    @if (auth()->user()?->canManageLeads())
                                        @if ($lead->demo_completed_at)
                                            <a href="{{ route('leads.show', ['lead' => $lead->lead_id, 'status' => 'booked']) }}"
                                                wire:navigate
                                                class="rounded-lg bg-zinc-900 px-2.5 py-1 text-xs font-medium text-white transition hover:bg-zinc-800 dark:bg-white dark:text-zinc-950 dark:hover:bg-zinc-200">
                                                {{ __('Booked') }}
                                            </a>
                                        @else
                                            <a href="{{ route('leads.index', ['edit' => $lead->lead_id]) }}"
                                                wire:navigate
                                                class="rounded-lg border border-zinc-200 bg-white px-2.5 py-1 text-xs font-medium text-zinc-700 transition hover:bg-zinc-100 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-200 dark:hover:bg-zinc-700">
                                                {{ __('Update') }}
                                            </a>
                                        @endif
                                    @elseif ($isTeacher)
                                        <button type="button"
                                            onclick="Livewire.dispatch('open-teacher-lead-modal', { leadId: {{ $lead->lead_id }} })"
                                            class="cursor-pointer rounded-lg border border-zinc-200 bg-white px-2.5 py-1 text-xs font-medium text-zinc-700 transition hover:bg-zinc-100 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-200 dark:hover:bg-zinc-700">
                                            {{ __('Update') }}
                                        </button>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <div class="px-6 py-10 text-center text-sm text-zinc-500 dark:text-zinc-400">
                                {{ $isTeacher ? __('No blocked or demo leads yet.') : __('No leads yet. Create your first lead from the Leads section in the left sidebar.') }}
                            </div>
                        @endforelse
                    </div>
                </div>

                <!-- Right Panel: Booked (for Teacher) or Today's Reminders (for Sales/Admin) -->
                @if ($isTeacher)
                    <div
                        class="overflow-hidden rounded-2xl border border-zinc-200/90 bg-white/95 shadow-lg shadow-zinc-900/5 lg:col-span-5 dark:border-zinc-800 dark:bg-zinc-900/95">
                        <div
                            class="flex items-center justify-between border-b border-zinc-200/80 px-6 py-4 dark:border-zinc-800">
                            <div>
                                <h2 class="text-base font-semibold text-zinc-950 dark:text-white">
                                    {{ __('Active Students') }}
                                </h2>
                                <p class="text-xs text-zinc-500 dark:text-zinc-400">
                                    {{ __('Currently studying students') }}
                                </p>
                            </div>
                            <a href="{{ route('students.index', ['status' => 'booked']) }}" wire:navigate
                                class="inline-flex items-center rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-1 text-[20px] leading-none font-bold text-emerald-700 transition hover:bg-emerald-100 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300 dark:hover:bg-emerald-500/25">
                                {{ $activeStudentsCount }}
                            </a>
                        </div>
                        <div class="divide-y divide-zinc-200/80 dark:divide-zinc-800">
                            @forelse ($bookedLeads as $booked)
                                <div
                                    class="flex items-center justify-between gap-3 px-6 py-3.5 text-sm transition hover:bg-zinc-50/70 dark:hover:bg-zinc-800/40">
                                    <div class="min-w-0">
                                        <p class="truncate font-medium text-zinc-900 dark:text-white">
                                            {{ $booked->student_name ?: $booked->student_phone_no }}
                                            <span
                                                class="ml-1 font-mono text-xs text-zinc-400">{{ $booked->lead_number }}</span>
                                        </p>
                                        <p class="truncate text-xs text-zinc-500 dark:text-zinc-400">
                                            {{ $booked->course_interested ?: __('No course selected') }}
                                            &bull; {{ $booked->student_phone_no }}
                                        </p>
                                    </div>
                                    <div class="flex shrink-0 items-center gap-2">
                                        <button type="button"
                                            onclick="Livewire.dispatch('open-teacher-activity-history-modal', { leadId: {{ $booked->lead_id }} })"
                                            title="{{ __('Recent Activities') }}"
                                            aria-label="{{ __('Recent Activities') }}"
                                            class="cursor-pointer inline-flex items-center justify-center rounded-lg border border-zinc-200 bg-white p-1.5 text-zinc-600 transition hover:bg-zinc-100 hover:text-zinc-900 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-300 dark:hover:bg-zinc-700">
                                            <flux:icon name="clock" class="size-4" />
                                        </button>
                                        <button type="button"
                                            onclick="Livewire.dispatch('open-teacher-activity-modal', { leadId: {{ $booked->lead_id }} })"
                                            class="cursor-pointer inline-flex items-center rounded-full bg-orange-100 px-2.5 py-0.5 text-xs font-semibold text-orange-700 transition hover:bg-orange-200 dark:bg-orange-500/15 dark:text-orange-300">
                                            {{ __('Update Activity') }}
                                        </button>
                                        <button type="button"
                                            onclick="Livewire.dispatch('open-teacher-lead-modal', { leadId: {{ $booked->lead_id }} })"
                                            class="cursor-pointer rounded-lg bg-emerald-600 px-2.5 py-1 text-xs font-medium text-white shadow-xs transition hover:bg-emerald-700">
                                            {{ __('Booking details') }}
                                        </button>
                                    </div>
                                </div>
                            @empty
                                <div class="px-6 py-10 text-center text-sm text-zinc-500 dark:text-zinc-400">
                                    {{ __('No booked leads yet.') }}
                                </div>
                            @endforelse
                        </div>
                    </div>
                @else
                    <!-- Today's Reminders (Call Later) -->
                    <div
                        class="overflow-hidden rounded-2xl border border-zinc-200/90 bg-white/95 shadow-lg shadow-zinc-900/5 lg:col-span-5 dark:border-zinc-800 dark:bg-zinc-900/95">
                        <div
                            class="flex flex-wrap items-center justify-between gap-3 border-b border-zinc-200/80 px-6 py-4 dark:border-zinc-800">
                            <div>
                                <h2 class="text-base font-semibold text-zinc-950 dark:text-white">
                                    {{ __("Today's Reminders") }}
                                    <span
                                        class="text-sm font-normal text-zinc-500 dark:text-zinc-400">({{ \Illuminate\Support\Carbon::parse($reminderDate)->format('d/m/Y') }})</span>
                                </h2>
                                <p class="text-xs text-zinc-500 dark:text-zinc-400">
                                    {{ __('Scheduled Call Later follow-ups') }}</p>
                            </div>
                            <form method="GET" action="{{ route('dashboard') }}">
                                <input type="date" name="reminder_date" value="{{ $reminderDate }}"
                                    onchange="this.form.submit()" aria-label="{{ __('Select reminder date') }}"
                                    class="rounded-lg border border-zinc-200 bg-zinc-50 px-2.5 py-1.5 text-xs font-medium text-zinc-700 transition focus:border-indigo-500 focus:outline-hidden dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-200" />
                            </form>
                        </div>
                        <div class="divide-y divide-zinc-200/80 dark:divide-zinc-800">
                            @forelse ($callLaterReminders as $reminder)
                                <div @class([
                                    'flex gap-3 px-6 py-3.5 text-sm transition hover:bg-zinc-50/70 dark:hover:bg-zinc-800/40',
                                    'flex-col sm:flex-row sm:items-center' => $isSalesDashboard,
                                    'items-center justify-between' => ! $isSalesDashboard,
                                ])>
                                    <div @class(['min-w-0', 'sm:flex-1' => $isSalesDashboard])>
                                        <p class="truncate font-medium text-zinc-900 dark:text-white">
                                            {{ $reminder->student_name ?: $reminder->student_phone_no }}
                                            <span
                                                class="ml-1 font-mono text-xs text-zinc-400">{{ $reminder->lead_number }}</span>
                                            @if ($reminder->call_later_date && $reminder->call_later_date->toDateString() < $reminderDate)
                                                <span
                                                    class="ml-1.5 rounded-full bg-amber-50 px-2 py-0.5 text-[10px] font-semibold text-amber-700 dark:bg-amber-500/15 dark:text-amber-300">
                                                    {{ $reminder->call_later_date->format('d/m/Y') }}
                                                </span>
                                            @endif
                                        </p>
                                        @if ($isSalesDashboard)
                                            @if ($reminder->call_later_comment)
                                                <p class="truncate text-xs text-zinc-500 dark:text-zinc-400">
                                                    {{ $reminder->call_later_comment }}
                                                </p>
                                            @endif
                                        @else
                                            <p class="truncate text-xs text-zinc-500 dark:text-zinc-400">
                                                {{ $reminder->student_phone_no }}
                                                {{ $reminder->call_later_comment ? '• ' . $reminder->call_later_comment : '' }}
                                            </p>
                                        @endif
                                    </div>
                                    @if ($isSalesDashboard)
                                        <div class="flex justify-start sm:flex-1">
                                            <x-phone-actions :number="$reminder->student_phone_no" />
                                        </div>
                                    @endif
                                    <div @class(['flex', 'justify-end sm:flex-1' => $isSalesDashboard])>
                                    <a href="{{ route('leads.index', ['edit' => $reminder->lead_id]) }}" wire:navigate
                                        class="shrink-0 rounded-lg border border-zinc-200 bg-white px-2.5 py-1 text-xs font-medium text-zinc-700 transition hover:bg-zinc-100 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-200 dark:hover:bg-zinc-700">
                                        {{ __('Update') }}
                                    </a>
                                    </div>
                                </div>
                            @empty
                                <div class="px-6 py-10 text-center text-sm text-zinc-500 dark:text-zinc-400">
                                    {{ __('No Call Later reminders for :date.', ['date' => \Illuminate\Support\Carbon::parse($reminderDate)->format('d/m/Y')]) }}
                                </div>
                            @endforelse
                        </div>
                    </div>
                @endif
            </div>
        @endunless

        @if ($isTeacher)
            <livewire:teacher-lead-updater />
            <livewire:teacher-activity-updater />
        @endif
    </div>
</x-layouts::app>
