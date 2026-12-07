<?php

use App\Models\Lead;
use Flux\Flux;
use Livewire\Attributes\On;
use Livewire\Component;

new class extends Component {
    public bool $showModal = false;

    public ?int $leadId = null;
    public string $lead_number = '';
    public string $student_name = '';
    public string $student_phone_no = '';
    public string $student_class = '';
    public string $student_school = '';
    public string $course_interested = '';
    public string $category = '';
    public string $status = 'block';
    public string $demo_datetime_display = '';
    public array $class_days = [];
    public string $class_from_time = '';
    public string $class_to_time = '';
    public string $demo_teacher_name = '';
    public string $demo_taken_at_display = '';
    public string $demo_completed_at_display = '';
    public string $booked_at_display = '';

    #[On('open-teacher-lead-modal')]
    public function open(int $leadId): void
    {
        abort_unless(auth()->user()?->isTeacher() || auth()->user()?->isSuperAdmin(), 403);

        $lead = Lead::findOrFail($leadId);

        abort_if(
            auth()->user()?->isTeacher() && $lead->demo_teacher_name && $lead->demo_teacher_name !== auth()->user()?->name,
            403
        );

        $this->leadId = $lead->lead_id;
        $this->lead_number = $lead->lead_number;
        $this->student_name = (string) ($lead->student_name ?: $lead->student_phone_no);
        $this->student_phone_no = $lead->student_phone_no;
        $this->student_class = (string) ($lead->student_class ?? '');
        $this->student_school = (string) ($lead->student_school ?? '');
        $this->course_interested = (string) ($lead->course_interested ?? '');
        $this->category = (string) ($lead->category ?? '');
        $this->status = $lead->status;
        $this->demo_datetime_display = $lead->demo_datetime?->format('d/m/Y, h:i A') ?? '—';
        $this->class_days = $lead->class_days ?? [];
        $this->class_from_time = $lead->class_from_time ? substr((string) $lead->class_from_time, 0, 5) : '—';
        $this->class_to_time = $lead->class_to_time ? substr((string) $lead->class_to_time, 0, 5) : '—';
        $this->demo_teacher_name = (string) ($lead->demo_teacher_name ?? '');
        $this->demo_taken_at_display = $lead->demo_taken_at?->format('d/m/Y, h:i A') ?? '';
        $this->demo_completed_at_display = $lead->demo_completed_at?->format('d/m/Y, h:i A') ?? '';
        $this->booked_at_display = $lead->updated_at?->format('d/m/Y, h:i A') ?? '—';

        $this->showModal = true;
    }

    public function accept(): void
    {
        abort_unless(auth()->user()?->isTeacher() || auth()->user()?->isSuperAdmin(), 403);

        $lead = Lead::findOrFail($this->leadId);

        abort_if(
            auth()->user()?->isTeacher() && $lead->demo_teacher_name && $lead->demo_teacher_name !== auth()->user()?->name,
            403
        );

        $lead->update([
            'demo_teacher_name' => auth()->user()?->name,
            'demo_taken_at' => now(),
        ]);

        $this->showModal = false;
        Flux::toast(variant: 'success', text: __('Confirmed! You have accepted this demo.'));
        $this->redirect(route('dashboard'), navigate: true);
    }

    public function markDemoCompleted(): void
    {
        abort_unless(auth()->user()?->isTeacher() || auth()->user()?->isSuperAdmin(), 403);

        $lead = Lead::findOrFail($this->leadId);

        abort_if(
            auth()->user()?->isTeacher() && $lead->demo_teacher_name && $lead->demo_teacher_name !== auth()->user()?->name,
            403
        );

        $lead->update([
            'demo_completed_at' => now(),
        ]);

        $this->showModal = false;
        Flux::toast(variant: 'success', text: __('Demo marked as completed.'));
        $this->redirect(route('dashboard'), navigate: true);
    }
}; ?>

