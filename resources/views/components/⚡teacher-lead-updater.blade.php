<?php

use App\Models\Lead;
use Flux\Flux;
use Illuminate\Validation\Rule;
use Livewire\Attributes\On;
use Livewire\Component;

new class extends Component {
    public bool $showModal = false;

    public ?int $leadId = null;
    public string $lead_number = '';
    public string $student_name = '';
    public string $student_phone_no = '';
    public string $course_interested = '';
    public string $status = 'block';
    public string $call_later_comment = '';
    public string $call_later_date = '';
    public string $not_interested_reason = '';
    public string $demo_datetime = '';
    public array $class_days = [];
    public string $class_from_time = '';
    public string $class_to_time = '';

    #[On('open-teacher-lead-modal')]
    public function open(int $leadId): void
    {
        abort_unless(auth()->user()?->isTeacher() || auth()->user()?->isSuperAdmin(), 403);

        $lead = Lead::findOrFail($leadId);

        $this->leadId = $lead->lead_id;
        $this->lead_number = $lead->lead_number;
        $this->student_name = (string) ($lead->student_name ?: $lead->student_phone_no);
        $this->student_phone_no = $lead->student_phone_no;
        $this->course_interested = (string) ($lead->course_interested ?? '');
        $this->status = $lead->status;
        $this->call_later_comment = (string) ($lead->call_later_comment ?? '');
        $this->call_later_date = $lead->call_later_date?->toDateString() ?? '';
        $this->not_interested_reason = (string) ($lead->not_interested_reason ?? '');
        $this->demo_datetime = $lead->demo_datetime?->format('Y-m-d\TH:i') ?? '';
        $this->class_days = $lead->class_days ?? [];
        $this->class_from_time = $lead->class_from_time ? substr((string) $lead->class_from_time, 0, 5) : '';
        $this->class_to_time = $lead->class_to_time ? substr((string) $lead->class_to_time, 0, 5) : '';

        $this->resetValidation();
        $this->showModal = true;
    }

    public function save(): void
    {
        abort_unless(auth()->user()?->isTeacher() || auth()->user()?->isSuperAdmin(), 403);

        $validated = $this->validate([
            'status' => ['required', Rule::in(array_keys(Lead::STATUSES))],
            'call_later_comment' => ['nullable', 'string'],
            'call_later_date' => ['nullable', 'date'],
            'not_interested_reason' => ['nullable', 'string'],
            'demo_datetime' => ['nullable', 'date'],
            'class_days' => ['array'],
            'class_from_time' => ['nullable', 'string', 'max:20'],
            'class_to_time' => ['nullable', 'string', 'max:20'],
        ]);

        $validated['call_later_comment'] = $validated['call_later_comment'] ?: null;
        $validated['call_later_date'] = $validated['call_later_date'] ?: null;
        $validated['not_interested_reason'] = $validated['not_interested_reason'] ?: null;
        $validated['demo_datetime'] = $validated['demo_datetime'] ?: null;
        $validated['class_days'] = $validated['class_days'] ?: null;
        $validated['class_from_time'] = $validated['class_from_time'] ?: null;
        $validated['class_to_time'] = $validated['class_to_time'] ?: null;

        Lead::findOrFail($this->leadId)->update($validated);

        $this->showModal = false;
        Flux::toast(variant: 'success', text: __('Lead updated.'));
        $this->redirect(route('dashboard'), navigate: true);
    }
}; ?>

<div>
    <flux:modal wire:model="showModal" class="w-full max-w-2xl">
        <form wire:submit="save" class="space-y-4">
            <div>
                <flux:heading size="lg">{{ __('Update Lead') }} <span class="font-mono text-sm text-zinc-400">({{ $lead_number }})</span></flux:heading>
                <flux:text class="mt-1">
                    {{ $student_name }} &bull; {{ $student_phone_no }}
                    {{ $course_interested ? '• '.$course_interested : '' }}
                </flux:text>
            </div>

            <flux:select wire:model.live="status" :label="__('Status')" required>
                @foreach (Lead::STATUSES as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </flux:select>

            @if ($status === 'call_later')
                <div class="space-y-4 rounded-xl border border-amber-200 bg-amber-50/50 p-4 dark:border-amber-500/30 dark:bg-amber-500/10">
                    <p class="text-xs font-semibold tracking-wider text-amber-700 uppercase dark:text-amber-300">{{ __('Call Later Details') }}</p>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <flux:input wire:model="call_later_date" type="date" :label="__('Date to Call')" />
                        <flux:textarea wire:model="call_later_comment" :label="__('Comment')" rows="2" />
                    </div>
                </div>
            @elseif ($status === 'not_interested')
                <div class="space-y-3 rounded-xl border border-zinc-200 bg-zinc-50/70 p-4 dark:border-zinc-700 dark:bg-zinc-800/50">
                    <p class="text-xs font-semibold tracking-wider text-zinc-600 uppercase dark:text-zinc-300">{{ __('Not Interested Details') }}</p>
                    <flux:textarea wire:model="not_interested_reason" :label="__('Reason for Not Interested')" rows="2" />
                </div>
            @elseif ($status === 'block')
                <div class="space-y-4 rounded-xl border border-rose-200 bg-rose-50/50 p-4 dark:border-rose-500/30 dark:bg-rose-500/10">
                    <p class="text-xs font-semibold tracking-wider text-rose-700 uppercase dark:text-rose-300">{{ __('Block / Demo & Class Schedule') }}</p>

                    <flux:input wire:model="demo_datetime" type="datetime-local" :label="__('Date and Time of Demo')" />

                    <div>
                        <flux:label>{{ __('Planned Time for Class (Days)') }}</flux:label>
                        <div class="mt-2 flex flex-wrap gap-2">
                            @foreach (Lead::WEEKDAYS as $day)
                                <label class="inline-flex items-center gap-1.5 rounded-lg border border-zinc-200 bg-white px-2.5 py-1.5 text-xs font-medium text-zinc-700 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200">
                                    <input type="checkbox" value="{{ $day }}" wire:model="class_days" class="rounded border-zinc-300 text-indigo-600 focus:ring-indigo-500">
                                    <span>{{ $day }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <flux:input wire:model="class_from_time" type="time" :label="__('From Time')" />
                        <flux:input wire:model="class_to_time" type="time" :label="__('To Time')" />
                    </div>
                </div>
            @endif

            <div class="flex justify-end gap-2 pt-2">
                <flux:button variant="ghost" type="button" wire:click="$set('showModal', false)">{{ __('Cancel') }}</flux:button>
                <flux:button variant="primary" type="submit">{{ __('Update') }}</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
