<?php

use App\Models\AdminUser;
use App\Models\Course;
use App\Models\Lead;
use Flux\Flux;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Lead Details')] class extends Component {
    public int $leadId;
    public string $lead_number = '';
    public string $lead_date = '';
    public string $student_phone_no = '';
    public string $student_name = '';
    public string $student_class = '';
    public string $student_school = '';
    public string $contact_person = '';
    public string $category = '';
    public string $course_interested = '';
    public array $selected_courses = [];
    public string $email_id = '';
    public string $lead_from = '';
    public string $status = 'open';
    public string $call_later_comment = '';
    public string $call_later_date = '';
    public string $not_interested_reason = '';
    public string $demo_datetime = '';
    public array $class_days = [];
    public string $class_from_time = '';
    public string $class_to_time = '';
    public string $demo_teacher_name = '';
    public string $booked_by_name = '';
    public string $demo_taken_at_display = '';

    public function mount(int $lead): void
    {
        abort_unless(auth()->user()?->canManageLeads(), 403);

        $record = Lead::findOrFail($lead);
        abort_unless($record->isAccessibleBy(auth()->user()), 403);

        $this->leadId = $record->lead_id;
        $this->lead_number = $record->lead_number;
        $this->lead_date = $record->lead_date?->toDateString() ?? '';
        $this->student_phone_no = $record->student_phone_no;
        $this->student_name = (string) ($record->student_name ?? '');
        $this->student_class = (string) ($record->student_class ?? '');
        $this->student_school = (string) ($record->student_school ?? '');
        $this->contact_person = (string) ($record->contact_person ?? '');
        $this->category = (string) ($record->category ?? '');
        $this->course_interested = (string) ($record->course_interested ?? '');
        $this->selected_courses = $this->course_interested !== '' ? array_values(array_filter(array_map('trim', explode(',', $this->course_interested)))) : [];
        $this->email_id = (string) ($record->email_id ?? '');
        $this->lead_from = (string) ($record->lead_from ?? '');
        $requestedStatus = request()->string('status')->toString();
        $this->status = array_key_exists($requestedStatus, Lead::STATUSES) ? $requestedStatus : $record->status;
        $this->call_later_comment = (string) ($record->call_later_comment ?? '');
        $this->call_later_date = $record->call_later_date?->toDateString() ?? '';
        $this->not_interested_reason = (string) ($record->not_interested_reason ?? '');
        $this->demo_datetime = $record->demo_datetime?->format('Y-m-d\TH:i') ?? '';
        $this->class_days = $record->class_days ?? [];
        $this->class_from_time = $record->class_from_time ? substr((string) $record->class_from_time, 0, 5) : '';
        $this->class_to_time = $record->class_to_time ? substr((string) $record->class_to_time, 0, 5) : '';
        $this->demo_teacher_name = (string) ($record->demo_teacher_name ?? '');
        $this->booked_by_name = (string) ($record->booked_by_name ?? '');
        $this->demo_taken_at_display = $record->demo_taken_at?->format('d/m/Y, h:i A') ?? '';
    }

    public function updatedCategory(): void
    {
        $this->course_interested = '';
        $this->selected_courses = [];
    }

    #[Computed]
    public function availableCourses()
    {
        return Course::query()
            ->where('active_status', true)
            ->when($this->category !== '', fn($q) => $q->where('category', $this->category))
            ->orderBy('course_name')
            ->get();
    }

    #[Computed]
    public function availableTeachers()
    {
        return AdminUser::query()->where('role', 'teacher')->where('active_status', true)->orderBy('name')->get();
    }

    #[Computed]
    public function availableSalesUsers()
    {
        return AdminUser::query()->where('role', 'sales')->where('active_status', true)->orderBy('name')->get();
    }

    public function save(): void
    {
        $validated = $this->validate([
            'lead_date' => ['nullable', 'date'],
            'student_phone_no' => ['required', 'string', 'regex:/^[0-9+\-\s()]{7,20}$/'],
            'student_name' => ['nullable', 'string', 'max:255'],
            'student_class' => ['nullable', 'string', 'max:100'],
            'student_school' => ['nullable', 'string', 'max:255'],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:100'],
            'course_interested' => ['nullable', 'string', 'max:255'],
            'selected_courses' => ['array'],
            'email_id' => ['nullable', 'string', 'max:255'],
            'lead_from' => ['nullable', 'string', 'max:100'],
            'status' => ['required', Rule::in(array_keys(Lead::STATUSES))],
            'call_later_comment' => ['nullable', 'string'],
            'call_later_date' => ['nullable', 'date'],
            'not_interested_reason' => ['nullable', 'string'],
            'demo_datetime' => ['nullable', 'date'],
            'class_days' => ['array'],
            'class_from_time' => ['nullable', 'string', 'max:20'],
            'class_to_time' => ['nullable', 'string', 'max:20'],
            'demo_teacher_name' => ['nullable', 'string', 'max:255'],
            'booked_by_name' => ['nullable', 'string', 'max:255'],
        ]);

        $validated['lead_date'] = $validated['lead_date'] ?: now()->toDateString();
        $validated['student_name'] = $validated['student_name'] ?? '';
        $validated['category'] = $validated['category'] ?: null;
        if ($validated['status'] === 'booked') {
            $validated['course_interested'] = !empty($this->selected_courses) ? implode(', ', $this->selected_courses) : ($validated['course_interested'] ?: null);
        }
        unset($validated['selected_courses']);
        $validated['lead_from'] = $validated['lead_from'] ?: null;
        $validated['call_later_comment'] = $validated['call_later_comment'] ?: null;
        $validated['call_later_date'] = $validated['call_later_date'] ?: null;
        $validated['not_interested_reason'] = $validated['not_interested_reason'] ?: null;
        $validated['demo_datetime'] = $validated['demo_datetime'] ?: null;
        $validated['class_days'] = $validated['class_days'] ?: null;
        $validated['class_from_time'] = $validated['class_from_time'] ?: null;
        $validated['class_to_time'] = $validated['class_to_time'] ?: null;
        $validated['demo_teacher_name'] = $validated['demo_teacher_name'] ?: null;
        $validated['booked_by_name'] = $validated['booked_by_name'] ?: null;

        $lead = Lead::findOrFail($this->leadId);
        abort_unless($lead->isAccessibleBy(auth()->user()), 403);
        if ($validated['status'] === 'booked' && ! $validated['booked_by_name']) {
            $validated['booked_by_name'] = $lead->booked_by_name ?: auth()->user()?->name;
        }
        if (auth()->user()?->isSales()) {
            $validated['sales_person_name'] = $validated['status'] === 'open'
                ? null
                : ($lead->sales_person_name ?: auth()->user()->name);
        }
        $lead->update($validated);
        $lead->syncBookedStudentAndCourses();

        Flux::toast(variant: 'success', text: __('Lead details updated.'));
    }
}; ?>

