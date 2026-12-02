<x-layouts::app :title="__('Dashboard')">
    @php
        $adminUsersCount = \App\Models\AdminUser::count();
        $coursesCount = \App\Models\Course::count();
        $leadsCount = \App\Models\Lead::count();
        $studentsCount = \App\Models\Student::count();
        $recentLeads = \App\Models\Lead::query()->orderByDesc('lead_id')->limit(5)->get();
        $activeCourses = \App\Models\Course::query()->where('active_status', true)->orderByDesc('course_id')->limit(5)->get();
    @endphp

    <div class="space-y-6">
        <!-- Hero Command Banner -->
        <div class="relative overflow-hidden rounded-2xl bg-zinc-950 p-6 text-white shadow-xl sm:p-8">
            <div class="pointer-events-none absolute inset-0" aria-hidden="true">
                <div class="absolute -top-20 -right-12 size-64 rounded-full bg-indigo-500/25 blur-3xl"></div>
                <div class="absolute -bottom-24 left-1/3 size-64 rounded-full bg-emerald-500/20 blur-3xl"></div>
                <div class="absolute inset-0 bg-[radial-gradient(#ffffff12_1px,transparent_1px)] [background-size:22px_22px]"></div>
            </div>

            <div class="relative z-10 flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <div class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/5 px-3 py-1 text-xs font-medium text-indigo-300">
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
                    <a href="{{ route('courses.index') }}" wire:navigate class="rounded-xl border border-white/15 bg-white/10 px-4 py-2.5 text-xs font-medium text-white backdrop-blur-xs transition hover:bg-white/20">
                        {{ __('+ Manage Courses') }}
                    </a>
                    <a href="{{ route('leads.index', ['create' => 1]) }}" wire:navigate class="rounded-xl bg-white px-4 py-2.5 text-xs font-medium text-zinc-950 shadow-sm transition hover:bg-zinc-200">
                        {{ __('+ Add Leads') }}
                    </a>
                </div>
            </div>
        </div>

        <!-- Summary KPI Cards -->
        <div @class([
            'grid gap-4 sm:grid-cols-2',
            'xl:grid-cols-4' => auth()->user()?->isSuperAdmin(),
            'xl:grid-cols-3' => ! auth()->user()?->isSuperAdmin(),
        ])>
            @if (auth()->user()?->isSuperAdmin())
                <a href="{{ route('admin-users.index') }}" wire:navigate class="group relative overflow-hidden rounded-2xl border border-zinc-200/90 bg-white/95 p-5 shadow-sm transition duration-200 hover:-translate-y-0.5 hover:border-amber-300 hover:shadow-lg dark:border-zinc-800 dark:bg-zinc-900/95 dark:hover:border-amber-500/50">
                    <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-amber-500 to-orange-500"></div>
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-semibold tracking-wider text-zinc-500 uppercase dark:text-zinc-400">{{ __('Admin Users') }}</p>
                        <span class="flex size-8 items-center justify-center rounded-lg bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-400">
                            <flux:icon name="users" class="size-4" />
                        </span>
                    </div>
                    <p class="mt-3 text-3xl font-semibold tracking-tight text-zinc-950 dark:text-white">{{ $adminUsersCount }}</p>
                    <p class="mt-1 text-xs text-amber-600 dark:text-amber-400">{{ __('Super Admins, Teachers & Sales') }}</p>
                </a>
            @endif

            <a href="{{ route('courses.index') }}" wire:navigate class="group relative overflow-hidden rounded-2xl border border-zinc-200/90 bg-white/95 p-5 shadow-sm transition duration-200 hover:-translate-y-0.5 hover:border-indigo-300 hover:shadow-lg dark:border-zinc-800 dark:bg-zinc-900/95 dark:hover:border-indigo-500/50">
                <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-indigo-500 to-sky-500"></div>
                <div class="flex items-center justify-between">
                    <p class="text-xs font-semibold tracking-wider text-zinc-500 uppercase dark:text-zinc-400">{{ __('Courses') }}</p>
                    <span class="flex size-8 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-400">
                        <flux:icon name="book-open" class="size-4" />
                    </span>
                </div>
                <p class="mt-3 text-3xl font-semibold tracking-tight text-zinc-950 dark:text-white">{{ $coursesCount }}</p>
                <p class="mt-1 text-xs text-indigo-600 dark:text-indigo-400">{{ __('Active curriculum catalog') }}</p>
            </a>

            <a href="{{ route('leads.index') }}" wire:navigate class="group relative overflow-hidden rounded-2xl border border-zinc-200/90 bg-white/95 p-5 shadow-sm transition duration-200 hover:-translate-y-0.5 hover:border-emerald-300 hover:shadow-lg dark:border-zinc-800 dark:bg-zinc-900/95 dark:hover:border-emerald-500/50">
                <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-emerald-500 to-teal-500"></div>
                <div class="flex items-center justify-between">
                    <p class="text-xs font-semibold tracking-wider text-zinc-500 uppercase dark:text-zinc-400">{{ __('Leads') }}</p>
                    <span class="flex size-8 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400">
                        <flux:icon name="funnel" class="size-4" />
                    </span>
                </div>
                <p class="mt-3 text-3xl font-semibold tracking-tight text-zinc-950 dark:text-white">{{ $leadsCount }}</p>
                <p class="mt-1 text-xs text-emerald-600 dark:text-emerald-400">{{ __('Open, Demo & Moved pipeline') }}</p>
            </a>

            <a href="{{ route('students.index') }}" wire:navigate class="group relative overflow-hidden rounded-2xl border border-zinc-200/90 bg-white/95 p-5 shadow-sm transition duration-200 hover:-translate-y-0.5 hover:border-sky-300 hover:shadow-lg dark:border-zinc-800 dark:bg-zinc-900/95 dark:hover:border-sky-500/50">
                <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-sky-500 to-cyan-500"></div>
                <div class="flex items-center justify-between">
                    <p class="text-xs font-semibold tracking-wider text-zinc-500 uppercase dark:text-zinc-400">{{ __('Students') }}</p>
                    <span class="flex size-8 items-center justify-center rounded-lg bg-sky-50 text-sky-600 dark:bg-sky-500/15 dark:text-sky-400">
                        <flux:icon name="academic-cap" class="size-4" />
                    </span>
                </div>
                <p class="mt-3 text-3xl font-semibold tracking-tight text-zinc-950 dark:text-white">{{ $studentsCount }}</p>
                <p class="mt-1 text-xs text-sky-600 dark:text-sky-400">{{ __('Enrolled & assigned to teachers') }}</p>
            </a>
        </div>

        <!-- Two-Column Insights -->
        <div class="grid gap-6 lg:grid-cols-12">
            <!-- Recent Leads -->
            <div class="overflow-hidden rounded-2xl border border-zinc-200/90 bg-white/95 shadow-lg shadow-zinc-900/5 lg:col-span-7 dark:border-zinc-800 dark:bg-zinc-900/95">
                <div class="flex items-center justify-between border-b border-zinc-200/80 px-6 py-4 dark:border-zinc-800">
                    <div>
                        <h2 class="text-base font-semibold text-zinc-950 dark:text-white">{{ __('Recent Leads') }}</h2>
                        <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('Latest admissions inquiries across courses') }}</p>
                    </div>
                    <a href="{{ route('leads.index') }}" wire:navigate class="rounded-lg border border-zinc-200 bg-zinc-50 px-3 py-1.5 text-xs font-medium text-zinc-700 transition hover:bg-zinc-100 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-200 dark:hover:bg-zinc-700">
                        {{ __('View all') }} &rarr;
                    </a>
                </div>
                <div class="divide-y divide-zinc-200/80 dark:divide-zinc-800">
                    @forelse ($recentLeads as $lead)
                        <div class="flex items-center justify-between px-6 py-3.5 text-sm transition hover:bg-zinc-50/70 dark:hover:bg-zinc-800/40">
                            <div>
                                <p class="font-medium text-zinc-900 dark:text-white">
                                    {{ $lead->student_name }}
                                    <span class="ml-1 font-mono text-xs text-zinc-400">{{ $lead->lead_number }}</span>
                                </p>
                                <p class="text-xs text-zinc-500 dark:text-zinc-400">
                                {{ $lead->course_interested ?: __('No course selected') }}
                                &bull; {{ $lead->student_phone_no }}
                                {{ $lead->student_class ? '• '.$lead->student_class : '' }}
                                {{ $lead->student_school ? '• '.$lead->student_school : '' }}
                            </p>
                            </div>
                            <div class="flex items-center gap-2.5">
                                <span @class([
                                    'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold',
                                    'bg-sky-500 text-white shadow-xs' => $lead->status === 'open',
                                    'bg-amber-50 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300' => $lead->status === 'call_later',
                                    'bg-zinc-100 text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300' => $lead->status === 'not_interested',
                                    'bg-rose-50 text-rose-700 dark:bg-rose-500/15 dark:text-rose-300' => $lead->status === 'block',
                                    'bg-indigo-50 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300' => $lead->status === 'demo',
                                    'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300' => $lead->status === 'booked',
                                ])>
                                    {{ \App\Models\Lead::STATUSES[$lead->status] ?? str($lead->status)->replace('_', ' ')->title() }}
                                </span>
                                <a href="{{ route('leads.index', ['edit' => $lead->lead_id]) }}" wire:navigate class="rounded-lg border border-zinc-200 bg-white px-2.5 py-1 text-xs font-medium text-zinc-700 transition hover:bg-zinc-100 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-200 dark:hover:bg-zinc-700">
                                    {{ __('Update') }}
                                </a>
                            </div>
                        </div>
                    @empty
                        <div class="px-6 py-10 text-center text-sm text-zinc-500 dark:text-zinc-400">
                            {{ __('No leads yet. Create your first lead from the Leads section in the left sidebar.') }}
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- Active Courses & Quick Links -->
            <div class="overflow-hidden rounded-2xl border border-zinc-200/90 bg-white/95 shadow-lg shadow-zinc-900/5 lg:col-span-5 dark:border-zinc-800 dark:bg-zinc-900/95">
                <div class="flex items-center justify-between border-b border-zinc-200/80 px-6 py-4 dark:border-zinc-800">
                    <div>
                        <h2 class="text-base font-semibold text-zinc-950 dark:text-white">{{ __('Active Courses') }}</h2>
                        <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('Live curriculum available for enrollment') }}</p>
                    </div>
                    <a href="{{ route('courses.index') }}" wire:navigate class="rounded-lg border border-zinc-200 bg-zinc-50 px-3 py-1.5 text-xs font-medium text-zinc-700 transition hover:bg-zinc-100 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-200 dark:hover:bg-zinc-700">
                        {{ __('Manage') }} &rarr;
                    </a>
                </div>
                <div class="divide-y divide-zinc-200/80 dark:divide-zinc-800">
                    @forelse ($activeCourses as $course)
                        <div class="flex items-center justify-between px-6 py-3.5 text-sm">
                            <div>
                                <p class="font-medium text-zinc-900 dark:text-white">{{ $course->course_name }}</p>
                                <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ $course->course_language }} &bull; {{ $course->time_period }}</p>
                            </div>
                            <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300">{{ __('Active') }}</span>
                        </div>
                    @empty
                        <div class="px-6 py-10 text-center text-sm text-zinc-500 dark:text-zinc-400">
                            {{ __('No active courses yet. Add your first course to assign teachers and enroll students.') }}
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</x-layouts::app>
