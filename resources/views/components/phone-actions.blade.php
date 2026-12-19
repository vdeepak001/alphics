@props(['number'])

@php
    $raw = trim((string) $number);
    $digits = preg_replace('/\D+/', '', $raw) ?? '';

    if (strlen($digits) === 10) {
        $tel = '+91'.$digits;
        $whatsapp = '91'.$digits;
    } elseif (strlen($digits) === 11 && str_starts_with($digits, '0')) {
        $tel = '+91'.substr($digits, 1);
        $whatsapp = '91'.substr($digits, 1);
    } elseif ($digits !== '') {
        $tel = '+'.$digits;
        $whatsapp = $digits;
    } else {
        $tel = null;
        $whatsapp = null;
    }

    $showCallActions = auth()->user()?->isSales() || auth()->user()?->isSalesAdmin();
@endphp

@if ($raw !== '' && ! $showCallActions)
    <span class="text-xs text-zinc-500 dark:text-zinc-400">{{ $raw }}</span>
@elseif ($raw !== '')
    <div {{ $attributes->class('inline-flex items-center justify-start gap-1.5') }}>
        @if ($tel)
            <a
                href="tel:{{ $tel }}"
                aria-label="{{ __('Call :number', ['number' => $raw]) }}"
                class="inline-flex size-8 shrink-0 items-center justify-center rounded-full bg-sky-50 text-sky-700 transition hover:bg-sky-100 dark:bg-sky-500/15 dark:text-sky-300 dark:hover:bg-sky-500/25"
            >
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z" />
                </svg>
            </a>
            <a href="tel:{{ $tel }}" class="font-mono text-sm font-semibold tracking-wide text-zinc-800 hover:text-sky-700 dark:text-zinc-100 dark:hover:text-sky-300">
                {{ $raw }}
            </a>
        @else
            <span class="font-mono text-sm font-semibold tracking-wide text-zinc-800 dark:text-zinc-100">{{ $raw }}</span>
        @endif

        @if ($whatsapp)
            <a
                href="https://wa.me/{{ $whatsapp }}"
                target="_blank"
                rel="noopener noreferrer"
                aria-label="{{ __('WhatsApp :number', ['number' => $raw]) }}"
                class="inline-flex size-8 shrink-0 items-center justify-center rounded-full bg-emerald-50 text-emerald-700 transition hover:bg-emerald-100 dark:bg-emerald-500/15 dark:text-emerald-300 dark:hover:bg-emerald-500/25"
            >
                <svg class="size-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2 22l5.25-1.38c1.45.79 3.08 1.21 4.79 1.21 5.46 0 9.91-4.45 9.91-9.91C21.95 6.45 17.5 2 12.04 2zm5.8 14.01c-.24.68-1.41 1.3-1.95 1.38-.5.08-1.13.11-1.82-.11-.42-.13-.96-.31-1.65-.61-2.9-1.25-4.79-4.17-4.94-4.36-.14-.2-1.18-1.57-1.18-3 0-1.43.75-2.13 1.01-2.42.27-.29.58-.36.77-.36.2 0 .39 0 .56.01.18.01.42-.07.66.5.24.58.82 2.01.89 2.15.07.15.12.32.02.52-.1.2-.15.32-.29.49-.15.17-.31.38-.44.51-.15.15-.3.31-.13.6.17.29.75 1.24 1.61 2.01 1.11.99 2.04 1.3 2.33 1.44.29.15.46.12.63-.07.17-.2.73-.85.92-1.14.2-.29.39-.24.66-.15.27.1 1.7.8 1.99.95.29.15.48.22.55.34.07.12.07.7-.17 1.38z" />
                </svg>
            </a>
        @endif
    </div>
@endif