<div>
    <flux:modal wire:model="showModal" class="w-full max-w-4xl">
        <div class="space-y-5">
            <div class="flex items-start justify-between gap-3 border-b border-zinc-200 pb-4 dark:border-zinc-800">
                <div>
                    <flux:heading size="lg">
                        {{ __('Lead Details') }}
                        <span class="font-mono text-sm font-normal text-zinc-400">({{ $lead_number }})</span>
                    </flux:heading>
                    <flux:text class="mt-1">
                        {{ __('Review the scheduled demo and class timings below.') }}
                    </flux:text>
                </div>
                <span class="inline-flex items-center rounded-full bg-rose-50 px-2.5 py-0.5 text-xs font-semibold text-rose-700 dark:bg-rose-500/15 dark:text-rose-300">
                    {{ Lead::STATUSES[$status] ?? str($status)->replace('_', ' ')->title() }}
                </span>
            </div>

            @if ($demo_teacher_name)
                <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-emerald-200 bg-emerald-50/70 px-4 py-3 text-xs font-medium text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300">
                    <span>
                        {{ __('Demo taken by :teacher', ['teacher' => $demo_teacher_name]) }}
                        {{ $demo_taken_at_display ? '• '.$demo_taken_at_display : '' }}
                    </span>
                    @if ($demo_completed_at_display)
                        <span class="rounded-full bg-emerald-600 px-2.5 py-0.5 text-[11px] font-semibold text-white">
                            {{ __('Demo Completed') }} &bull; {{ $demo_completed_at_display }}
                        </span>
                    @endif
                </div>
            @endif

            <!-- Read-only Lead Summary -->
            <div class="grid gap-3 rounded-xl border border-zinc-200 bg-zinc-50/70 p-4 text-sm sm:grid-cols-4 dark:border-zinc-800 dark:bg-zinc-900/60">
                <div>
                    <p class="text-xs font-medium text-zinc-500 dark:text-zinc-400">{{ __('Student Name') }}</p>
                    <p class="mt-0.5 font-medium text-zinc-900 dark:text-white">{{ $student_name }}</p>
                </div>
                <div>
                    <p class="text-xs font-medium text-zinc-500 dark:text-zinc-400">{{ __('Phone No') }}</p>
                    <p class="mt-0.5 font-medium text-zinc-900 dark:text-white">{{ $student_phone_no }}</p>
                </div>
                <div>
                    <p class="text-xs font-medium text-zinc-500 dark:text-zinc-400">{{ __('Class & School') }}</p>
                    <p class="mt-0.5 font-medium text-zinc-900 dark:text-white">
                        {{ $student_class ?: '—' }} {{ $student_school ? '• '.$student_school : '' }}
                    </p>
                </div>
                <div>
                    <p class="text-xs font-medium text-zinc-500 dark:text-zinc-400">{{ __('Course Interested') }}</p>
                    <p class="mt-0.5 font-medium text-zinc-900 dark:text-white">
                        {{ $course_interested ?: '—' }} {{ $category ? '('.$category.')' : '' }}
                    </p>
                </div>
            </div>

            <!-- Read-only Demo & Class Schedule -->
            <div class="space-y-3 rounded-xl border border-rose-200 bg-rose-50/40 p-4 dark:border-rose-500/30 dark:bg-rose-500/10">
                <p class="text-xs font-semibold tracking-wider text-rose-700 uppercase dark:text-rose-300">
                    {{ $status === 'booked' ? __('Booked and Class Scheduled') : __('Demo & Planned Class Schedule') }}
                </p>

                <div class="grid gap-4 sm:grid-cols-4">
                    <div>
                        <p class="text-xs font-medium text-zinc-500 dark:text-zinc-400">
                            {{ $status === 'booked' ? __('Booked Date and Time') : __('Date and Time of Demo') }}
                        </p>
                        <p class="mt-0.5 text-sm font-semibold text-zinc-900 dark:text-white">
                            {{ $status === 'booked' ? $booked_at_display : $demo_datetime_display }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs font-medium text-zinc-500 dark:text-zinc-400">{{ __('Planned Days') }}</p>
                        <div class="mt-1.5 flex flex-wrap gap-1.5">
                            @forelse ($class_days as $day)
                                <span class="rounded-md bg-white px-2 py-0.5 text-xs font-medium text-zinc-800 ring-1 ring-zinc-200 dark:bg-zinc-900 dark:text-zinc-200 dark:ring-zinc-700">{{ $day }}</span>
                            @empty
                                <span class="text-xs text-zinc-500">—</span>
                            @endforelse
                        </div>
                    </div>

                    <div>
                        <p class="text-xs font-medium text-zinc-500 dark:text-zinc-400">{{ __('From Time') }}</p>
                        <p class="mt-0.5 text-sm font-medium text-zinc-900 dark:text-white">{{ $class_from_time }}</p>
                    </div>

                    <div>
                        <p class="text-xs font-medium text-zinc-500 dark:text-zinc-400">{{ __('To Time') }}</p>
                        <p class="mt-0.5 text-sm font-medium text-zinc-900 dark:text-white">{{ $class_to_time }}</p>
                    </div>
                </div>
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <flux:button variant="ghost" type="button" wire:click="$set('showModal', false)">{{ __('Cancel') }}</flux:button>
                @if (! $demo_teacher_name)
                    <flux:button variant="primary" type="button" wire:click="accept">{{ __('Yes, I can take') }}</flux:button>
                @elseif (! $demo_completed_at_display)
                    <flux:button variant="primary" type="button" wire:click="markDemoCompleted">{{ __('Demo Completed') }}</flux:button>
                @endif
            </div>
        </div>
    </flux:modal>
</div>
