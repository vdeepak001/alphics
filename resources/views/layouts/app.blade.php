<x-layouts::app.sidebar :title="$title ?? null">
    <flux:main class="relative min-h-screen bg-zinc-50 dark:bg-zinc-950">
        <!-- Subtle dot-grid & ambient glow matching landing and login pages -->
        <div class="pointer-events-none fixed inset-0 -z-10 overflow-hidden" aria-hidden="true">
            <div class="absolute inset-0 bg-[radial-gradient(#e4e4e7_1px,transparent_1px)] [background-size:28px_28px] opacity-60 dark:bg-[radial-gradient(#27272a_1px,transparent_1px)] dark:opacity-35"></div>
            <div class="absolute -top-32 right-0 h-96 w-96 rounded-full bg-indigo-500/10 blur-3xl dark:bg-indigo-500/15"></div>
            <div class="absolute bottom-0 left-1/3 h-80 w-80 rounded-full bg-emerald-500/10 blur-3xl dark:bg-emerald-500/10"></div>
        </div>

        <div class="mx-auto max-w-7xl">
            {{ $slot }}
        </div>
    </flux:main>
</x-layouts::app.sidebar>
