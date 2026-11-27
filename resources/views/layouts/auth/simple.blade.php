<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-zinc-50 text-zinc-900 antialiased selection:bg-indigo-600 selection:text-white dark:bg-zinc-950 dark:text-zinc-100">
        <div class="grid min-h-svh lg:grid-cols-12">
            <!-- Left Brand & Role Showcase Panel -->
            <aside class="relative hidden flex-col justify-between overflow-hidden bg-zinc-950 p-10 text-white lg:col-span-5 lg:flex xl:p-14">
                <!-- Ambient gradients & subtle grid -->
                <div class="pointer-events-none absolute inset-0" aria-hidden="true">
                    <div class="absolute -top-24 -left-24 size-96 rounded-full bg-indigo-500/25 blur-3xl"></div>
                    <div class="absolute right-0 bottom-0 size-96 rounded-full bg-emerald-500/20 blur-3xl"></div>
                    <div class="absolute inset-0 bg-[radial-gradient(#ffffff14_1px,transparent_1px)] [background-size:24px_24px]"></div>
                </div>

                <div class="relative z-10 flex items-center justify-between">
                    <a href="{{ route('home') }}" class="flex items-center gap-3" wire:navigate>
                        <span class="flex size-10 items-center justify-center rounded-xl bg-white text-zinc-950 shadow-sm">
                            <x-app-logo-icon class="size-5" />
                        </span>
                        <span class="text-xl font-semibold tracking-tight">{{ config('app.name', 'Alphics') }}</span>
                    </a>

                    <a href="{{ route('home') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-white/15 bg-white/5 px-3 py-1.5 text-xs font-medium text-zinc-300 transition hover:bg-white/10 hover:text-white" wire:navigate>
                        <svg class="size-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M17 10a.75.75 0 01-.75.75H5.612l4.158 3.96a.75.75 0 11-1.04 1.08l-5.5-5.25a.75.75 0 010-1.08l5.5-5.25a.75.75 0 111.04 1.08L5.612 9.25H16.25A.75.75 0 0117 10z" clip-rule="evenodd" />
                        </svg>
                        Back to site
                    </a>
                </div>

                <div class="relative z-10 my-auto py-12">
                    <div class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/5 px-3 py-1 text-xs font-medium text-indigo-300">
                        <span class="size-1.5 rounded-full bg-emerald-400"></span>
                        Unified EdTech Operating System
                    </div>

                    <h2 class="mt-5 text-3xl font-semibold tracking-tight text-white xl:text-4xl">
                        Teach online. Close enrollments. Command the entire academy.
                    </h2>
                    <p class="mt-3 text-sm leading-relaxed text-zinc-400">
                        Sign in once to access your dedicated role workspace—automatically tailored for instructors, admissions reps, or super administrators.
                    </p>

                    <div class="mt-8 space-y-3">
                        <div class="flex items-start gap-3.5 rounded-xl border border-white/10 bg-white/5 p-3.5 backdrop-blur-xs">
                            <span class="mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-lg bg-indigo-500/20 text-indigo-300">
                                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z" />
                                    <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z" />
                                </svg>
                            </span>
                            <div>
                                <p class="text-sm font-medium text-white">Online Teachers</p>
                                <p class="text-xs text-zinc-400">Live cohorts, attendance sync, grading &amp; verified payouts</p>
                            </div>
                        </div>

                        <div class="flex items-start gap-3.5 rounded-xl border border-white/10 bg-white/5 p-3.5 backdrop-blur-xs">
                            <span class="mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-lg bg-emerald-500/20 text-emerald-300">
                                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M3 3v18h18" />
                                    <path d="m19 9-5 5-4-4-3 3" />
                                </svg>
                            </span>
                            <div>
                                <p class="text-sm font-medium text-white">Sales &amp; Admissions</p>
                                <p class="text-xs text-zinc-400">Lead pipeline, trial scheduling &amp; instant tuition checkout</p>
                            </div>
                        </div>

                        <div class="flex items-start gap-3.5 rounded-xl border border-white/10 bg-white/5 p-3.5 backdrop-blur-xs">
                            <span class="mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-lg bg-amber-500/20 text-amber-300">
                                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
                                </svg>
                            </span>
                            <div>
                                <p class="text-sm font-medium text-white">Super Admin</p>
                                <p class="text-xs text-zinc-400">Multi-team RBAC, revenue ledger &amp; full audit logs</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="relative z-10 flex items-center justify-between border-t border-white/10 pt-6 text-xs text-zinc-400">
                    <span>Role-based access &bull; Passkey ready</span>
                    <span>&copy; {{ date('Y') }} {{ config('app.name', 'Alphics') }}</span>
                </div>
            </aside>

            <!-- Right Form Panel -->
            <main class="relative flex flex-col justify-center px-4 py-10 sm:px-8 lg:col-span-7 lg:px-14">
                <div class="pointer-events-none absolute inset-0 -z-10 overflow-hidden" aria-hidden="true">
                    <div class="absolute -top-32 right-0 h-80 w-80 rounded-full bg-indigo-500/10 blur-3xl dark:bg-indigo-500/15"></div>
                    <div class="absolute bottom-0 left-0 h-72 w-72 rounded-full bg-emerald-500/10 blur-3xl dark:bg-emerald-500/10"></div>
                </div>

                <!-- Mobile Header -->
                <div class="mx-auto mb-6 flex w-full max-w-md items-center justify-between lg:hidden">
                    <a href="{{ route('home') }}" class="flex items-center gap-2.5" wire:navigate>
                        <span class="flex size-9 items-center justify-center rounded-xl bg-zinc-900 text-white dark:bg-white dark:text-zinc-950">
                            <x-app-logo-icon class="size-5" />
                        </span>
                        <span class="text-lg font-semibold tracking-tight text-zinc-900 dark:text-white">{{ config('app.name', 'Alphics') }}</span>
                    </a>
                    <a href="{{ route('home') }}" class="text-xs font-medium text-zinc-600 hover:text-zinc-950 dark:text-zinc-400 dark:hover:text-white" wire:navigate>
                        &larr; Home
                    </a>
                </div>

                <div class="mx-auto w-full max-w-md rounded-2xl border border-zinc-200/90 bg-white/95 p-6 shadow-xl shadow-zinc-900/5 backdrop-blur-sm sm:p-8 dark:border-zinc-800 dark:bg-zinc-900/95 dark:shadow-black/30">
                    <div class="flex flex-col gap-6">
                        {{ $slot }}
                    </div>
                </div>
            </main>
        </div>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
