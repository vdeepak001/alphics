@props([
    'sidebar' => false,
])

<a {{ $attributes->merge(['class' => 'inline-flex items-center rounded-xl bg-white px-2.5 py-1 shadow-xs ring-1 ring-zinc-200/80 dark:ring-white/10']) }}>
    <img
        src="{{ asset('alphic-trans.png') }}"
        alt="{{ config('app.name', 'Alphics') }}"
        class="{{ $sidebar ? 'h-8 max-w-[150px]' : 'h-9 max-w-[170px]' }} w-auto object-contain"
    />
</a>
