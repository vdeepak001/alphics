<?php

use App\Models\AdminUser;
use App\Models\CourseAssigned;
use App\Models\Student;
use Flux\Flux;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Teacher Panel')] class extends Component {
    use WithPagination;

    public string $search = '';
    public string $statusFilter = '';
    public string $typeFilter = '';

    public bool $showCompleteModal = false;
    public ?int $editingAssignmentId = null;

    public string $student_display = '';
    public string $course_display = '';
    public string $start_date = '';
    public string $end_date = '';
    public string $feedbacks = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedTypeFilter(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function canEdit(): bool
    {
        return auth()->user()?->canEditTeacherPanel() ?? false;
    }

    #[Computed]
    public function assignments()
    {
        $user = auth()->user();
        $isTeacher = $user?->isTeacher() ?? false;
        $teacherAdminId = $isTeacher
            ? AdminUser::query()->where('email', $user->email)->value('admin_user_id')
            : null;

        return CourseAssigned::query()
            ->with(['student', 'teacher', 'course'])
            ->when($isTeacher, function ($query) use ($user, $teacherAdminId) {
                $query->where(function ($q) use ($user, $teacherAdminId) {
                    $q->where('teacher_name', $user->name);
                    if ($teacherAdminId) {
                        $q->orWhere('teacher_id', $teacherAdminId);
                    }
                });
            })
            ->when($this->statusFilter === 'ongoing', fn ($q) => $q->whereNull('end_date'))
            ->when($this->statusFilter === 'completed', fn ($q) => $q->whereNotNull('end_date'))
            ->when($this->typeFilter !== '', function ($q) {
                $q->whereHas('student', fn ($sq) => $sq->where('student_type', $this->typeFilter));
            })
            ->when($this->search !== '', function ($q) {
                $q->where(function ($inner) {
                    $inner->where('course_name', 'like', "%{$this->search}%")
                        ->orWhere('teacher_name', 'like', "%{$this->search}%")
                        ->orWhere('feedbacks', 'like', "%{$this->search}%")
                        ->orWhereHas('student', function ($sq) {
                            $sq->where('student_name', 'like', "%{$this->search}%")
                                ->orWhere('student_number', 'like', "%{$this->search}%")
                                ->orWhere('student_phone_no', 'like', "%{$this->search}%");
                        });
                });
            })
            ->orderByDesc('course_assigned_id')
            ->paginate(10);
    }

    public function openCompleteModal(int $assignmentId): void
    {
        abort_unless(auth()->user()?->canEditTeacherPanel(), 403);

        $assignment = CourseAssigned::with('student')->findOrFail($assignmentId);

        if (auth()->user()?->isTeacher()) {
            $teacherAdminId = AdminUser::query()->where('email', auth()->user()->email)->value('admin_user_id');
            abort_unless(
                $assignment->teacher_name === auth()->user()->name
                || ($teacherAdminId && $assignment->teacher_id === $teacherAdminId),
                403
            );
        }

        $this->editingAssignmentId = $assignment->course_assigned_id;
        $this->student_display = ($assignment->student?->student_name ?: $assignment->student?->student_phone_no ?: '—')
            .' ('.($assignment->student?->student_number ?: '—').')';
        $this->course_display = $assignment->course_name;
        $this->start_date = $assignment->start_date?->toDateString() ?? '';
        $this->end_date = $assignment->end_date?->toDateString() ?? now()->toDateString();
        $this->feedbacks = (string) ($assignment->feedbacks ?? '');

        $this->resetValidation();
        $this->showCompleteModal = true;
    }

    public function saveCompletion(): void
    {
        abort_unless(auth()->user()?->canEditTeacherPanel(), 403);

        $assignment = CourseAssigned::findOrFail($this->editingAssignmentId);

        if (auth()->user()?->isTeacher()) {
            $teacherAdminId = AdminUser::query()->where('email', auth()->user()->email)->value('admin_user_id');
            abort_unless(
                $assignment->teacher_name === auth()->user()->name
                || ($teacherAdminId && $assignment->teacher_id === $teacherAdminId),
                403
            );
        }

        $validated = $this->validate([
            'start_date' => ['nullable', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'feedbacks' => ['nullable', 'string', 'max:2000'],
        ]);

        $assignment->update([
            'start_date' => $validated['start_date'] ?: null,
            'end_date' => $validated['end_date'],
            'feedbacks' => $validated['feedbacks'] ?: null,
        ]);

        if ($assignment->student && $assignment->student->course_studying === $assignment->course_name) {
            $assignment->student->update([
                'end_date' => $validated['end_date'],
            ]);
        }

        $this->showCompleteModal = false;
        $this->resetModal();
        Flux::toast(variant: 'success', text: __('Course completion and feedback saved.'));
    }

    private function resetModal(): void
    {
        $this->editingAssignmentId = null;
        $this->student_display = '';
        $this->course_display = '';
        $this->start_date = '';
        $this->end_date = '';
        $this->feedbacks = '';
        $this->resetValidation();
    }
}; ?>

<div class="space-y-6">
    <!-- Page Header Card -->
    <div class="relative overflow-hidden rounded-2xl border border-zinc-200/90 bg-white/95 p-6 shadow-sm dark:border-zinc-800 dark:bg-zinc-900/95">
        <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-violet-500 to-indigo-500"></div>
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center rounded-md bg-violet-50 px-2.5 py-0.5 text-xs font-medium text-violet-700 dark:bg-violet-500/15 dark:text-violet-300">
                        {{ __('Operations • Course Tracking') }}
                    </span>
                    @if (! $this->canEdit)
                        <span class="inline-flex items-center rounded-md bg-amber-50 px-2.5 py-0.5 text-xs font-medium text-amber-700 dark:bg-amber-500/15 dark:text-amber-300">
                            {{ __('View Only') }}
                        </span>
                    @endif
                </div>
                <flux:heading size="xl" class="mt-2">{{ __('Teacher Panel') }}</flux:heading>
                <flux:text class="mt-1">
                    {{ $this->canEdit
                        ? __('Track assigned student courses, start/end dates, and submit completion feedbacks.')
                        : __('View assigned student courses, teacher progress, completion dates, and feedbacks.') }}
                </flux:text>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="grid gap-3 rounded-2xl border border-zinc-200/90 bg-white/95 p-4 shadow-sm sm:grid-cols-4 dark:border-zinc-800 dark:bg-zinc-900/95">
        <div class="sm:col-span-2">
            <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" :placeholder="__('Search student, course, teacher, or feedback...')" />
        </div>
        <flux:select wire:model.live="typeFilter">
            <option value="">{{ __('All Student Types') }}</option>
            @foreach (Student::TYPES as $key => $label)
                <option value="{{ $key }}">{{ $label }}</option>
            @endforeach
        </flux:select>
        <flux:select wire:model.live="statusFilter">
            <option value="">{{ __('All Statuses') }}</option>
            <option value="ongoing">{{ __('Ongoing') }}</option>
            <option value="completed">{{ __('Completed') }}</option>
        </flux:select>
    </div>

    <!-- Course Assigned Table -->
    <div class="overflow-hidden rounded-2xl border border-zinc-200/90 bg-white/95 shadow-lg shadow-zinc-900/5 dark:border-zinc-800 dark:bg-zinc-900/95">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-zinc-200 text-sm dark:divide-zinc-700">
                <thead class="bg-zinc-50 dark:bg-zinc-800/60">
                    <tr class="text-left text-xs font-medium tracking-wider text-zinc-500 uppercase dark:text-zinc-400">
                        <th class="px-4 py-3">{{ __('Student') }}</th>
                        <th class="px-4 py-3">{{ __('Type') }}</th>
                        <th class="px-4 py-3">{{ __('Course Assigned') }}</th>
                        <th class="px-4 py-3">{{ __('Teacher') }}</th>
                        <th class="px-4 py-3">{{ __('Start Date') }}</th>
                        <th class="px-4 py-3">{{ __('End Date') }}</th>
                        <th class="px-4 py-3">{{ __('Feedbacks') }}</th>
                        @if ($this->canEdit)
                            <th class="px-4 py-3 text-right">{{ __('Action') }}</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                    @forelse ($this->assignments as $assignment)
                        <tr wire:key="assignment-{{ $assignment->course_assigned_id }}" class="hover:bg-zinc-50/70 dark:hover:bg-zinc-800/40">
                            <td class="px-4 py-3">
                                <div class="font-medium text-zinc-900 dark:text-white">
                                    {{ $assignment->student?->student_name ?: '—' }}
                                </div>
                                <div class="font-mono text-xs text-zinc-500 dark:text-zinc-400">
                                    {{ $assignment->student?->student_number ?: '—' }}
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                @php($sType = $assignment->student?->student_type ?? 'online')
                                <span @class([
                                    'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold',
                                    'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300' => $sType === 'online',
                                    'bg-amber-50 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300' => $sType === 'offline',
                                ])>
                                    {{ Student::TYPES[$sType] ?? ucfirst($sType) }}
                                </span>
                            </td>
                            <td class="px-4 py-3 font-medium text-zinc-800 dark:text-zinc-200">
                                {{ $assignment->course_name }}
                            </td>
                            <td class="px-4 py-3 text-zinc-700 dark:text-zinc-300">
                                {{ $assignment->teacher_name ?: ($assignment->teacher?->name ?: '—') }}
                            </td>
                            <td class="px-4 py-3 text-xs text-zinc-600 dark:text-zinc-400">
                                {{ $assignment->start_date?->format('d/m/Y') ?: '—' }}
                            </td>
                            <td class="px-4 py-3 text-xs">
                                @if ($assignment->end_date)
                                    <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 font-medium text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300">
                                        {{ $assignment->end_date->format('d/m/Y') }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-sky-50 px-2.5 py-0.5 font-medium text-sky-700 dark:bg-sky-500/15 dark:text-sky-300">
                                        {{ __('Ongoing') }}
                                    </span>
                                @endif
                            </td>
                            <td class="max-w-xs px-4 py-3 text-xs text-zinc-600 dark:text-zinc-300">
                                {{ $assignment->feedbacks ?: '—' }}
                            </td>
                            @if ($this->canEdit)
                                <td class="px-4 py-3 text-right">
                                    <flux:button size="sm" variant="primary" wire:click="openCompleteModal({{ $assignment->course_assigned_id }})">
                                        {{ $assignment->end_date ? __('Update') : __('Complete Course') }}
                                    </flux:button>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $this->canEdit ? 8 : 7 }}" class="px-6 py-14 text-center">
                                <p class="text-sm font-semibold text-zinc-900 dark:text-white">{{ __('No course assignments found') }}</p>
                                <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">{{ __('Assigned courses will appear here when leads are booked or students are enrolled.') }}</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($this->assignments->hasPages())
            <div class="border-t border-zinc-200 px-4 py-3 dark:border-zinc-800">
                {{ $this->assignments->links() }}
            </div>
        @endif
    </div>

    @if ($this->canEdit)
        <flux:modal wire:model="showCompleteModal" class="w-full max-w-lg">
            <form wire:submit="saveCompletion" class="space-y-4">
                <flux:heading size="lg">{{ __('Complete Course & Add Feedback') }}</flux:heading>

                <div class="grid gap-3 rounded-xl border border-zinc-200 bg-zinc-50 p-3 text-sm dark:border-zinc-800 dark:bg-zinc-900/60">
                    <div>
                        <span class="text-xs text-zinc-500">{{ __('Student') }}</span>
                        <p class="font-medium text-zinc-900 dark:text-white">{{ $student_display }}</p>
                    </div>
                    <div>
                        <span class="text-xs text-zinc-500">{{ __('Course') }}</span>
                        <p class="font-medium text-zinc-900 dark:text-white">{{ $course_display }}</p>
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:input wire:model="start_date" type="date" :label="__('Start Date')" />
                    <flux:input wire:model="end_date" type="date" :label="__('End Date')" required />
                </div>

                <flux:textarea wire:model="feedbacks" :label="__('Feedbacks')" rows="4" placeholder="{{ __('Enter student progress or course completion feedback...') }}" />

                <div class="flex justify-end gap-2 pt-2">
                    <flux:button variant="ghost" type="button" wire:click="$set('showCompleteModal', false)">{{ __('Cancel') }}</flux:button>
                    <flux:button variant="primary" type="submit">{{ __('Save Completion') }}</flux:button>
                </div>
            </form>
        </flux:modal>
    @endif
</div>
