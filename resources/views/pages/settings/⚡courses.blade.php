<?php

use App\Models\AdminUser;
use App\Models\Course;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Courses settings')] class extends Component {
    public array $teaching_courses = [];

    public function mount(): void
    {
        $user = Auth::user();
        abort_unless($user?->isTeacher(), 403);

        $adminUser = $this->resolveTeacherAdminUser();
        $saved = array_values($adminUser?->teaching_courses ?? []);
        $available = $this->availableCourses;

        $normalized = [];
        foreach ($saved as $entry) {
            if (str_contains((string) $entry, ' - ')) {
                $normalized[] = $entry;
                continue;
            }

            foreach ($available->where('course_name', $entry) as $matchedCourse) {
                $normalized[] = ($matchedCourse->category ?: 'General').' - '.$matchedCourse->course_name;
            }
        }

        $this->teaching_courses = array_values(array_unique($normalized));
    }

    #[Computed]
    public function availableCourses()
    {
        return Course::query()
            ->where('active_status', true)
            ->orderBy('category')
            ->orderBy('course_name')
            ->get();
    }

    public function saveCourses(): void
    {
        $user = Auth::user();
        abort_unless($user?->isTeacher(), 403);

        $validated = $this->validate([
            'teaching_courses' => ['array'],
            'teaching_courses.*' => ['string', 'max:255'],
        ]);

        $selected = array_values(array_unique($validated['teaching_courses']));

        $adminUser = $this->resolveTeacherAdminUser();
        if ($adminUser) {
            $adminUser->update(['teaching_courses' => $selected]);
        }

        $this->teaching_courses = $selected;

        $this->dispatch('courses-updated');
        Flux::toast(variant: 'success', text: __('Teaching courses updated.'));
    }

    private function resolveTeacherAdminUser(): ?AdminUser
    {
        $user = Auth::user();
        if (! $user) {
            return null;
        }

        return AdminUser::query()->where('email', $user->email)->first()
            ?? AdminUser::query()->where('role', 'teacher')->where('name', $user->name)->first();
    }
}; ?>

<section class="w-full">
    @include('partials.settings-heading')

    <x-pages::settings.layout :heading="__('Courses')" :subheading="__('Select the courses you teach')">
        <form wire:submit="saveCourses" class="my-6 w-full space-y-6">
            <div class="divide-y divide-zinc-200 rounded-xl border border-zinc-200 bg-white dark:divide-zinc-700 dark:border-zinc-700 dark:bg-zinc-900/50">
                @php
                    $groupedCourses = $this->availableCourses->groupBy('category');
                @endphp

                @forelse ($groupedCourses as $category => $courses)
                    <div class="p-4 sm:p-5">
                        <div class="mb-3 flex items-center justify-between border-b border-zinc-100 pb-2 dark:border-zinc-800">
                            <span class="inline-flex items-center rounded-md bg-indigo-50 px-2.5 py-1 text-xs font-semibold tracking-wider text-indigo-700 uppercase dark:bg-indigo-500/15 dark:text-indigo-300">
                                {{ $category ?: __('General') }}
                            </span>
                            <span class="text-xs text-zinc-400 dark:text-zinc-500">
                                {{ $courses->count() }} {{ __('courses') }}
                            </span>
                        </div>
                        <div class="grid gap-x-6 gap-y-2.5 sm:grid-cols-2 lg:grid-cols-3">
                            @foreach ($courses as $course)
                                @php
                                    $courseKey = ($course->category ?: 'General').' - '.$course->course_name;
                                @endphp
                                <label class="flex cursor-pointer items-center gap-2 rounded-lg px-2 py-1 text-sm text-zinc-700 transition hover:bg-zinc-50 dark:text-zinc-300 dark:hover:bg-zinc-800/60">
                                    <input
                                        type="checkbox"
                                        value="{{ $courseKey }}"
                                        wire:model="teaching_courses"
                                        class="rounded border-zinc-300 text-indigo-600 focus:ring-indigo-500"
                                    >
                                    <span>{{ $course->course_name }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @empty
                    <p class="p-4 text-sm text-zinc-500 dark:text-zinc-400">{{ __('No active courses available.') }}</p>
                @endforelse
            </div>

            <div class="flex items-center gap-4">
                <div class="flex items-center justify-end">
                    <flux:button variant="primary" type="submit">{{ __('Save') }}</flux:button>
                </div>
            </div>
        </form>
    </x-pages::settings.layout>
</section>
