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
        $this->teaching_courses = array_values($adminUser?->teaching_courses ?? []);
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
            <div class="max-h-96 space-y-4 overflow-y-auto rounded-lg border border-zinc-200 p-4 dark:border-zinc-700">
                @php
                    $groupedCourses = $this->availableCourses->groupBy('category');
                @endphp

                @forelse ($groupedCourses as $category => $courses)
                    <div>
                        <p class="mb-2 text-xs font-semibold tracking-wider text-zinc-500 uppercase dark:text-zinc-400">
                            {{ $category ?: __('General') }}
                        </p>
                        <div class="grid gap-2 sm:grid-cols-2">
                            @foreach ($courses as $course)
                                <label class="flex cursor-pointer items-center gap-2 text-sm text-zinc-700 dark:text-zinc-300">
                                    <input
                                        type="checkbox"
                                        value="{{ $course->course_name }}"
                                        wire:model="teaching_courses"
                                        class="rounded border-zinc-300 text-indigo-600 focus:ring-indigo-500"
                                    >
                                    <span>{{ $course->course_name }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('No active courses available.') }}</p>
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
