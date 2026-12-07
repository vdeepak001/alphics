<?php

use App\Models\Course;
use Flux\Flux;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Courses')] class extends Component {
    use WithPagination;

    public string $search = '';
    public string $categoryFilter = '';
    public string $statusFilter = '';

    public bool $showFormModal = false;
    public bool $showDeleteModal = false;

    public ?int $editingId = null;
    public ?int $deletingId = null;

    public string $category = 'Kids';
    public string $course_language = '';
    public string $course_name = '';
    public string $course_description = '';
    public string $time_period = '';
    public bool $active_status = true;

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedCategoryFilter(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function isTeacher(): bool
    {
        return auth()->user()?->isTeacher() ?? false;
    }

    #[Computed]
    public function canManageCourses(): bool
    {
        return auth()->user()?->isSuperAdmin() ?? false;
    }

    #[Computed]
    public function courses()
    {
        return Course::query()
            ->when($this->isTeacher, fn ($q) => $q->where('active_status', true))
            ->when($this->search !== '', function ($query) {
                $query->where(function ($q) {
                    $q->where('course_name', 'like', "%{$this->search}%")
                        ->orWhere('category', 'like', "%{$this->search}%")
                        ->orWhere('course_language', 'like', "%{$this->search}%")
                        ->orWhere('time_period', 'like', "%{$this->search}%");
                });
            })
            ->when($this->categoryFilter !== '', fn ($q) => $q->where('category', $this->categoryFilter))
            ->when(! $this->isTeacher && $this->statusFilter !== '', fn ($q) => $q->where('active_status', $this->statusFilter === '1'))
            ->orderByDesc('course_id')
            ->paginate(10);
    }

    public function openCreate(): void
    {
        abort_unless($this->canManageCourses, 403);
        $this->resetForm();
        $this->showFormModal = true;
    }

    public function openEdit(int $id): void
    {
        abort_unless($this->canManageCourses, 403);
        $course = Course::findOrFail($id);

        $this->editingId = $course->course_id;
        $this->category = $course->category ?: 'Kids';
        $this->course_language = $course->course_language;
        $this->course_name = $course->course_name;
        $this->course_description = (string) ($course->course_description ?? '');
        $this->time_period = $course->time_period;
        $this->active_status = (bool) $course->active_status;

        $this->resetValidation();
        $this->showFormModal = true;
    }

    public function save(): void
    {
        abort_unless($this->canManageCourses, 403);
        $validated = $this->validate([
            'category' => ['required', Rule::in(Course::CATEGORIES)],
            'course_language' => ['required', 'string', 'max:100'],
            'course_name' => ['required', 'string', 'max:255'],
            'course_description' => ['nullable', 'string'],
            'time_period' => ['required', 'string', 'max:100'],
            'active_status' => ['boolean'],
        ]);

        if ($this->editingId) {
            Course::findOrFail($this->editingId)->update($validated);
            Flux::toast(variant: 'success', text: __('Course updated.'));
        } else {
            Course::create($validated);
            Flux::toast(variant: 'success', text: __('Course created.'));
        }

        $this->showFormModal = false;
        $this->resetForm();
    }

    public function confirmDelete(int $id): void
    {
        abort_unless($this->canManageCourses, 403);
        $this->deletingId = $id;
        $this->showDeleteModal = true;
    }

    public function delete(): void
    {
        abort_unless($this->canManageCourses, 403);
        if ($this->deletingId) {
            Course::findOrFail($this->deletingId)->delete();
            Flux::toast(variant: 'success', text: __('Course deleted.'));
        }

        $this->deletingId = null;
        $this->showDeleteModal = false;
    }

    private function resetForm(): void
    {
        $this->editingId = null;
        $this->category = 'Kids';
        $this->course_language = '';
        $this->course_name = '';
        $this->course_description = '';
        $this->time_period = '';
        $this->active_status = true;
        $this->resetValidation();
    }
}; ?>

