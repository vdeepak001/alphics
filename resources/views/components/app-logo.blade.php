@props([
    'sidebar' => false,
])

<a {{ $attributes->merge(['class' => 'block w-full']) }}>
    <img
        src="{{ asset('alphic-trans.png') }}"
        alt="{{ config('app.name', 'Alphics') }}"
        class="h-auto w-full object-contain"
    />
</a>
