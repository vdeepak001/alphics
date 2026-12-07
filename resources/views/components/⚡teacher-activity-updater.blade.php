<?php

use App\Models\AdminUser;
use App\Models\CourseAssigned;
use App\Models\Lead;
use Flux\Flux;
use Livewire\Attributes\On;
use Livewire\Component;

new class extends Component {
    public bool $showModal = false;

    public ?int $leadId = null;
    public ?int $assignmentId = null;
    public string $lead_number = '';
    public string $student_name = '';
    public string $course_interested = '';
    public string $category = '';
    public array $class_days = [];
    public string $class_from_time = '';
    public string $class_to_time = '';

    public string $start_date = '';
    public string $end_date = '';
    public string $feedbacks = '';

    #[On('open-teacher-activity-modal')]
    public function open(int $leadId): void
    {
        abort_unless(auth()->user()?->canEditTeacherPanel(), 403);

        $lead = Lead::findOrFail($leadId);

        abort_if(
            auth()->user()?->isTeacher() && $lead->demo_teacher_name && $lead->demo_teacher_name !== auth()->user()?->name,
            403
        );

        $lead->syncBookedStudentAndCourses();

        $assignment = CourseAssigned::query()
            ->where('lead_id', $lead->lead_id)
            ->orderByDesc('course_assigned_id')
            ->first();

        $this->leadId = $lead->lead_id;
        $this->assignmentId = $assignment?->course_assigned_id;
        $this->lead_number = $lead->lead_number;
        $this->student_name = (string) ($lead->student_name ?: $lead->student_phone_no);
        $this->course_interested = (string) ($lead->course_interested ?? '');
        $this->category = (string) ($lead->category ?? '');
        $this->class_days = $lead->class_days ?? [];
        $this->class_from_time = $lead->class_from_time ? substr((string) $lead->class_from_time, 0, 5) : '—';
        $this->class_to_time = $lead->class_to_time ? substr((string) $lead->class_to_time, 0, 5) : '—';

        $this->start_date = $assignment?->start_date?->toDateString() ?? now()->toDateString();
        $this->end_date = $assignment?->end_date?->toDateString() ?? '';
        $this->feedbacks = (string) ($assignment?->feedbacks ?? '');

        $this->resetValidation();
        $this->showModal = true;
    }

    public function save(): void
    {
        abort_unless(auth()->user()?->canEditTeacherPanel(), 403);

        $lead = Lead::findOrFail($this->leadId);

        abort_if(
            auth()->user()?->isTeacher() && $lead->demo_teacher_name && $lead->demo_teacher_name !== auth()->user()?->name,
            403
        );

        $validated = $this->validate([
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'feedbacks' => ['nullable', 'string', 'max:2000'],
        ]);

        if ($this->assignmentId) {
            $assignment = CourseAssigned::findOrFail($this->assignmentId);
            $assignment->update([
                'start_date' => $validated['start_date'] ?: null,
                'end_date' => $validated['end_date'] ?: null,
                'feedbacks' => $validated['feedbacks'] ?: null,
            ]);

            if ($validated['end_date'] && $assignment->student && $assignment->student->course_studying === $assignment->course_name) {
                $assignment->student->update([
                    'end_date' => $validated['end_date'],
                ]);
            }
        }

        $this->showModal = false;
        Flux::toast(variant: 'success', text: __('Activity updated.'));
    }
}; ?>

<div>
    <flux:modal wire:model="showModal" class="w-full max-w-3xl">
        <form wire:submit="save" class="space-y-5">
            <!-- Top Level: Student Name - Course (Category) -->
            <div class="border-b border-zinc-200 pb-4 dark:border-zinc-800">
                <flux:heading size="lg">
                    {{ $student_name }} - {{ $course_interested ?: '—' }}{{ $category ? ' ('.$category.')' : '' }}
                </flux:heading>
                <flux:text class="mt-1">
                    <span class="font-mono text-xs text-zinc-500">{{ $lead_number }}</span>
                    &bull; {{ __('Update course activity, completion date, and feedbacks.') }}
                </flux:text>
            </div>

            <!-- Green Box: From/To Time & Planned Days -->
            <div class="space-y-3 rounded-xl border border-emerald-200 bg-emerald-50/70 p-4 dark:border-emerald-500/30 dark:bg-emerald-500/15">
                <p class="text-xs font-semibold tracking-wider text-emerald-800 uppercase dark:text-emerald-300">
                    {{ __('Class Schedule') }}
                </p>

                <div class="grid gap-4 sm:grid-cols-4">
                    <div>
                        <p class="text-xs font-medium text-emerald-700 dark:text-emerald-300">{{ __('From Time') }}</p>
                        <p class="mt-0.5 text-sm font-semibold text-emerald-950 dark:text-white">{{ $class_from_time }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-medium text-emerald-700 dark:text-emerald-300">{{ __('To Time') }}</p>
                        <p class="mt-0.5 text-sm font-semibold text-emerald-950 dark:text-white">{{ $class_to_time }}</p>
                    </div>
                    <div class="sm:col-span-2">
                        <p class="text-xs font-medium text-emerald-700 dark:text-emerald-300">{{ __('Planned Days') }}</p>
                        <div class="mt-1 flex flex-wrap gap-1.5">
                            @forelse ($class_days as $day)
                                <span class="rounded-md bg-white px-2 py-0.5 text-xs font-medium text-emerald-900 ring-1 ring-emerald-200 dark:bg-zinc-900 dark:text-emerald-200 dark:ring-emerald-700">{{ $day }}</span>
                            @empty
                                <span class="text-xs text-emerald-700 dark:text-emerald-300">—</span>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>

            <!-- Activity / Completion Fields -->
            <div class="grid gap-4 sm:grid-cols-2">
                <flux:input wire:model="start_date" type="date" :label="__('Start Date')" />
                <flux:input wire:model="end_date" type="date" :label="__('End Date (When Completing)')" />
            </div>

            <flux:textarea wire:model="feedbacks" :label="__('Feedbacks')" rows="3" placeholder="{{ __('Enter progress notes or course completion feedback...') }}" />

            <div class="flex justify-end gap-2 pt-2">
                <flux:button variant="ghost" type="button" wire:click="$set('showModal', false)">{{ __('Cancel') }}</flux:button>
                <flux:button variant="primary" type="submit">{{ __('Save Activity') }}</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