<div class="space-y-6">
    <!-- Page Header Card -->
    <div class="relative overflow-hidden rounded-2xl border border-zinc-200/90 bg-white/95 p-6 shadow-sm dark:border-zinc-800 dark:bg-zinc-900/95">
        <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-indigo-500 to-sky-500"></div>
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <flux:heading size="xl">{{ __('Courses') }}</flux:heading>
                <flux:text class="mt-1">
                    {{ $this->canManageCourses
                        ? __('Manage available courses, languages, duration, and active status.')
                        : __('View available courses, languages, and duration.') }}
                </flux:text>
            </div>

            @if ($this->canManageCourses)
                <flux:button variant="primary" icon="plus" wire:click="openCreate">
                    {{ __('Add Course') }}
                </flux:button>
            @endif
        </div>
    </div>

    <!-- Search & Filter Bar -->
    <div class="flex flex-col gap-3 rounded-2xl border border-zinc-200/90 bg-white/95 p-4 shadow-sm sm:flex-row sm:items-center dark:border-zinc-800 dark:bg-zinc-900/95">
        <div class="flex-1">
            <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" :placeholder="__('Search by course name, category, language, or time period...')" />
        </div>
        <div class="w-full sm:w-44">
            <flux:select wire:model.live="categoryFilter">
                <option value="">{{ __('All Categories') }}</option>
                @foreach (Course::CATEGORIES as $cat)
                    <option value="{{ $cat }}">{{ $cat }}</option>
                @endforeach
            </flux:select>
        </div>
        @if (! $this->isTeacher)
            <div class="w-full sm:w-44">
                <flux:select wire:model.live="statusFilter">
                    <option value="">{{ __('All Statuses') }}</option>
                    <option value="1">{{ __('Active') }}</option>
                    <option value="0">{{ __('Inactive') }}</option>
                </flux:select>
            </div>
        @endif
    </div>

    <!-- Table Card -->
    <div class="overflow-hidden rounded-2xl border border-zinc-200/90 bg-white/95 shadow-lg shadow-zinc-900/5 dark:border-zinc-800 dark:bg-zinc-900/95">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-zinc-200 text-sm dark:divide-zinc-700">
                <thead class="bg-zinc-50 dark:bg-zinc-800/60">
                    <tr class="text-left text-xs font-medium tracking-wider text-zinc-500 uppercase dark:text-zinc-400">
                        <th class="px-4 py-3">{{ __('ID') }}</th>
                        <th class="px-4 py-3">{{ __('Category') }}</th>
                        <th class="px-4 py-3">{{ __('Course Name') }}</th>
                        <th class="px-4 py-3">{{ __('Language') }}</th>
                        <th class="px-4 py-3">{{ __('Time Period') }}</th>
                        <th class="px-4 py-3">{{ __('Status') }}</th>
                        @if ($this->canManageCourses)
                            <th class="px-4 py-3 text-right">{{ __('Actions') }}</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                    @forelse ($this->courses as $course)
                        <tr wire:key="course-{{ $course->course_id }}" class="hover:bg-zinc-50/70 dark:hover:bg-zinc-800/40">
                            <td class="px-4 py-3 font-mono text-xs text-zinc-500">{{ ($this->courses->firstItem() ?? 1) + $loop->index }}</td>
                            <td class="px-4 py-3">
                                <span @class([
                                    'inline-flex items-center rounded-md px-2 py-0.5 text-xs font-medium',
                                    'bg-sky-50 text-sky-700 dark:bg-sky-500/15 dark:text-sky-300' => $course->category === 'Kids',
                                    'bg-indigo-50 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300' => $course->category === 'Adults',
                                    'bg-amber-50 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300' => $course->category === 'Teachers',
                                ])>
                                    {{ $course->category }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-medium text-zinc-900 dark:text-white">{{ $course->course_name }}</div>
                                @if ($course->course_description)
                                    <div class="max-w-md truncate text-xs text-zinc-500 dark:text-zinc-400">{{ $course->course_description }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-zinc-700 dark:text-zinc-300">{{ $course->course_language }}</td>
                            <td class="px-4 py-3 text-zinc-700 dark:text-zinc-300">{{ $course->time_period }}</td>
                            <td class="px-4 py-3">
                                @if ($course->active_status)
                                    <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300">{{ __('Active') }}</span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-zinc-100 px-2.5 py-0.5 text-xs font-medium text-zinc-600 dark:bg-zinc-800 dark:text-zinc-400">{{ __('Inactive') }}</span>
                                @endif
                            </td>
                            @if ($this->canManageCourses)
                                <td class="px-4 py-3 text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        <flux:button size="sm" variant="ghost" wire:click="openEdit({{ $course->course_id }})">{{ __('Edit') }}</flux:button>
                                        <flux:button size="sm" variant="danger" wire:click="confirmDelete({{ $course->course_id }})">{{ __('Delete') }}</flux:button>
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $this->canManageCourses ? 7 : 6 }}" class="px-6 py-14 text-center">
                                <div class="mx-auto flex max-w-sm flex-col items-center">
                                    <span class="flex size-12 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-400">
                                        <flux:icon name="book-open" class="size-6" />
                                    </span>
                                    <p class="mt-3 text-sm font-semibold text-zinc-900 dark:text-white">{{ __('No courses yet') }}</p>
                                    <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">{{ $this->canManageCourses ? __('Create your first course to assign teachers and enroll students.') : __('No courses available yet.') }}</p>
                                    @if ($this->canManageCourses)
                                        <flux:button variant="primary" size="sm" icon="plus" class="mt-4" wire:click="openCreate">
                                            {{ __('Add Course') }}
                                        </flux:button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($this->courses->hasPages())
            <div class="border-t border-zinc-200 px-4 py-3 dark:border-zinc-800">
                {{ $this->courses->links() }}
            </div>
        @endif
    </div>

    @if ($this->canManageCourses)
        <flux:modal wire:model="showFormModal" class="w-full max-w-3xl">
        <form wire:submit="save" class="space-y-4">
            <flux:heading size="lg">{{ $editingId ? __('Edit Course') : __('Add Course') }}</flux:heading>

            <flux:select wire:model="category" :label="__('Category')" required>
                @foreach (Course::CATEGORIES as $cat)
                    <option value="{{ $cat }}">{{ $cat }}</option>
                @endforeach
            </flux:select>

            <flux:input wire:model="course_name" :label="__('Course Name')" placeholder="e.g. Spoken English Mastery" required />

            <div class="grid gap-4 sm:grid-cols-2">
                <flux:input wire:model="course_language" :label="__('Course Language')" placeholder="e.g. English" required />
                <flux:input wire:model="time_period" :label="__('Time Period')" placeholder="e.g. 12 Weeks" required />
            </div>

            <flux:textarea wire:model="course_description" :label="__('Course Description')" rows="3" />

            <flux:checkbox wire:model="active_status" :label="__('Active Status')" />

            <div class="flex justify-end gap-2 pt-2">
                <flux:button variant="ghost" type="button" wire:click="$set('showFormModal', false)">{{ __('Cancel') }}</flux:button>
                <flux:button variant="primary" type="submit">{{ $editingId ? __('Update') : __('Create') }}</flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal wire:model="showDeleteModal" class="max-w-sm">
        <div class="space-y-4">
            <flux:heading size="lg">{{ __('Delete Course?') }}</flux:heading>
            <flux:text>{{ __('This will permanently remove the course.') }}</flux:text>
            <div class="flex justify-end gap-2">
                <flux:button variant="ghost" wire:click="$set('showDeleteModal', false)">{{ __('Cancel') }}</flux:button>
                <flux:button variant="danger" wire:click="delete">{{ __('Delete') }}</flux:button>
            </div>
        </div>
    </flux:modal>
    @endif
</div>
