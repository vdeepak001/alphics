<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Alphics — Online Teaching, Sales &amp; Super Admin Platform</title>
        <meta name="description" content="Unify your online teachers, admissions sales team, and super admin operations in one real-time EdTech workspace.">

        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">

        @fonts
        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @else
            <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
        @endif
    </head>
    <body class="bg-zinc-50 text-zinc-900 antialiased selection:bg-indigo-600 selection:text-white dark:bg-zinc-950 dark:text-zinc-100">
        <!-- Ambient background glow + subtle dot grid -->
        <div class="pointer-events-none fixed inset-0 -z-10 overflow-hidden" aria-hidden="true">
            <div class="absolute inset-0 bg-[radial-gradient(#e4e4e7_1px,transparent_1px)] [background-size:28px_28px] opacity-60 dark:bg-[radial-gradient(#27272a_1px,transparent_1px)] dark:opacity-40"></div>
            <div class="absolute -top-44 left-1/2 h-[36rem] w-[64rem] -translate-x-1/2 rounded-full bg-gradient-to-tr from-indigo-500/15 via-sky-400/10 to-emerald-400/15 blur-3xl dark:from-indigo-500/20 dark:via-sky-500/10 dark:to-emerald-500/15"></div>
        </div>

        <!-- Sticky Navigation -->
        <header class="sticky top-0 z-40 border-b border-zinc-200/80 bg-white/80 backdrop-blur-md dark:border-zinc-800/80 dark:bg-zinc-950/80">
            <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-3.5 sm:px-6 lg:px-8">
                <a href="{{ route('home') }}" class="flex items-center gap-2.5">
                    <span class="flex size-9 items-center justify-center rounded-xl bg-zinc-900 text-white shadow-sm dark:bg-white dark:text-zinc-950">
                        <x-app-logo-icon class="size-5" />
                    </span>
                    <span class="text-lg font-semibold tracking-tight text-zinc-900 dark:text-white">{{ config('app.name', 'Alphics') }}</span>
                </a>

                <nav class="hidden items-center gap-8 text-sm font-medium text-zinc-600 md:flex dark:text-zinc-300" aria-label="Primary">
                    <a href="#platform" class="transition hover:text-zinc-950 dark:hover:text-white">Platform</a>
                    <a href="#roles" class="transition hover:text-zinc-950 dark:hover:text-white">Roles</a>
                    <a href="#workflow" class="transition hover:text-zinc-950 dark:hover:text-white">Workflow</a>
                    <a href="#pricing" class="transition hover:text-zinc-950 dark:hover:text-white">Plans</a>
                </nav>

                @if (Route::has('login'))
                    <div class="flex items-center gap-2.5">
                        @auth
                            <a
                                href="{{ route('dashboard') }}"
                                class="inline-flex items-center gap-2 rounded-xl bg-zinc-900 px-4 py-2 text-sm font-medium text-white shadow-sm transition hover:bg-zinc-800 dark:bg-white dark:text-zinc-950 dark:hover:bg-zinc-200"
                            >
                                Dashboard
                                <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                    <path fill-rule="evenodd" d="M3 10a.75.75 0 01.75-.75h10.638L10.23 5.29a.75.75 0 111.04-1.08l5.5 5.25a.75.75 0 010 1.08l-5.5 5.25a.75.75 0 11-1.04-1.08l4.158-3.96H3.75A.75.75 0 013 10z" clip-rule="evenodd" />
                                </svg>
                            </a>
                        @else
                            <a
                                href="{{ route('login') }}"
                                class="inline-flex items-center rounded-xl bg-zinc-900 px-4 py-2 text-sm font-medium text-white shadow-sm transition hover:bg-zinc-800 dark:bg-white dark:text-zinc-950 dark:hover:bg-zinc-200"
                            >
                                Log in
                            </a>
                        @endauth
                    </div>
                @endif
            </div>
        </header>

        <main>
            <!-- Hero Section -->
            <section id="platform" class="mx-auto max-w-7xl px-4 pt-14 pb-20 sm:px-6 sm:pt-20 lg:px-8 lg:pb-24">
                <div class="mx-auto max-w-3xl text-center">
                    <div class="mb-6 inline-flex items-center gap-2 rounded-full border border-zinc-200/90 bg-white/90 px-3.5 py-1.5 text-xs font-medium text-zinc-700 shadow-2xs backdrop-blur-xs dark:border-zinc-800 dark:bg-zinc-900/90 dark:text-zinc-300">
                        <span class="relative flex size-2">
                            <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-75"></span>
                            <span class="relative inline-flex size-2 rounded-full bg-emerald-500"></span>
                        </span>
                        Built for Online Teachers, Sales Teams &amp; Super Admins
                    </div>

                    <h1 class="text-4xl font-semibold tracking-tight text-zinc-950 sm:text-5xl lg:text-6xl dark:text-white">
                        Teach online. Close enrollments.
                        <span class="bg-gradient-to-r from-indigo-600 via-sky-600 to-emerald-600 bg-clip-text text-transparent dark:from-indigo-400 dark:via-sky-400 dark:to-emerald-400">
                            Command the entire academy.
                        </span>
                    </h1>

                    <p class="mx-auto mt-6 max-w-2xl text-base leading-relaxed text-zinc-600 sm:text-lg dark:text-zinc-400">
                        Alphics replaces disconnected spreadsheets, CRM tools, and class links with one role-based operating system—connecting live instruction, admissions sales, and executive oversight in real time.
                    </p>

                    <div class="mt-8 flex flex-wrap items-center justify-center gap-3.5">
                        <a
                            href="{{ Route::has('login') ? route('login') : '#roles' }}"
                            class="inline-flex items-center gap-2 rounded-xl bg-zinc-900 px-6 py-3 text-sm font-medium text-white shadow-md shadow-zinc-900/10 transition hover:-translate-y-0.5 hover:bg-zinc-800 dark:bg-white dark:text-zinc-950 dark:shadow-none dark:hover:bg-zinc-200"
                        >
                            Sign In to Role Portal
                            <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M3 10a.75.75 0 01.75-.75h10.638L10.23 5.29a.75.75 0 111.04-1.08l5.5 5.25a.75.75 0 010 1.08l-5.5 5.25a.75.75 0 11-1.04-1.08l4.158-3.96H3.75A.75.75 0 013 10z" clip-rule="evenodd" />
                            </svg>
                        </a>
                        <a
                            href="#roles"
                            class="inline-flex items-center gap-2 rounded-xl border border-zinc-200 bg-white px-6 py-3 text-sm font-medium text-zinc-800 shadow-2xs transition hover:border-zinc-300 hover:bg-zinc-50 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-200 dark:hover:border-zinc-700 dark:hover:bg-zinc-800/80"
                        >
                            Explore Role Dashboards
                        </a>
                    </div>
                </div>

                <!-- Interactive Role Dashboard Preview -->
                <div class="mx-auto mt-14 max-w-5xl">
                    <div class="overflow-hidden rounded-2xl border border-zinc-200/90 bg-white/95 shadow-2xl shadow-zinc-900/10 backdrop-blur-sm dark:border-zinc-800 dark:bg-zinc-900/95 dark:shadow-black/50">
                        <!-- Window Chrome & Role Switcher -->
                        <div class="flex flex-col gap-3 border-b border-zinc-200 bg-zinc-50/90 px-4 py-3 sm:flex-row sm:items-center sm:justify-between sm:px-6 dark:border-zinc-800 dark:bg-zinc-950/70">
                            <div class="flex items-center gap-2">
                                <span class="size-2.5 rounded-full bg-rose-400/90"></span>
                                <span class="size-2.5 rounded-full bg-amber-400/90"></span>
                                <span class="size-2.5 rounded-full bg-emerald-400/90"></span>
                                <span class="ml-2 rounded-md bg-zinc-200/60 px-2 py-0.5 text-[11px] font-medium text-zinc-600 dark:bg-zinc-800 dark:text-zinc-400">alphics.app / workspace</span>
                            </div>

                            <div class="inline-flex rounded-xl border border-zinc-200 bg-white p-1 shadow-2xs dark:border-zinc-800 dark:bg-zinc-900" role="tablist" aria-label="Role Workspace Preview">
                                <button
                                    type="button"
                                    role="tab"
                                    aria-selected="true"
                                    data-role-tab="teacher"
                                    class="role-tab rounded-lg bg-zinc-900 px-3.5 py-1.5 text-xs font-medium text-white transition dark:bg-white dark:text-zinc-950"
                                >
                                    Online Teacher
                                </button>
                                <button
                                    type="button"
                                    role="tab"
                                    aria-selected="false"
                                    data-role-tab="sales"
                                    class="role-tab rounded-lg px-3.5 py-1.5 text-xs font-medium text-zinc-600 transition hover:text-zinc-950 dark:text-zinc-400 dark:hover:text-white"
                                >
                                    Sales Team
                                </button>
                                <button
                                    type="button"
                                    role="tab"
                                    aria-selected="false"
                                    data-role-tab="admin"
                                    class="role-tab rounded-lg px-3.5 py-1.5 text-xs font-medium text-zinc-600 transition hover:text-zinc-950 dark:text-zinc-400 dark:hover:text-white"
                                >
                                    Super Admin
                                </button>
                            </div>
                        </div>

                        <!-- Panel 1: Online Teacher -->
                        <div data-role-panel="teacher" class="role-panel p-5 sm:p-8">
                            <div class="flex flex-wrap items-center justify-between gap-4 border-b border-zinc-100 pb-5 dark:border-zinc-800">
                                <div class="flex items-center gap-3.5">
                                    <span class="flex size-10 items-center justify-center rounded-full bg-indigo-600 text-xs font-semibold text-white">SL</span>
                                    <div>
                                        <span class="inline-flex items-center rounded-md bg-indigo-50 px-2 py-0.5 text-[11px] font-medium text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300">Teacher Console</span>
                                        <h2 class="mt-1 text-lg font-semibold text-zinc-900 dark:text-white">Live Classes, Cohorts &amp; Grading</h2>
                                    </div>
                                </div>
                                <span class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2 text-xs font-medium text-white shadow-sm shadow-indigo-600/20">
                                    <span class="size-2 animate-pulse rounded-full bg-white"></span>
                                    Next Class in 14m: Physics Cohort B
                                </span>
                            </div>

                            <div class="mt-6 grid gap-4 sm:grid-cols-3">
                                <div class="rounded-xl border border-zinc-200/80 bg-zinc-50/70 p-4 dark:border-zinc-800 dark:bg-zinc-950/60">
                                    <p class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Weekly Attendance</p>
                                    <p class="mt-1.5 text-2xl font-semibold text-zinc-900 dark:text-white">96.4%</p>
                                    <div class="mt-2.5 h-1.5 w-full overflow-hidden rounded-full bg-zinc-200 dark:bg-zinc-800">
                                        <div class="h-full w-[96%] rounded-full bg-indigo-600 dark:bg-indigo-400"></div>
                                    </div>
                                </div>
                                <div class="rounded-xl border border-zinc-200/80 bg-zinc-50/70 p-4 dark:border-zinc-800 dark:bg-zinc-950/60">
                                    <p class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Assignments to Review</p>
                                    <p class="mt-1.5 text-2xl font-semibold text-zinc-900 dark:text-white">12</p>
                                    <p class="mt-2 text-xs text-zinc-500 dark:text-zinc-400">Auto-rubric enabled</p>
                                </div>
                                <div class="rounded-xl border border-zinc-200/80 bg-zinc-50/70 p-4 dark:border-zinc-800 dark:bg-zinc-950/60">
                                    <p class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Monthly Payout</p>
                                    <p class="mt-1.5 text-2xl font-semibold text-zinc-900 dark:text-white">$4,820</p>
                                    <p class="mt-2 text-xs text-emerald-600 dark:text-emerald-400">42 live hours verified</p>
                                </div>
                            </div>

                            <div class="mt-5 grid gap-3 sm:grid-cols-2">
                                <div class="flex items-center justify-between rounded-xl border border-zinc-200/70 bg-white px-4 py-3 dark:border-zinc-800 dark:bg-zinc-950/40">
                                    <div>
                                        <p class="text-sm font-medium text-zinc-900 dark:text-white">AP Calculus — Live Lab</p>
                                        <p class="text-xs text-zinc-500 dark:text-zinc-400">28 students enrolled &bull; Recording &amp; attendance synced</p>
                                    </div>
                                    <span class="rounded-md bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300">Ready</span>
                                </div>
                                <div class="flex items-center justify-between rounded-xl border border-zinc-200/70 bg-white px-4 py-3 dark:border-zinc-800 dark:bg-zinc-950/40">
                                    <div>
                                        <p class="text-sm font-medium text-zinc-900 dark:text-white">1-on-1 Trial Assessment</p>
                                        <p class="text-xs text-zinc-500 dark:text-zinc-400">Assigned by Sales &bull; Notes shared automatically</p>
                                    </div>
                                    <span class="rounded-md bg-sky-50 px-2.5 py-1 text-xs font-medium text-sky-700 dark:bg-sky-500/15 dark:text-sky-300">Today 4:30 PM</span>
                                </div>
                            </div>
                        </div>

                        <!-- Panel 2: Sales Team -->
                        <div data-role-panel="sales" class="role-panel hidden p-5 sm:p-8">
                            <div class="flex flex-wrap items-center justify-between gap-4 border-b border-zinc-100 pb-5 dark:border-zinc-800">
                                <div class="flex items-center gap-3.5">
                                    <span class="flex size-10 items-center justify-center rounded-full bg-emerald-600 text-xs font-semibold text-white">AR</span>
                                    <div>
                                        <span class="inline-flex items-center rounded-md bg-emerald-50 px-2 py-0.5 text-[11px] font-medium text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300">Admissions &amp; Sales</span>
                                        <h2 class="mt-1 text-lg font-semibold text-zinc-900 dark:text-white">Lead Pipeline, Trial Bookings &amp; Checkout</h2>
                                    </div>
                                </div>
                                <span class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2 text-xs font-medium text-white shadow-sm shadow-emerald-600/20">
                                    18 Hot Leads Ready for Follow-up
                                </span>
                            </div>

                            <div class="mt-6 grid gap-4 sm:grid-cols-3">
                                <div class="rounded-xl border border-zinc-200/80 bg-zinc-50/70 p-4 dark:border-zinc-800 dark:bg-zinc-950/60">
                                    <p class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Trial-to-Paid Conversion</p>
                                    <p class="mt-1.5 text-2xl font-semibold text-zinc-900 dark:text-white">38.5%</p>
                                    <div class="mt-2.5 h-1.5 w-full overflow-hidden rounded-full bg-zinc-200 dark:bg-zinc-800">
                                        <div class="h-full w-[72%] rounded-full bg-emerald-600 dark:bg-emerald-400"></div>
                                    </div>
                                </div>
                                <div class="rounded-xl border border-zinc-200/80 bg-zinc-50/70 p-4 dark:border-zinc-800 dark:bg-zinc-950/60">
                                    <p class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Closed Tuition (MTD)</p>
                                    <p class="mt-1.5 text-2xl font-semibold text-zinc-900 dark:text-white">$34,900</p>
                                    <p class="mt-2 text-xs text-zinc-500 dark:text-zinc-400">29 annual &amp; 14 monthly plans</p>
                                </div>
                                <div class="rounded-xl border border-zinc-200/80 bg-zinc-50/70 p-4 dark:border-zinc-800 dark:bg-zinc-950/60">
                                    <p class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Earned Commission</p>
                                    <p class="mt-1.5 text-2xl font-semibold text-zinc-900 dark:text-white">$3,490</p>
                                    <p class="mt-2 text-xs text-emerald-600 dark:text-emerald-400">Synced with Admin ledger</p>
                                </div>
                            </div>

                            <div class="mt-5 grid gap-3 sm:grid-cols-2">
                                <div class="flex items-center justify-between rounded-xl border border-zinc-200/70 bg-white px-4 py-3 dark:border-zinc-800 dark:bg-zinc-950/40">
                                    <div>
                                        <p class="text-sm font-medium text-zinc-900 dark:text-white">Maya Patel — STEM Bootcamp</p>
                                        <p class="text-xs text-zinc-500 dark:text-zinc-400">Trial completed &bull; Payment link sent</p>
                                    </div>
                                    <span class="rounded-md bg-amber-50 px-2.5 py-1 text-xs font-medium text-amber-700 dark:bg-amber-500/15 dark:text-amber-300">Closing</span>
                                </div>
                                <div class="flex items-center justify-between rounded-xl border border-zinc-200/70 bg-white px-4 py-3 dark:border-zinc-800 dark:bg-zinc-950/40">
                                    <div>
                                        <p class="text-sm font-medium text-zinc-900 dark:text-white">Daniel Kim — IELTS Intensive</p>
                                        <p class="text-xs text-zinc-500 dark:text-zinc-400">Matched to Teacher Sarah L. &bull; Cohort starts Mon</p>
                                    </div>
                                    <span class="rounded-md bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300">Enrolled</span>
                                </div>
                            </div>
                        </div>

                        <!-- Panel 3: Super Admin -->
                        <div data-role-panel="admin" class="role-panel hidden p-5 sm:p-8">
                            <div class="flex flex-wrap items-center justify-between gap-4 border-b border-zinc-100 pb-5 dark:border-zinc-800">
                                <div class="flex items-center gap-3.5">
                                    <span class="flex size-10 items-center justify-center rounded-full bg-amber-500 text-xs font-semibold text-white">SA</span>
                                    <div>
                                        <span class="inline-flex items-center rounded-md bg-amber-50 px-2 py-0.5 text-[11px] font-medium text-amber-700 dark:bg-amber-500/15 dark:text-amber-300">Super Admin Command</span>
                                        <h2 class="mt-1 text-lg font-semibold text-zinc-900 dark:text-white">Multi-Team Governance, Revenue &amp; Audit</h2>
                                    </div>
                                </div>
                                <span class="inline-flex items-center gap-2 rounded-xl bg-zinc-900 px-4 py-2 text-xs font-medium text-white dark:bg-white dark:text-zinc-950">
                                    All 3 Roles Synced &bull; 99.98% Uptime
                                </span>
                            </div>

                            <div class="mt-6 grid gap-4 sm:grid-cols-3">
                                <div class="rounded-xl border border-zinc-200/80 bg-zinc-50/70 p-4 dark:border-zinc-800 dark:bg-zinc-950/60">
                                    <p class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Gross Academy Revenue</p>
                                    <p class="mt-1.5 text-2xl font-semibold text-zinc-900 dark:text-white">$184,250</p>
                                    <div class="mt-2.5 h-1.5 w-full overflow-hidden rounded-full bg-zinc-200 dark:bg-zinc-800">
                                        <div class="h-full w-[88%] rounded-full bg-amber-500"></div>
                                    </div>
                                </div>
                                <div class="rounded-xl border border-zinc-200/80 bg-zinc-50/70 p-4 dark:border-zinc-800 dark:bg-zinc-950/60">
                                    <p class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Active Teachers / Reps</p>
                                    <p class="mt-1.5 text-2xl font-semibold text-zinc-900 dark:text-white">64 / 19</p>
                                    <p class="mt-2 text-xs text-zinc-500 dark:text-zinc-400">91% average seat utilization</p>
                                </div>
                                <div class="rounded-xl border border-zinc-200/80 bg-zinc-50/70 p-4 dark:border-zinc-800 dark:bg-zinc-950/60">
                                    <p class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Pending Payout Approvals</p>
                                    <p class="mt-1.5 text-2xl font-semibold text-zinc-900 dark:text-white">$28,400</p>
                                    <p class="mt-2 text-xs text-amber-600 dark:text-amber-400">Verified against attendance</p>
                                </div>
                            </div>

                            <div class="mt-5 grid gap-3 sm:grid-cols-2">
                                <div class="flex items-center justify-between rounded-xl border border-zinc-200/70 bg-white px-4 py-3 dark:border-zinc-800 dark:bg-zinc-950/40">
                                    <div>
                                        <p class="text-sm font-medium text-zinc-900 dark:text-white">Role-Based Access &amp; Audit</p>
                                        <p class="text-xs text-zinc-500 dark:text-zinc-400">Granular permissions for Teachers, Sales &amp; Branch Leads</p>
                                    </div>
                                    <span class="rounded-md bg-zinc-100 px-2.5 py-1 text-xs font-medium text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300">Enforced</span>
                                </div>
                                <div class="flex items-center justify-between rounded-xl border border-zinc-200/70 bg-white px-4 py-3 dark:border-zinc-800 dark:bg-zinc-950/40">
                                    <div>
                                        <p class="text-sm font-medium text-zinc-900 dark:text-white">Automated Margin &amp; Commission Rules</p>
                                        <p class="text-xs text-zinc-500 dark:text-zinc-400">Instant split between tuition, teacher pay &amp; sales bonus</p>
                                    </div>
                                    <span class="rounded-md bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300">Active</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Metrics Strip -->
            <section class="border-y border-zinc-200/80 bg-white/90 py-10 backdrop-blur-xs dark:border-zinc-800/80 dark:bg-zinc-900/50">
                <div class="mx-auto grid max-w-7xl grid-cols-2 gap-8 px-4 sm:px-6 lg:grid-cols-4 lg:px-8">
                    <div>
                        <p class="text-3xl font-semibold tracking-tight text-zinc-950 dark:text-white">3 Roles</p>
                        <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">Teacher, Sales &amp; Super Admin in one app</p>
                    </div>
                    <div>
                        <p class="text-3xl font-semibold tracking-tight text-zinc-950 dark:text-white">3.2x</p>
                        <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">Faster lead-to-classroom onboarding</p>
                    </div>
                    <div>
                        <p class="text-3xl font-semibold tracking-tight text-zinc-950 dark:text-white">100%</p>
                        <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">Automated attendance-to-payout reconciliation</p>
                    </div>
                    <div>
                        <p class="text-3xl font-semibold tracking-tight text-zinc-950 dark:text-white">Zero</p>
                        <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">Manual spreadsheet handoffs between teams</p>
                    </div>
                </div>
            </section>

            <!-- Three-Pillar Roles Section -->
            <section id="roles" class="mx-auto max-w-7xl px-4 py-20 sm:px-6 lg:px-8 lg:py-24">
                <div class="max-w-2xl">
                    <p class="text-sm font-semibold tracking-wide text-indigo-600 uppercase dark:text-indigo-400">Purpose-Built Workspaces</p>
                    <h2 class="mt-2 text-3xl font-semibold tracking-tight text-zinc-950 sm:text-4xl dark:text-white">
                        Every team gets the exact tools they need—nothing more, nothing missing.
                    </h2>
                    <p class="mt-4 text-base text-zinc-600 dark:text-zinc-400">
                        Each login routes automatically to a dedicated workspace with strict permissions and real-time data shared across your academy.
                    </p>
                </div>

                <div class="mt-12 grid gap-6 lg:grid-cols-3">
                    <!-- Online Teacher Card -->
                    <article class="group relative flex flex-col justify-between overflow-hidden rounded-2xl border border-zinc-200 bg-white p-7 shadow-2xs transition duration-200 hover:-translate-y-1 hover:border-indigo-300 hover:shadow-lg dark:border-zinc-800 dark:bg-zinc-900 dark:hover:border-indigo-500/50">
                        <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-indigo-500 to-sky-500"></div>
                        <div>
                            <div class="flex size-11 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-400">
                                <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z" />
                                    <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z" />
                                </svg>
                            </div>
                            <h3 class="mt-5 text-xl font-semibold text-zinc-950 dark:text-white">Online Teachers</h3>
                            <p class="mt-2 text-sm leading-relaxed text-zinc-600 dark:text-zinc-400">
                                Focus on teaching, not admin chores. Manage live sessions, curriculum, grading, and earnings from a distraction-free studio.
                            </p>
                            <ul class="mt-6 space-y-3 text-sm text-zinc-700 dark:text-zinc-300">
                                <li class="flex items-start gap-2.5">
                                    <span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-indigo-600 dark:bg-indigo-400"></span>
                                    One-click live class launch &amp; calendar sync
                                </li>
                                <li class="flex items-start gap-2.5">
                                    <span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-indigo-600 dark:bg-indigo-400"></span>
                                    Automated student attendance &amp; session logs
                                </li>
                                <li class="flex items-start gap-2.5">
                                    <span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-indigo-600 dark:bg-indigo-400"></span>
                                    Homework, quizzes &amp; progress feedback
                                </li>
                                <li class="flex items-start gap-2.5">
                                    <span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-indigo-600 dark:bg-indigo-400"></span>
                                    Transparent per-hour &amp; cohort payout tracker
                                </li>
                            </ul>
                        </div>
                        <div class="mt-8 flex items-center justify-between border-t border-zinc-100 pt-5 dark:border-zinc-800">
                            <span class="text-xs font-medium text-indigo-600 dark:text-indigo-400">Role: Instructor Workspace</span>
                            <a href="{{ Route::has('login') ? route('login') : '#' }}" class="text-xs font-medium text-zinc-500 transition group-hover:text-zinc-900 dark:text-zinc-400 dark:group-hover:text-white">Sign in &rarr;</a>
                        </div>
                    </article>

                    <!-- Sales Team Card -->
                    <article class="group relative flex flex-col justify-between overflow-hidden rounded-2xl border border-zinc-200 bg-white p-7 shadow-2xs transition duration-200 hover:-translate-y-1 hover:border-emerald-300 hover:shadow-lg dark:border-zinc-800 dark:bg-zinc-900 dark:hover:border-emerald-500/50">
                        <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-emerald-500 to-teal-500"></div>
                        <div>
                            <div class="flex size-11 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400">
                                <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M3 3v18h18" />
                                    <path d="m19 9-5 5-4-4-3 3" />
                                </svg>
                            </div>
                            <h3 class="mt-5 text-xl font-semibold text-zinc-950 dark:text-white">Sales &amp; Admissions</h3>
                            <p class="mt-2 text-sm leading-relaxed text-zinc-600 dark:text-zinc-400">
                                Turn inquiries into enrolled students faster. Track every lead, schedule teacher-matched trials, and close tuition without friction.
                            </p>
                            <ul class="mt-6 space-y-3 text-sm text-zinc-700 dark:text-zinc-300">
                                <li class="flex items-start gap-2.5">
                                    <span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-emerald-600 dark:bg-emerald-400"></span>
                                    Visual enrollment pipeline &amp; lead scoring
                                </li>
                                <li class="flex items-start gap-2.5">
                                    <span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-emerald-600 dark:bg-emerald-400"></span>
                                    Instant trial class booking with live teacher slots
                                </li>
                                <li class="flex items-start gap-2.5">
                                    <span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-emerald-600 dark:bg-emerald-400"></span>
                                    Payment links, coupons &amp; installment plans
                                </li>
                                <li class="flex items-start gap-2.5">
                                    <span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-emerald-600 dark:bg-emerald-400"></span>
                                    Real-time quota &amp; commission dashboards
                                </li>
                            </ul>
                        </div>
                        <div class="mt-8 flex items-center justify-between border-t border-zinc-100 pt-5 dark:border-zinc-800">
                            <span class="text-xs font-medium text-emerald-600 dark:text-emerald-400">Role: Revenue &amp; CRM Workspace</span>
                            <a href="{{ Route::has('login') ? route('login') : '#' }}" class="text-xs font-medium text-zinc-500 transition group-hover:text-zinc-900 dark:text-zinc-400 dark:group-hover:text-white">Sign in &rarr;</a>
                        </div>
                    </article>

                    <!-- Super Admin Card -->
                    <article class="group relative flex flex-col justify-between overflow-hidden rounded-2xl border border-zinc-200 bg-white p-7 shadow-2xs transition duration-200 hover:-translate-y-1 hover:border-amber-300 hover:shadow-lg dark:border-zinc-800 dark:bg-zinc-900 dark:hover:border-amber-500/50">
                        <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-amber-500 to-orange-500"></div>
                        <div>
                            <div class="flex size-11 items-center justify-center rounded-xl bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-400">
                                <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
                                    <path d="m9 12 2 2 4-4" />
                                </svg>
                            </div>
                            <h3 class="mt-5 text-xl font-semibold text-zinc-950 dark:text-white">Super Admin</h3>
                            <p class="mt-2 text-sm leading-relaxed text-zinc-600 dark:text-zinc-400">
                                Full visibility and control across every teacher, sales rep, cohort, and dollar. Govern growth with confidence and auditability.
                            </p>
                            <ul class="mt-6 space-y-3 text-sm text-zinc-700 dark:text-zinc-300">
                                <li class="flex items-start gap-2.5">
                                    <span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-amber-600 dark:bg-amber-400"></span>
                                    Granular role &amp; permission management (RBAC)
                                </li>
                                <li class="flex items-start gap-2.5">
                                    <span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-amber-600 dark:bg-amber-400"></span>
                                    Unified revenue, refunds &amp; payout approvals
                                </li>
                                <li class="flex items-start gap-2.5">
                                    <span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-amber-600 dark:bg-amber-400"></span>
                                    Teacher utilization &amp; class quality monitoring
                                </li>
                                <li class="flex items-start gap-2.5">
                                    <span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-amber-600 dark:bg-amber-400"></span>
                                    Complete activity &amp; security audit logs
                                </li>
                            </ul>
                        </div>
                        <div class="mt-8 flex items-center justify-between border-t border-zinc-100 pt-5 dark:border-zinc-800">
                            <span class="text-xs font-medium text-amber-600 dark:text-amber-400">Role: Executive Command Center</span>
                            <a href="{{ Route::has('login') ? route('login') : '#' }}" class="text-xs font-medium text-zinc-500 transition group-hover:text-zinc-900 dark:text-zinc-400 dark:group-hover:text-white">Sign in &rarr;</a>
                        </div>
                    </article>
                </div>
            </section>

            <!-- Connected Workflow Section -->
            <section id="workflow" class="border-y border-zinc-200/80 bg-white py-20 dark:border-zinc-800/80 dark:bg-zinc-900/40 lg:py-24">
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div class="mx-auto max-w-2xl text-center">
                        <p class="text-sm font-semibold tracking-wide text-emerald-600 uppercase dark:text-emerald-400">Closed-Loop Operations</p>
                        <h2 class="mt-2 text-3xl font-semibold tracking-tight text-zinc-950 sm:text-4xl dark:text-white">
                            One connected flow from first inquiry to final payout
                        </h2>
                    </div>

                    <div class="mt-14 grid gap-6 md:grid-cols-3">
                        <div class="relative rounded-2xl border border-zinc-200 bg-zinc-50/70 p-7 dark:border-zinc-800 dark:bg-zinc-950/60">
                            <span class="inline-flex rounded-md bg-emerald-50 px-2.5 py-1 text-xs font-semibold tracking-wider text-emerald-700 uppercase dark:bg-emerald-500/15 dark:text-emerald-400">Step 01</span>
                            <h3 class="mt-3 text-lg font-semibold text-zinc-950 dark:text-white">Sales books &amp; converts</h3>
                            <p class="mt-2 text-sm leading-relaxed text-zinc-600 dark:text-zinc-400">
                                An admissions rep captures a student lead, books a trial with an available online teacher, and collects tuition via a single checkout link.
                            </p>
                        </div>

                        <div class="relative rounded-2xl border border-zinc-200 bg-zinc-50/70 p-7 dark:border-zinc-800 dark:bg-zinc-950/60">
                            <span class="inline-flex rounded-md bg-indigo-50 px-2.5 py-1 text-xs font-semibold tracking-wider text-indigo-700 uppercase dark:bg-indigo-500/15 dark:text-indigo-400">Step 02</span>
                            <h3 class="mt-3 text-lg font-semibold text-zinc-950 dark:text-white">Teacher delivers the cohort</h3>
                            <p class="mt-2 text-sm leading-relaxed text-zinc-600 dark:text-zinc-400">
                                The student is automatically placed in the teacher's live cohort. Attendance, lesson notes, and assignments are tracked effortlessly.
                            </p>
                        </div>

                        <div class="relative rounded-2xl border border-zinc-200 bg-zinc-50/70 p-7 dark:border-zinc-800 dark:bg-zinc-950/60">
                            <span class="inline-flex rounded-md bg-amber-50 px-2.5 py-1 text-xs font-semibold tracking-wider text-amber-700 uppercase dark:bg-amber-500/15 dark:text-amber-400">Step 03</span>
                            <h3 class="mt-3 text-lg font-semibold text-zinc-950 dark:text-white">Super Admin scales &amp; settles</h3>
                            <p class="mt-2 text-sm leading-relaxed text-zinc-600 dark:text-zinc-400">
                                Super Admins review net margins, approve teacher payouts and sales commissions, and spot high-performing courses in real time.
                            </p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Plans Section -->
            <section id="pricing" class="mx-auto max-w-7xl px-4 py-20 sm:px-6 lg:px-8 lg:py-24">
                <div class="mx-auto max-w-2xl text-center">
                    <p class="text-sm font-semibold tracking-wide text-indigo-600 uppercase dark:text-indigo-400">Simple Scaling</p>
                    <h2 class="mt-2 text-3xl font-semibold tracking-tight text-zinc-950 sm:text-4xl dark:text-white">
                        Plans built for growing online academies
                    </h2>
                    <p class="mt-3 text-base text-zinc-600 dark:text-zinc-400">
                        Start with your core team and unlock multi-branch governance as you scale.
                    </p>
                </div>

                <div class="mt-12 grid gap-6 lg:grid-cols-3">
                    <!-- Starter -->
                    <div class="flex flex-col justify-between rounded-2xl border border-zinc-200 bg-white p-7 dark:border-zinc-800 dark:bg-zinc-900">
                        <div>
                            <h3 class="text-lg font-semibold text-zinc-950 dark:text-white">Starter Academy</h3>
                            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">For boutique tutoring teams launching online.</p>
                            <p class="mt-6 flex items-baseline gap-1">
                                <span class="text-4xl font-semibold tracking-tight text-zinc-950 dark:text-white">$49</span>
                                <span class="text-sm text-zinc-500 dark:text-zinc-400">/month</span>
                            </p>
                            <ul class="mt-6 space-y-2.5 text-sm text-zinc-600 dark:text-zinc-300">
                                <li>Up to 10 Online Teachers</li>
                                <li>3 Sales &amp; Admissions Seats</li>
                                <li>1 Super Admin Console</li>
                                <li>Automated attendance &amp; invoicing</li>
                            </ul>
                        </div>
                        <a
                            href="{{ Route::has('login') ? route('login') : '#' }}"
                            class="mt-8 block rounded-xl border border-zinc-200 bg-zinc-50 px-4 py-2.5 text-center text-sm font-medium text-zinc-900 transition hover:bg-zinc-100 dark:border-zinc-700 dark:bg-zinc-800 dark:text-white dark:hover:bg-zinc-700"
                        >
                            Sign In to Workspace
                        </a>
                    </div>

                    <!-- Growth (Highlighted) -->
                    <div class="relative flex flex-col justify-between rounded-2xl border-2 border-zinc-900 bg-white p-7 shadow-xl dark:border-white dark:bg-zinc-900">
                        <span class="absolute -top-3 right-6 rounded-full bg-zinc-900 px-3 py-0.5 text-xs font-medium text-white dark:bg-white dark:text-zinc-950">
                            Most Popular
                        </span>
                        <div>
                            <h3 class="text-lg font-semibold text-zinc-950 dark:text-white">Growth Team</h3>
                            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">For scaling academies with active sales pipelines.</p>
                            <p class="mt-6 flex items-baseline gap-1">
                                <span class="text-4xl font-semibold tracking-tight text-zinc-950 dark:text-white">$149</span>
                                <span class="text-sm text-zinc-500 dark:text-zinc-400">/month</span>
                            </p>
                            <ul class="mt-6 space-y-2.5 text-sm text-zinc-600 dark:text-zinc-300">
                                <li>Up to 50 Online Teachers</li>
                                <li>15 Sales &amp; Admissions Seats</li>
                                <li>Multi-Admin RBAC &amp; Audit Logs</li>
                                <li>Commission &amp; teacher payout automation</li>
                            </ul>
                        </div>
                        <a
                            href="{{ Route::has('login') ? route('login') : '#' }}"
                            class="mt-8 block rounded-xl bg-zinc-900 px-4 py-2.5 text-center text-sm font-medium text-white transition hover:bg-zinc-800 dark:bg-white dark:text-zinc-950 dark:hover:bg-zinc-200"
                        >
                            Sign In to Workspace
                        </a>
                    </div>

                    <!-- Enterprise -->
                    <div class="flex flex-col justify-between rounded-2xl border border-zinc-200 bg-white p-7 dark:border-zinc-800 dark:bg-zinc-900">
                        <div>
                            <h3 class="text-lg font-semibold text-zinc-950 dark:text-white">Enterprise Network</h3>
                            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">For multi-branch institutions &amp; EdTech franchises.</p>
                            <p class="mt-6 flex items-baseline gap-1">
                                <span class="text-4xl font-semibold tracking-tight text-zinc-950 dark:text-white">Custom</span>
                            </p>
                            <ul class="mt-6 space-y-2.5 text-sm text-zinc-600 dark:text-zinc-300">
                                <li>Unlimited Teachers &amp; Sales Reps</li>
                                <li>Dedicated Super Admin hierarchy</li>
                                <li>Custom domain, SSO &amp; Passkeys</li>
                                <li>Priority SLA &amp; migration support</li>
                            </ul>
                        </div>
                        <a
                            href="{{ Route::has('login') ? route('login') : '#' }}"
                            class="mt-8 block rounded-xl border border-zinc-200 bg-zinc-50 px-4 py-2.5 text-center text-sm font-medium text-zinc-900 transition hover:bg-zinc-100 dark:border-zinc-700 dark:bg-zinc-800 dark:text-white dark:hover:bg-zinc-700"
                        >
                            Sign In to Workspace
                        </a>
                    </div>
                </div>
            </section>

            <!-- Final CTA -->
            <section class="mx-auto max-w-7xl px-4 pb-20 sm:px-6 lg:px-8">
                <div class="relative overflow-hidden rounded-3xl bg-zinc-950 px-6 py-14 text-center text-white shadow-2xl sm:px-12 dark:border dark:border-zinc-800">
                    <div class="pointer-events-none absolute inset-0" aria-hidden="true">
                        <div class="absolute -top-24 left-1/4 size-72 rounded-full bg-indigo-500/20 blur-3xl"></div>
                        <div class="absolute -bottom-24 right-1/4 size-72 rounded-full bg-emerald-500/20 blur-3xl"></div>
                    </div>
                    <div class="relative z-10">
                        <h2 class="mx-auto max-w-2xl text-3xl font-semibold tracking-tight sm:text-4xl">
                            Ready to align your teachers, sales team, and super admins?
                        </h2>
                        <p class="mx-auto mt-4 max-w-xl text-sm leading-relaxed text-zinc-300 sm:text-base">
                            Create your Alphics workspace in minutes and bring clarity to every class taught, every deal closed, and every payout approved.
                        </p>
                        <div class="mt-8 flex flex-wrap items-center justify-center gap-3.5">
                            @if (Route::has('login'))
                                <a
                                    href="{{ route('login') }}"
                                    class="rounded-xl bg-white px-6 py-3 text-sm font-medium text-zinc-950 transition hover:bg-zinc-200"
                                >
                                    Sign In to Workspace
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            </section>
        </main>

        <!-- Footer -->
        <footer class="border-t border-zinc-200 bg-white py-10 dark:border-zinc-800 dark:bg-zinc-950">
            <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-4 px-4 text-sm text-zinc-500 sm:flex-row sm:px-6 lg:px-8 dark:text-zinc-400">
                <div class="flex items-center gap-2 font-medium text-zinc-900 dark:text-white">
                    <span>{{ config('app.name', 'Alphics') }}</span>
                    <span class="text-zinc-400">&bull;</span>
                    <span class="font-normal text-zinc-500 dark:text-zinc-400">Online Teacher, Sales &amp; Super Admin OS</span>
                </div>
                <div class="flex items-center gap-6">
                    <a href="#roles" class="hover:text-zinc-900 dark:hover:text-white">Roles</a>
                    <a href="#workflow" class="hover:text-zinc-900 dark:hover:text-white">Workflow</a>
                    <a href="#pricing" class="hover:text-zinc-900 dark:hover:text-white">Plans</a>
                </div>
                <p>&copy; {{ date('Y') }} {{ config('app.name', 'Alphics') }}. All rights reserved.</p>
            </div>
        </footer>

        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const tabs = document.querySelectorAll('[data-role-tab]');
                const panels = document.querySelectorAll('[data-role-panel]');

                const activeClasses = ['bg-zinc-900', 'text-white', 'dark:bg-white', 'dark:text-zinc-950'];
                const inactiveClasses = ['text-zinc-600', 'hover:text-zinc-950', 'dark:text-zinc-400', 'dark:hover:text-white'];

                tabs.forEach((tab) => {
                    tab.addEventListener('click', () => {
                        const target = tab.getAttribute('data-role-tab');

                        tabs.forEach((t) => {
                            const isSelected = t === tab;
                            t.setAttribute('aria-selected', isSelected ? 'true' : 'false');
                            t.classList.remove(...(isSelected ? inactiveClasses : activeClasses));
                            t.classList.add(...(isSelected ? activeClasses : inactiveClasses));
                        });

                        panels.forEach((panel) => {
                            const match = panel.getAttribute('data-role-panel') === target;
                            panel.classList.toggle('hidden', !match);
                        });
                    });
                });
            });
        </script>
    </body>
</html>
