<?php

use App\Models\Activity;
use App\Models\AdminUser;
use App\Models\CourseAssigned;
use App\Models\Lead;
use Flux\Flux;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

new class extends Component {
    public bool $showModal = false;

    public ?int $leadId = null;
    public ?int $studentId = null;
    public ?int $assignmentId = null;
    public string $lead_number = '';
    public string $student_name = '';
    public string $course_interested = '';
    public string $category = '';
    public array $class_days = [];
    public string $class_from_time = '';
    public string $class_to_time = '';

    public string $activity_date = '';
    public string $min_activity_date = '';
    public string $max_activity_date = '';
    public string $status = 'booked';
    public string $activity_details = '';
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
        $this->studentId = $assignment?->student_id;
        $this->assignmentId = $assignment?->course_assigned_id;
        $this->lead_number = $lead->lead_number;
        $this->student_name = (string) ($lead->student_name ?: $lead->student_phone_no);
        $this->course_interested = (string) ($lead->course_interested ?? '');
        $this->category = (string) ($lead->category ?? '');
        $this->class_days = $lead->class_days ?? [];
        $this->class_from_time = $lead->class_from_time ? substr((string) $lead->class_from_time, 0, 5) : '—';
        $this->class_to_time = $lead->class_to_time ? substr((string) $lead->class_to_time, 0, 5) : '—';

        $today = now()->toDateString();
        $bookingDate = $assignment?->start_date?->toDateString()
            ?? $lead->updated_at?->toDateString()
            ?? $today;

        $this->min_activity_date = $bookingDate > $today ? $today : $bookingDate;
        $this->max_activity_date = $today;
        $this->activity_date = $today;
        $this->status = $assignment?->end_date ? 'course_completed' : 'booked';
        $this->activity_details = '';
        $this->feedbacks = (string) ($assignment?->feedbacks ?? '');

        $this->resetValidation();
        $this->showModal = true;
    }

    #[Computed]
    public function recentActivities()
    {
        if (! $this->studentId) {
            return collect();
        }

        return Activity::query()
            ->where('student_id', $this->studentId)
            ->when($this->assignmentId, fn ($q) => $q->where('course_assigned_id', $this->assignmentId))
            ->orderByDesc('activity_date')
            ->orderByDesc('activity_id')
            ->limit(5)
            ->get();
    }

    public function save(): void
    {
        abort_unless(auth()->user()?->canEditTeacherPanel(), 403);

        $lead = Lead::findOrFail($this->leadId);

        abort_if(
            auth()->user()?->isTeacher() && $lead->demo_teacher_name && $lead->demo_teacher_name !== auth()->user()?->name,
            403
        );

        $maxDate = now()->toDateString();
        $minDate = $this->min_activity_date && $this->min_activity_date <= $maxDate
            ? $this->min_activity_date
            : $maxDate;

        $rules = [
            'activity_date' => ['required', 'date', 'after_or_equal:'.$minDate, 'before_or_equal:'.$maxDate],
            'status' => ['required', Rule::in(array_keys(Activity::STATUSES))],
            'activity_details' => [$this->status === 'booked' ? 'required' : 'nullable', 'string', 'max:2000'],
            'feedbacks' => [$this->status === 'course_completed' ? 'required' : 'nullable', 'string', 'max:2000'],
        ];

        $validated = $this->validate($rules);

        $teacherId = AdminUser::query()
            ->where('email', auth()->user()?->email)
            ->value('admin_user_id');

        if ($this->studentId) {
            Activity::create([
                'student_id' => $this->studentId,
                'course_assigned_id' => $this->assignmentId,
                'teacher_id' => $teacherId,
                'activity_date' => $validated['activity_date'],
                'activity_details' => $validated['status'] === 'course_completed'
                    ? ($validated['feedbacks'] ?: __('Course marked as completed.'))
                    : $validated['activity_details'],
                'status' => $validated['status'],
            ]);
        }

        if ($this->assignmentId && $validated['status'] === 'course_completed') {
            $assignment = CourseAssigned::findOrFail($this->assignmentId);
            $assignment->update([
                'end_date' => $validated['activity_date'],
                'feedbacks' => $validated['feedbacks'],
            ]);

            if ($assignment->student && $assignment->student->course_studying === $assignment->course_name) {
                $assignment->student->update([
                    'end_date' => $validated['activity_date'],
                ]);
            }
        }

        $this->showModal = false;
        Flux::toast(
            variant: 'success',
            text: $validated['status'] === 'course_completed'
                ? __('Course completed and feedback saved.')
                : __('Activity recorded.')
        );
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
                    &bull; {{ __('Record daily class activity or mark the course as completed with feedback.') }}
                </flux:text>
            </div>

            <!-- Green Box: From/To Time & Planned Days -->
            <div class="space-y-3 rounded-xl border border-emerald-200 bg-emerald-50/70 p-4 dark:border-emerald-500/30 dark:bg-emerald-500/15">
                <p class="text-xs font-semibold tracking-wider text-emerald-800 uppercase dark:text-emerald-300">
                    {{ __('Class Schedule') }}
                </p>

                <div class="flex flex-wrap items-start justify-between gap-6">
                    <div>
                        <p class="text-xs font-medium text-emerald-700 dark:text-emerald-300">{{ __('From Time') }}</p>
                        <p class="mt-0.5 text-sm font-semibold text-emerald-950 dark:text-white">{{ $class_from_time }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-medium text-emerald-700 dark:text-emerald-300">{{ __('To Time') }}</p>
                        <p class="mt-0.5 text-sm font-semibold text-emerald-950 dark:text-white">{{ $class_to_time }}</p>
                    </div>
                    <div>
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

            <!-- Activity Date & Status (Parallel) -->
            <div class="grid gap-4 sm:grid-cols-2">
                <flux:input
                    wire:model="activity_date"
                    type="date"
                    :min="$min_activity_date"
                    :max="$max_activity_date"
                    :label="__('Activity Date')"
                    required
                />

                <flux:select wire:model.live="status" :label="__('Status')" required>
                    @foreach (Activity::STATUSES as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </flux:select>
            </div>

            <!-- Activity Details (when Booked) or Feedbacks (when Course Completed) -->
            @if ($status === 'course_completed')
                <flux:textarea
                    wire:model="feedbacks"
                    :label="__('Feedbacks')"
                    rows="3"
                    required
                    placeholder="{{ __('Enter final course completion feedback...') }}"
                />
            @else
                <flux:textarea
                    wire:model="activity_details"
                    :label="__('Activity Details')"
                    rows="3"
                    required
                    placeholder="{{ __('Enter what was covered or recorded in this session...') }}"
                />
            @endif

            @if ($this->recentActivities->isNotEmpty())
                <div class="space-y-2 rounded-xl border border-zinc-200 bg-zinc-50/70 p-3 dark:border-zinc-800 dark:bg-zinc-900/50">
                    <p class="text-xs font-semibold tracking-wider text-zinc-500 uppercase dark:text-zinc-400">
                        {{ __('Recent Recorded Activities') }}
                    </p>
                    <div class="max-h-32 space-y-1.5 overflow-y-auto text-xs">
                        @foreach ($this->recentActivities as $act)
                            <div class="flex items-start justify-between gap-2 rounded-lg bg-white px-2.5 py-1.5 ring-1 ring-zinc-200/80 dark:bg-zinc-900 dark:ring-zinc-800">
                                <span class="text-zinc-700 dark:text-zinc-300">{{ $act->activity_details }}</span>
                                <span class="shrink-0 font-mono text-[11px] text-zinc-500">
                                    {{ $act->activity_date?->format('d/m/Y') }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="flex justify-end gap-2 pt-2">
                <flux:button variant="ghost" type="button" wire:click="$set('showModal', false)">{{ __('Cancel') }}</flux:button>
                <flux:button variant="primary" type="submit">
                    {{ $status === 'course_completed' ? __('Complete Course & Save Feedback') : __('Save Activity') }}
                </flux:button>
            </div>
        </form>
    </flux:modal>
</div>