<div class="space-y-6">
    <!-- Header -->
    <div
        class="relative overflow-hidden rounded-2xl border border-zinc-200/90 bg-white/95 p-6 shadow-sm dark:border-zinc-800 dark:bg-zinc-900/95">
        <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-emerald-500 to-teal-500"></div>
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="flex items-center gap-2">
                    <span
                        class="inline-flex items-center rounded-md bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300">
                        {{ __('Lead Details') }}
                    </span>
                    <span class="font-mono text-xs font-semibold text-zinc-500">
                        {{ str_replace('LD-', 'AP', $lead_number) }}{{ $lead_date ? '-' . \Illuminate\Support\Carbon::parse($lead_date)->format('d/m/Y') : '' }}
                    </span>
                </div>
                <flux:heading size="xl" class="mt-2">{{ $student_name ?: $student_phone_no }}</flux:heading>
                <div class="mt-2">
                    <x-phone-actions :number="$student_phone_no" />
                </div>
                <flux:text class="mt-1">
                    @if ($course_interested)
                        {{ $course_interested }}
                    @endif
                    @if ($demo_teacher_name)
                        @if ($course_interested)
                            &bull;
                        @endif
                        <strong class="font-semibold text-zinc-900 dark:text-white">
                            {{ __('Demo by') }} {{ $demo_teacher_name }}
                            @if ($demo_taken_at_display)
                                ({{ __('Accepted on :date', ['date' => $demo_taken_at_display]) }})
                            @endif
                        </strong>
                    @endif
                </flux:text>
            </div>

            <flux:button variant="outline" icon="arrow-left" :href="route('leads.index')" wire:navigate>
                {{ __('Back to Leads') }}
            </flux:button>
        </div>
    </div>

    <form wire:submit="save"
        class="space-y-6 rounded-2xl border border-zinc-200/90 bg-white/95 p-6 shadow-lg shadow-zinc-900/5 dark:border-zinc-800 dark:bg-zinc-900/95">
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <flux:input wire:model="student_name" :label="__('Student Name')" />
            <flux:field>
                <flux:label>{{ __('Student Phone No') }} <span class="text-red-500">*</span></flux:label>
                <flux:input wire:model="student_phone_no" required />
                <flux:error name="student_phone_no" />
            </flux:field>
            <flux:input wire:model="student_class" :label="__('Student Class')" />
        </div>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <flux:input wire:model="contact_person" :label="__('Contact Person')" />
            <flux:input wire:model="student_school" :label="__('Student School')" />
            <flux:input wire:model="email_id" type="email" :label="__('Email ID')" />
        </div>

        @if ($status !== 'booked')
            <div class="grid gap-4 sm:grid-cols-2">
                <flux:select wire:model.live="category" :label="__('Category')">
                    <option value="">{{ __('All Categories') }}</option>
                    @foreach (Course::CATEGORIES as $cat)
                        <option value="{{ $cat }}">{{ $cat }}</option>
                    @endforeach
                </flux:select>

                <flux:select wire:model="course_interested" :label="__('Course Interested')">
                    <option value="">
                        {{ $this->availableCourses->isNotEmpty() ? __('Select a course') : __('No course available') }}
                    </option>
                    @foreach ($this->availableCourses as $course)
                        <option value="{{ $course->course_name }}">{{ $course->course_name }}</option>
                    @endforeach
                </flux:select>
            </div>
        @endif

        <div @class([
            'grid gap-4 sm:grid-cols-2',
            'lg:grid-cols-3' => $status === 'booked',
        ])>
            <flux:select wire:model="lead_from" :label="__('Lead From')">
                <option value="">{{ __('Select lead source') }}</option>
                @foreach (Lead::LEAD_SOURCES as $source)
                    <option value="{{ $source }}">{{ $source }}</option>
                @endforeach
            </flux:select>

            <flux:select wire:model.live="status" :label="__('Status')">
                @foreach (Lead::STATUSES as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </flux:select>

            @if ($status === 'booked')
                <div
                    class="rounded-xl border border-[#6cbde0] bg-[#8aceec] p-3 dark:border-sky-500/40 dark:bg-sky-500/20">
                    <flux:select wire:model="demo_teacher_name" :label="__('Assign Teacher')">
                        <option value="">{{ __('Select a teacher') }}</option>
                        @foreach ($this->availableTeachers as $teacher)
                            <option value="{{ $teacher->name }}">{{ $teacher->name }}</option>
                        @endforeach
                    </flux:select>
                </div>

                <flux:select wire:model="booked_by_name" :label="__('Booked By (Sales)')">
                    <option value="">{{ __('Select sales user') }}</option>
                    @foreach ($this->availableSalesUsers as $salesUser)
                        <option value="{{ $salesUser->name }}">{{ $salesUser->name }}</option>
                    @endforeach
                </flux:select>
            @endif
        </div>

        @if ($status === 'call_later')
            <div
                class="space-y-4 rounded-xl border border-amber-200 bg-amber-50/50 p-4 dark:border-amber-500/30 dark:bg-amber-500/10">
                <p class="text-xs font-semibold tracking-wider text-amber-700 uppercase dark:text-amber-300">
                    {{ __('Call Later Details') }}</p>
                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:input wire:model="call_later_date" type="date" :label="__('Date to Call')" />
                    <flux:textarea wire:model="call_later_comment" :label="__('Comment')" rows="2" />
                </div>
            </div>
        @elseif ($status === 'not_interested')
            <div
                class="space-y-3 rounded-xl border border-zinc-200 bg-zinc-50/70 p-4 dark:border-zinc-700 dark:bg-zinc-800/50">
                <p class="text-xs font-semibold tracking-wider text-zinc-600 uppercase dark:text-zinc-300">
                    {{ __('Not Interested Details') }}</p>
                <flux:textarea wire:model="not_interested_reason" :label="__('Reason for Not Interested')"
                    rows="2" />
            </div>
        @elseif ($status === 'no_response')
            <div
                class="space-y-3 rounded-xl border border-zinc-200 bg-zinc-50/70 p-4 dark:border-zinc-700 dark:bg-zinc-800/50">
                <p class="text-xs font-semibold tracking-wider text-zinc-600 uppercase dark:text-zinc-300">
                    {{ __('No Response Details') }}</p>
                <flux:textarea wire:model="not_interested_reason" :label="__('Reason for No Response')"
                    rows="2" />
            </div>
        @elseif (in_array($status, ['block', 'demo', 'booked']))
            <div
                class="space-y-4 rounded-xl border border-indigo-200 bg-indigo-50/40 p-5 dark:border-indigo-500/30 dark:bg-indigo-500/10">
                @if ($status === 'booked')
                    <p class="text-xs font-semibold tracking-wider text-indigo-700 uppercase dark:text-indigo-300">
                        {{ __('Booked Course') }}
                    </p>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="order-1">
                            <flux:select wire:model.live="category" :label="__('Category')">
                                <option value="">{{ __('All Categories') }}</option>
                                @foreach (Course::CATEGORIES as $cat)
                                    <option value="{{ $cat }}">{{ $cat }}</option>
                                @endforeach
                            </flux:select>
                        </div>

                        <div class="order-3 sm:order-2">
                            <flux:label>{{ __('Planned Time for Class (Days)') }}</flux:label>
                            <div class="mt-2 grid grid-cols-2 gap-2 sm:grid-cols-4">
                                @foreach (Lead::WEEKDAYS as $day)
                                    <label
                                        class="inline-flex items-center gap-1.5 rounded-lg border border-zinc-200 bg-white px-2.5 py-1.5 text-xs font-medium text-zinc-700 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200">
                                        <input type="checkbox" value="{{ $day }}" wire:model="class_days"
                                            class="rounded border-zinc-300 text-indigo-600 focus:ring-indigo-500">
                                        <span>{{ $day }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        <div class="order-2 sm:order-3">
                            <flux:label>{{ __('Course Interested') }}</flux:label>
                            <div
                                class="mt-2 max-h-36 space-y-1.5 overflow-y-auto rounded-lg border border-zinc-200 bg-white p-2.5 dark:border-zinc-700 dark:bg-zinc-900">
                                @forelse ($this->availableCourses as $course)
                                    <label class="flex items-center gap-2 text-sm text-zinc-700 dark:text-zinc-200">
                                        <input type="checkbox" value="{{ $course->course_name }}"
                                            wire:model="selected_courses"
                                            class="rounded border-zinc-300 text-indigo-600 focus:ring-indigo-500">
                                        <span>{{ $course->course_name }}</span>
                                    </label>
                                @empty
                                    <p class="text-xs text-zinc-500">{{ __('No course available') }}</p>
                                @endforelse
                            </div>
                        </div>

                        <div class="order-4 grid gap-4 sm:grid-cols-2">
                            <flux:input wire:model="class_from_time" type="time" :label="__('From Time')" />
                            <flux:input wire:model="class_to_time" type="time" :label="__('To Time')" />
                        </div>
                    </div>
                @else
                    <p class="text-xs font-semibold tracking-wider text-indigo-700 uppercase dark:text-indigo-300">
                        {{ __('Demo Teacher & Class Schedule') }}
                    </p>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <flux:select wire:model="demo_teacher_name" :label="__('Demo Teacher')">
                            <option value="">{{ __('Select a teacher') }}</option>
                            @foreach ($this->availableTeachers as $teacher)
                                <option value="{{ $teacher->name }}">{{ $teacher->name }}</option>
                            @endforeach
                        </flux:select>

                        <flux:input wire:model="demo_datetime" type="datetime-local"
                            :label="__('Date and Time of Demo')" />
                    </div>

                    <div>
                        <flux:label>{{ __('Planned Time for Class (Days)') }}</flux:label>
                        <div class="mt-2 flex flex-wrap gap-2">
                            @foreach (Lead::WEEKDAYS as $day)
                                <label
                                    class="inline-flex items-center gap-1.5 rounded-lg border border-zinc-200 bg-white px-2.5 py-1.5 text-xs font-medium text-zinc-700 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200">
                                    <input type="checkbox" value="{{ $day }}" wire:model="class_days"
                                        class="rounded border-zinc-300 text-indigo-600 focus:ring-indigo-500">
                                    <span>{{ $day }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <flux:input wire:model="class_from_time" type="time" :label="__('From Time')" />
                        <flux:input wire:model="class_to_time" type="time" :label="__('To Time')" />
                    </div>
                @endif
            </div>
        @endif

        <div class="flex justify-end gap-2 border-t border-zinc-200 pt-4 dark:border-zinc-800">
            <flux:button variant="ghost" :href="route('leads.index')" wire:navigate>{{ __('Cancel') }}</flux:button>
            <flux:button variant="primary" type="submit">{{ __('Save Changes') }}</flux:button>
        </div>
    </form>
</div>
