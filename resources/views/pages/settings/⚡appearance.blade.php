<?php

use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Appearance settings')] class extends Component {
    //
}; ?>

<section class="w-full">
    @include('partials.settings-heading')

    <flux:heading level="2" class="sr-only">{{ __('Appearance settings') }}</flux:heading>

    <x-pages::settings.layout :heading="__('Appearance')" :subheading="__('Update the appearance settings for your account')">
        <div class="space-y-6">
            <flux:radio.group x-data variant="segmented" x-model="$flux.appearance">
                <flux:radio value="light" icon="sun">{{ __('Light') }}</flux:radio>
                <flux:radio value="dark" icon="moon">{{ __('Dark') }}</flux:radio>
                <flux:radio value="system" icon="computer-desktop">{{ __('System') }}</flux:radio>
            </flux:radio.group>

            <div
                x-data="{
                    sidebarTheme: localStorage.getItem('alphics_sidebar_theme') || 'default',
                    setSidebarTheme(value) {
                        this.sidebarTheme = value;
                        localStorage.setItem('alphics_sidebar_theme', value);
                        document.documentElement.classList.toggle('alphics-split-theme', value === 'alphics');
                        if (value === 'alphics') {
                            $flux.appearance = 'light';
                        }
                    }
                }"
                class="space-y-2 border-t border-zinc-200 pt-5 dark:border-zinc-800"
            >
                <flux:heading size="sm">{{ __('Workspace Style') }}</flux:heading>
                <flux:text class="text-xs">{{ __('Choose standard theme or Black Gradient Sidebar with White workspace.') }}</flux:text>

                <div class="mt-3 grid gap-3 sm:grid-cols-2">
                    <button
                        type="button"
                        @click="setSidebarTheme('default')"
                        :class="sidebarTheme === 'default'
                            ? 'border-zinc-900 ring-2 ring-zinc-900/15 dark:border-white dark:ring-white/20'
                            : 'border-zinc-200 hover:border-zinc-300 dark:border-zinc-700'"
                        class="flex items-center gap-3 rounded-xl border bg-white p-3 text-left transition dark:bg-zinc-900"
                    >
                        <span class="flex h-9 w-12 overflow-hidden rounded-lg border border-zinc-200 dark:border-zinc-700">
                            <span class="w-4 bg-zinc-100 dark:bg-zinc-800"></span>
                            <span class="flex-1 bg-white dark:bg-zinc-950"></span>
                        </span>
                        <div>
                            <p class="text-sm font-medium text-zinc-900 dark:text-white">{{ __('Standard') }}</p>
                            <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('Follows Light / Dark mode') }}</p>
                        </div>
                    </button>

                    <button
                        type="button"
                        @click="setSidebarTheme('alphics')"
                        :class="sidebarTheme === 'alphics'
                            ? 'border-zinc-900 ring-2 ring-zinc-900/15 dark:border-white dark:ring-white/20'
                            : 'border-zinc-200 hover:border-zinc-300 dark:border-zinc-700'"
                        class="flex items-center gap-3 rounded-xl border bg-white p-3 text-left transition dark:bg-zinc-900"
                    >
                        <span class="flex h-9 w-12 overflow-hidden rounded-lg border border-zinc-300">
                            <span class="w-4 bg-gradient-to-b from-zinc-950 via-zinc-900 to-indigo-950"></span>
                            <span class="flex-1 bg-white"></span>
                        </span>
                        <div>
                            <p class="text-sm font-medium text-zinc-900 dark:text-white">{{ __('Black Gradient + White') }}</p>
                            <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('Dark gradient sidebar, white panel') }}</p>
                        </div>
                    </button>
                </div>
            </div>
        </div>
    </x-pages::settings.layout>
</section>
