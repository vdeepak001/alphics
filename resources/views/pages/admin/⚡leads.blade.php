<?php

use App\Models\AdminUser;
use App\Models\Course;
use App\Models\Lead;
use Barryvdh\DomPDF\Facade\Pdf;
use Flux\Flux;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Leads')] class extends Component {
    use WithPagination;

    public string $search = '';
    public string $statusFilter = '';
    public string $teacherFilter = '';
    public string $fromDate = '';
    public string $toDate = '';

    public bool $showFormModal = false;
    public bool $showDeleteModal = false;

    public ?int $editingId = null;
    public ?int $deletingId = null;

    public string $lead_number = '';
    public string $lead_date = '';
    public string $student_phone_no = '';
    public string $student_name = '';
    public string $student_class = '';
    public string $student_school = '';
    public string $contact_person = '';
    public string $category = '';
    public string $course_interested = '';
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
    public string $sales_person_name = '';
    public string $demo_taken_at_display = '';

    public function mount(): void
    {
        abort_unless(auth()->user()?->canManageLeads(), 403);

        $requestedStatus = request()->string('status')->toString();
        if ($requestedStatus !== '' && array_key_exists($requestedStatus, Lead::STATUSES)) {
            $this->statusFilter = $requestedStatus;
        }

        if (request()->boolean('create')) {
            $this->openCreate();
        } elseif (request()->integer('edit') > 0) {
            $this->openEdit(request()->integer('edit'));
        }
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedTeacherFilter(): void
    {
        $this->resetPage();
    }

    public function updatedFromDate(): void
    {
        $this->resetPage();
    }

    public function updatedToDate(): void
    {
        $this->resetPage();
    }

    public function exportPdf()
    {
        $leads = $this->filteredLeadsQuery()->orderByDesc('lead_id')->get();

        $pdf = Pdf::loadView('pdf.leads', [
            'leads' => $leads,
            'fromDate' => $this->fromDate,
            'toDate' => $this->toDate,
            'statusFilter' => $this->statusFilter,
            'teacherFilter' => $this->teacherFilter,
        ])->setPaper('a4', 'landscape');

        return response()->streamDownload(
            fn () => print($pdf->output()),
            'leads-' . now()->format('Y-m-d') . '.pdf'
        );
    }

    public function updatedCategory(): void
    {
        $this->course_interested = '';
        $this->sales_person_name = '';
    }

    #[Computed]
    public function leads()
    {
        return $this->filteredLeadsQuery()
            ->orderByDesc('lead_id')
            ->paginate(20);
    }

    private function filteredLeadsQuery()
    {
        return Lead::query()
            ->visibleToUser(auth()->user())
            ->when($this->search !== '', function ($query) {
                $query->where(function ($q) {
                    $q->where('lead_number', 'like', "%{$this->search}%")
                        ->orWhere('student_name', 'like', "%{$this->search}%")
                        ->orWhere('student_class', 'like', "%{$this->search}%")
                        ->orWhere('student_school', 'like', "%{$this->search}%")
                        ->orWhere('student_phone_no', 'like', "%{$this->search}%")
                        ->orWhere('email_id', 'like', "%{$this->search}%")
                        ->orWhere('lead_from', 'like', "%{$this->search}%");
                });
            })
            ->when($this->statusFilter !== '', fn($q) => $q->where('status', $this->statusFilter))
            ->when($this->teacherFilter !== '', fn($q) => $q->where('demo_teacher_name', $this->teacherFilter))
            ->when($this->fromDate !== '', fn($q) => $q->whereDate('lead_date', '>=', $this->fromDate))
            ->when($this->toDate !== '', fn($q) => $q->whereDate('lead_date', '<=', $this->toDate));
    }

    #[Computed]
    public function statusCounts(): array
    {
        $counts = Lead::query()->visibleToUser(auth()->user())->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status')->all();

        $result = ['all' => array_sum($counts)];
        foreach (array_keys(Lead::STATUSES) as $key) {
            $result[$key] = $counts[$key] ?? 0;
        }

        return $result;
    }

    #[Computed]
    public function availableCourses()
    {
        return Course::query()
            ->where('active_status', true)
            ->when($this->category !== '', fn ($q) => $q->where('category', $this->category))
            ->orderBy('course_name')
            ->get();
    }

    #[Computed]
    public function availableTeachers()
    {
        return AdminUser::query()
            ->where('role', 'teacher')
            ->where('active_status', true)
            ->orderBy('name')
            ->get();
    }

    #[Computed]
    public function canAssignSalesPerson(): bool
    {
        $user = auth()->user();

        return $user ? ($user->isSuperAdmin() || $user->role === 'admin') : false;
    }

    #[Computed]
    public function availableSalesPeople()
    {
        return AdminUser::query()
            ->where('role', 'sales')
            ->where('active_status', true)
            ->orderBy('name')
            ->get();
    }

    public function openCreate(): void
    {
        $this->resetForm();
        $this->lead_date = now()->toDateString();
        $this->lead_number = 'AP'.(10000 + ((int) Lead::max('lead_id') + 1));
        $this->showFormModal = true;
    }

    public function openEdit(int $id): void
    {
        $lead = Lead::findOrFail($id);
        abort_unless($lead->isAccessibleBy(auth()->user()), 403);

        $this->editingId = $lead->lead_id;
        $this->lead_number = $lead->lead_number;
        $this->lead_date = $lead->lead_date?->toDateString() ?? '';
        $this->student_phone_no = $lead->student_phone_no;
        $this->student_name = $lead->student_name;
        $this->student_class = (string) ($lead->student_class ?? '');
        $this->student_school = (string) ($lead->student_school ?? '');
        $this->contact_person = (string) ($lead->contact_person ?? '');
        $this->category = (string) ($lead->category ?? '');
        $this->course_interested = (string) ($lead->course_interested ?? '');
        $this->email_id = (string) ($lead->email_id ?? '');
        $this->lead_from = (string) ($lead->lead_from ?? '');
        $this->status = $lead->status;
        $this->call_later_comment = (string) ($lead->call_later_comment ?? '');
        $this->call_later_date = $lead->call_later_date?->toDateString() ?? '';
        $this->not_interested_reason = (string) ($lead->not_interested_reason ?? '');
        $this->demo_datetime = $lead->demo_datetime?->format('Y-m-d\TH:i') ?? '';
        $this->class_days = $lead->class_days ?? [];
        $this->class_from_time = $lead->class_from_time ? substr((string) $lead->class_from_time, 0, 5) : '';
        $this->class_to_time = $lead->class_to_time ? substr((string) $lead->class_to_time, 0, 5) : '';
        $this->demo_teacher_name = (string) ($lead->demo_teacher_name ?? '');
        $this->sales_person_name = (string) ($lead->sales_person_name ?? '');
        $this->demo_taken_at_display = $lead->demo_taken_at?->format('d/m/Y, h:i A') ?? '';

        $this->resetValidation();
        $this->showFormModal = true;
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
            'email_id' => ['nullable', 'string', 'max:255'],
            'lead_from' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string', 'max:50'],
            'call_later_comment' => ['nullable', 'string'],
            'call_later_date' => ['nullable', 'date'],
            'not_interested_reason' => ['nullable', 'string'],
            'demo_datetime' => ['nullable', 'date'],
            'class_days' => ['array'],
            'class_from_time' => ['nullable', 'string', 'max:20'],
            'class_to_time' => ['nullable', 'string', 'max:20'],
            'demo_teacher_name' => ['nullable', 'string', 'max:255'],
            'sales_person_name' => ['nullable', 'string', 'max:255'],
        ], [
            'student_phone_no.required' => __('Phone number is required.'),
            'student_phone_no.regex' => __('Please enter a valid phone number (7 to 20 digits).'),
        ]);

        $validated['lead_date'] = $validated['lead_date'] ?: now()->toDateString();
        $validated['student_name'] = $validated['student_name'] ?? '';
        $validated['category'] = $validated['category'] ?: null;
        $validated['lead_from'] = $validated['lead_from'] ?: null;
        $validated['status'] = $validated['status'] ?: 'open';
        $validated['call_later_comment'] = $validated['call_later_comment'] ?: null;
        $validated['call_later_date'] = $validated['call_later_date'] ?: null;
        $validated['not_interested_reason'] = $validated['not_interested_reason'] ?: null;
        $validated['demo_datetime'] = $validated['demo_datetime'] ?: null;
        $validated['class_days'] = $validated['class_days'] ?: null;
        $validated['class_from_time'] = $validated['class_from_time'] ?: null;
        $validated['class_to_time'] = $validated['class_to_time'] ?: null;
        $validated['demo_teacher_name'] = $validated['demo_teacher_name'] ?: null;

        if ($this->editingId) {
            $lead = Lead::findOrFail($this->editingId);
            abort_unless($lead->isAccessibleBy(auth()->user()), 403);
            if ($validated['status'] === 'booked' && ! $lead->booked_by_name) {
                $validated['booked_by_name'] = auth()->user()?->name;
            }
            if (auth()->user()?->isSales()) {
                $validated['sales_person_name'] = $validated['status'] === 'open'
                    ? null
                    : ($lead->sales_person_name ?: auth()->user()->name);
            } elseif ($this->canAssignSalesPerson) {
                $validated['sales_person_name'] = ($validated['sales_person_name'] ?? '') ?: null;
            } else {
                unset($validated['sales_person_name']);
            }
            $lead->update($validated);
            $lead->syncBookedStudentAndCourses();
            Flux::toast(variant: 'success', text: __('Lead updated.'));
        } else {
            if ($this->canAssignSalesPerson && ! empty($validated['sales_person_name'])) {
                $validated['status'] = 'block';
            } else {
                unset($validated['sales_person_name']);
                $validated['status'] = 'open';
            }
            $validated['lead_number'] = $this->lead_number ?: ('AP'.(10000 + ((int) Lead::max('lead_id') + 1)));
            Lead::create($validated);
            Flux::toast(variant: 'success', text: __('Lead created.'));
        }

        $this->showFormModal = false;
        $this->resetForm();
    }

    public function confirmDelete(int $id): void
    {
        $lead = Lead::findOrFail($id);
        abort_unless($lead->isAccessibleBy(auth()->user()), 403);
        $this->deletingId = $id;
        $this->showDeleteModal = true;
    }

    public function delete(): void
    {
        if ($this->deletingId) {
            $lead = Lead::findOrFail($this->deletingId);
            abort_unless($lead->isAccessibleBy(auth()->user()), 403);
            $lead->delete();
            Flux::toast(variant: 'success', text: __('Lead deleted.'));
        }

        $this->deletingId = null;
        $this->showDeleteModal = false;
    }

    private function resetForm(): void
    {
        $this->editingId = null;
        $this->lead_number = '';
        $this->lead_date = '';
        $this->student_phone_no = '';
        $this->student_name = '';
        $this->student_class = '';
        $this->student_school = '';
        $this->contact_person = '';
        $this->category = '';
        $this->course_interested = '';
        $this->sales_person_name = '';
        $this->email_id = '';
        $this->lead_from = '';
        $this->status = 'open';
        $this->call_later_comment = '';
        $this->call_later_date = '';
        $this->not_interested_reason = '';
        $this->demo_datetime = '';
        $this->class_days = [];
        $this->class_from_time = '';
        $this->class_to_time = '';
        $this->demo_teacher_name = '';
        $this->demo_taken_at_display = '';
        $this->resetValidation();
    }
}; ?>

<div class="space-y-6">
    <!-- Page Header Card -->
    <div
        class="relative overflow-hidden rounded-2xl border border-zinc-200/90 bg-white/95 p-6 shadow-sm dark:border-zinc-800 dark:bg-zinc-900/95">
        <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-emerald-500 to-teal-500"></div>
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <span
                    class="inline-flex items-center rounded-md bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300">{{ __('Operations • Sales Pipeline') }}</span>
                <flux:heading size="xl" class="mt-2">{{ __('Leads') }}</flux:heading>
                <flux:text class="mt-1">{{ __('Track student inquiries, demo classes, and enrollment conversions.') }}
                </flux:text>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <flux:button variant="outline" icon="arrow-down-tray" wire:click="exportPdf">
                    {{ __('Export PDF') }}
                </flux:button>
                <flux:button variant="primary" icon="plus" wire:click="openCreate">
                    {{ __('Add Lead') }}
                </flux:button>
            </div>
        </div>
    </div>

    <!-- Pipeline Status Pills -->
    <div class="flex flex-wrap items-center gap-2">
        <button type="button" wire:click="$set('statusFilter', '')" @class([
            'inline-flex items-center gap-1.5 rounded-full border px-3.5 py-1.5 text-xs font-medium transition',
            'border-zinc-900 bg-zinc-900 text-white dark:border-white dark:bg-white dark:text-zinc-950' =>
                $statusFilter === '',
            'border-zinc-200 bg-white text-zinc-600 hover:bg-zinc-50 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-300' =>
                $statusFilter !== '',
        ])>
            <span>{{ __('All') }}</span>
            <span class="opacity-70">{{ $this->statusCounts['all'] }}</span>
        </button>

        @foreach (Lead::STATUSES as $key => $label)
            <button type="button" wire:click="$set('statusFilter', '{{ $key }}')"
                @class([
                    'inline-flex items-center gap-1.5 rounded-full border px-3.5 py-1.5 text-xs font-medium transition',
                    'border-zinc-900 bg-zinc-900 text-white dark:border-white dark:bg-white dark:text-zinc-950' =>
                        $statusFilter === $key,
                    'border-zinc-200 bg-white text-zinc-600 hover:bg-zinc-50 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-300' =>
                        $statusFilter !== $key,
                ])>
                <span>{{ $label }}</span>
                <span class="opacity-70">{{ $this->statusCounts[$key] ?? 0 }}</span>
            </button>
        @endforeach
    </div>

    <div
        class="flex flex-col gap-3 rounded-2xl border border-zinc-200/90 bg-white/95 p-4 shadow-sm sm:flex-row sm:flex-wrap sm:items-center lg:flex-nowrap dark:border-zinc-800 dark:bg-zinc-900/95">
        <div class="min-w-0 flex-1">
            <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass"
                :placeholder="__('Search by lead #, student name, phone, or email...')" />
        </div>
        <div class="w-full shrink-0 sm:w-36">
            <flux:input wire:model.live="fromDate" type="date" :aria-label="__('From Date')" />
        </div>
        <div class="w-full shrink-0 sm:w-36">
            <flux:input wire:model.live="toDate" type="date" :aria-label="__('To Date')" />
        </div>
        <div class="w-full shrink-0 sm:w-44">
            <flux:select wire:model.live="teacherFilter">
                <option value="">{{ __('All Teachers') }}</option>
                @foreach ($this->availableTeachers as $teacher)
                    <option value="{{ $teacher->name }}">{{ $teacher->name }}</option>
                @endforeach
            </flux:select>
        </div>
        <div class="w-full shrink-0 sm:w-40">
            <flux:select wire:model.live="statusFilter">
                <option value="">{{ __('All Statuses') }}</option>
                @foreach (Lead::STATUSES as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </flux:select>
        </div>
    </div>

    <div
        class="overflow-hidden rounded-2xl border border-zinc-200/90 bg-white/95 shadow-lg shadow-zinc-900/5 dark:border-zinc-800 dark:bg-zinc-900/95">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-zinc-200 text-sm dark:divide-zinc-700">
                <thead class="bg-zinc-50 dark:bg-zinc-800/60">
                    <tr class="text-left text-xs font-medium tracking-wider text-zinc-500 uppercase dark:text-zinc-400">
                        <th class="px-4 py-3">{{ __('Lead # / Date') }}</th>
                        <th class="px-4 py-3">{{ __('Student') }}</th>
                        <th class="px-4 py-3">{{ __('Class & School') }}</th>
                        <th class="px-4 py-3">{{ __('Contact Person') }}</th>
                        <th class="px-4 py-3">{{ __('Lead From') }}</th>
                        <th class="px-4 py-3">{{ __('Course Interested') }}</th>
                        <th class="px-4 py-3">{{ __('Status') }}</th>
                        <th class="px-4 py-3 text-right">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                    @forelse ($this->leads as $lead)
                        <tr wire:key="lead-{{ $lead->lead_id }}" class="hover:bg-zinc-50/70 dark:hover:bg-zinc-800/40">
                            <td class="px-4 py-3">
                                <div class="font-mono text-xs font-medium text-zinc-900 dark:text-white">
                                    {{ $lead->lead_number }}</div>
                                <div class="text-xs text-zinc-500 dark:text-zinc-400">
                                    {{ $lead->lead_date?->format('d/m/Y') }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-medium text-zinc-900 dark:text-white">{{ $lead->student_name }}</div>
                                <div class="mt-1">
                                    <x-phone-actions :number="$lead->student_phone_no" />
                                </div>
                                @if ($lead->email_id)
                                    <div class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">{{ $lead->email_id }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <div class="text-zinc-900 dark:text-white">{{ $lead->student_class ?: '—' }}</div>
                                <div class="text-xs text-zinc-500 dark:text-zinc-400">
                                    {{ $lead->student_school ?: '—' }}</div>
                            </td>
                            <td class="px-4 py-3 text-zinc-700 dark:text-zinc-300">{{ $lead->contact_person ?: '—' }}
                            </td>
                            <td class="px-4 py-3">
                                @if ($lead->lead_from)
                                    <span @class([
                                        'inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-medium',
                                        'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300' => $lead->lead_from === 'Whatsapp',
                                        'bg-pink-50 text-pink-700 dark:bg-pink-500/15 dark:text-pink-300' => $lead->lead_from === 'Instagram',
                                        'bg-blue-50 text-blue-700 dark:bg-blue-500/15 dark:text-blue-300' => $lead->lead_from === 'Facebook',
                                        'bg-indigo-50 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300' => $lead->lead_from === 'Website',
                                        'bg-sky-50 text-sky-700 dark:bg-sky-500/15 dark:text-sky-300' => $lead->lead_from === 'Linkedin',
                                    ])>
                                        @if ($lead->lead_from === 'Whatsapp')
                                            <svg class="size-3.5 shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                                <path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2 22l5.25-1.38c1.45.79 3.08 1.21 4.79 1.21 5.46 0 9.91-4.45 9.91-9.91C21.95 6.45 17.5 2 12.04 2zm5.8 14.01c-.24.68-1.41 1.3-1.95 1.38-.5.08-1.13.11-1.82-.11-.42-.13-.96-.31-1.65-.61-2.9-1.25-4.79-4.17-4.94-4.36-.14-.2-1.18-1.57-1.18-3 0-1.43.75-2.13 1.01-2.42.27-.29.58-.36.77-.36.2 0 .39 0 .56.01.18.01.42-.07.66.5.24.58.82 2.01.89 2.15.07.15.12.32.02.52-.1.2-.15.32-.29.49-.15.17-.31.38-.44.51-.15.15-.3.31-.13.6.17.29.75 1.24 1.61 2.01 1.11.99 2.04 1.3 2.33 1.44.29.15.46.12.63-.07.17-.2.73-.85.92-1.14.2-.29.39-.24.66-.15.27.1 1.7.8 1.99.95.29.15.48.22.55.34.07.12.07.7-.17 1.38z" />
                                            </svg>
                                        @elseif ($lead->lead_from === 'Instagram')
                                            <svg class="size-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <rect width="20" height="20" x="2" y="2" rx="5" ry="5" />
                                                <path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z" />
                                                <line x1="17.5" x2="17.51" y1="6.5" y2="6.5" />
                                            </svg>
                                        @elseif ($lead->lead_from === 'Facebook')
                                            <svg class="size-3.5 shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                                <path d="M13.5 9H16V6h-2.5C11.57 6 10 7.57 10 9.5V11H8v3h2v7h3v-7h2.5l.5-3H13V9.5c0-.28.22-.5.5-.5z" />
                                            </svg>
                                        @elseif ($lead->lead_from === 'Linkedin')
                                            <svg class="size-3.5 shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                                <path d="M19 3a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h14m-.5 15.5v-5.3a3.26 3.26 0 0 0-3.26-3.26c-.85 0-1.84.52-2.28 1.3v-1.11h-2.79v8.37h2.79v-4.93c0-.77.62-1.4 1.39-1.4a1.4 1.4 0 0 1 1.4 1.4v4.93h2.75M6.88 8.56a1.68 1.68 0 0 0 1.68-1.68c0-.93-.75-1.69-1.68-1.69a1.69 1.69 0 0 0-1.69 1.69c0 .93.76 1.68 1.69 1.68m1.39 9.94v-8.37H5.5v8.37h2.77z" />
                                            </svg>
                                        @else
                                            <svg class="size-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <circle cx="12" cy="12" r="10" />
                                                <path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20" />
                                                <path d="M2 12h20" />
                                            </svg>
                                        @endif
                                        <span>{{ $lead->lead_from }}</span>
                                    </span>
                                @else
                                    <span class="text-zinc-400">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-zinc-700 dark:text-zinc-300">
                                <div>{{ $lead->course_interested ?: '—' }}</div>
                                @if ($lead->category)
                                    <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ $lead->category }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <span @class([
                                    'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold',
                                    'bg-sky-500 text-white shadow-xs' => $lead->status === 'open',
                                    'bg-amber-50 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300' => $lead->status === 'call_later',
                                    'bg-cyan-50 text-cyan-700 dark:bg-cyan-500/15 dark:text-cyan-300' => $lead->status === 'details_shared',
                                    'bg-zinc-100 text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300' => $lead->status === 'not_interested',
                                    'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300' => $lead->status === 'no_response',
                                    'bg-rose-50 text-rose-700 dark:bg-rose-500/15 dark:text-rose-300' => $lead->status === 'block',
                                    'bg-purple-600 text-white shadow-xs' => $lead->status === 'demo',
                                    'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300' => $lead->status === 'booked',
                                ])>
                                    @if ($lead->status === 'demo' && $lead->demo_completed_at)
                                        {{ __('Demo Completed') }}
                                    @else
                                        {{ Lead::STATUSES[$lead->status] ?? str($lead->status)->replace('_', ' ')->title() }}
                                    @endif
                                </span>
                                @if ($lead->status === 'call_later' && $lead->call_later_date)
                                    <div class="mt-1 text-[11px] text-zinc-500 dark:text-zinc-400">
                                        {{ __('Call:') }} {{ $lead->call_later_date->format('d/m/Y') }}
                                    </div>
                                @elseif ($lead->status === 'block' && $lead->demo_datetime)
                                    <div class="mt-1 text-[11px] text-zinc-500 dark:text-zinc-400">
                                        {{ __('Demo:') }} {{ $lead->demo_datetime->format('d/m/Y h:i A') }}
                                    </div>
                                @endif
                                @if ($lead->demo_teacher_name)
                                    <div class="mt-1 text-[11px] font-medium text-emerald-600 dark:text-emerald-400">
                                        {{ __('Demo taken by:') }} {{ $lead->demo_teacher_name }}
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    @if ($lead->demo_completed_at)
                                        <flux:button size="sm" variant="primary"
                                            :href="route('leads.show', ['lead' => $lead->lead_id, 'status' => 'booked'])" wire:navigate>{{ __('Booked') }}</flux:button>
                                    @endif
                                    <flux:button size="sm" variant="ghost"
                                        wire:click="openEdit({{ $lead->lead_id }})">{{ __('Update') }}</flux:button>
                                    <flux:button size="sm" variant="danger"
                                        wire:click="confirmDelete({{ $lead->lead_id }})">{{ __('Delete') }}
                                    </flux:button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-14 text-center">
                                <div class="mx-auto flex max-w-sm flex-col items-center">
                                    <span
                                        class="flex size-12 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400">
                                        <flux:icon name="funnel" class="size-6" />
                                    </span>
                                    <p class="mt-3 text-sm font-semibold text-zinc-900 dark:text-white">
                                        {{ __('No leads yet') }}</p>
                                    <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">
                                        {{ __('Add your first student inquiry to start tracking conversions.') }}</p>
                                    <flux:button variant="primary" size="sm" icon="plus" class="mt-4"
                                        wire:click="openCreate">
                                        {{ __('Add Lead') }}
                                    </flux:button>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($this->leads->hasPages())
            <div class="border-t border-zinc-200 px-4 py-3 dark:border-zinc-800">
                {{ $this->leads->links() }}
            </div>
        @endif
    </div>

    <flux:modal wire:model="showFormModal" class="w-full max-w-3xl">
        <form wire:submit="save" class="space-y-4">
            <flux:heading size="lg">{{ $editingId ? __('Edit Lead') : __('Add Lead') }}</flux:heading>

            <div class="grid gap-4 sm:grid-cols-2">
                <flux:input wire:model="lead_number" :label="__('Lead Number')" readonly class="bg-zinc-100/70 dark:bg-zinc-800/60" />
                <flux:input wire:model="lead_date" type="date" :label="__('Lead Date')" />
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <flux:input wire:model="student_name" :label="__('Student Name')" />
                <flux:field>
                    <flux:label>{{ __('Student Phone No') }} <span class="text-red-500">*</span></flux:label>
                    <flux:input wire:model="student_phone_no" required />
                    <flux:error name="student_phone_no" />
                </flux:field>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <flux:input wire:model="student_class" :label="__('Student Class')" placeholder="e.g. Grade 10" />
                <flux:input wire:model="student_school" :label="__('Student School')"
                    placeholder="e.g. Oakridge High" />
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <flux:input wire:model="contact_person" :label="__('Contact Person')" />
                <flux:input wire:model="email_id" type="email" :label="__('Email ID')" />
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <flux:select wire:model.live="category" :label="__('Category')">
                    <option value="">{{ __('All Categories') }}</option>
                    @foreach (Course::CATEGORIES as $cat)
                        <option value="{{ $cat }}">{{ $cat }}</option>
                    @endforeach
                </flux:select>

                <flux:select wire:model="course_interested" :label="__('Course Interested')">
                    <option value="">{{ $this->availableCourses->isNotEmpty() ? __('Select a course') : __('No course available') }}</option>
                    @foreach ($this->availableCourses as $course)
                        <option value="{{ $course->course_name }}">{{ $course->course_name }}</option>
                    @endforeach
                </flux:select>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <flux:select wire:model="lead_from" :label="__('Lead From')">
                    <option value="">{{ __('Select lead source') }}</option>
                    @foreach (Lead::LEAD_SOURCES as $source)
                        <option value="{{ $source }}">{{ $source }}</option>
                    @endforeach
                </flux:select>

                <flux:select wire:model.live="status" :label="__('Status')">
                    @if ($editingId)
                        @foreach (Lead::STATUSES as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    @elseif ($this->canAssignSalesPerson && $sales_person_name !== '')
                        <option value="block">{{ Lead::STATUSES['block'] }}</option>
                    @else
                        <option value="open">{{ __('Open') }}</option>
                    @endif
                </flux:select>
            </div>

            @if ($this->canAssignSalesPerson)
                <div>
                    <flux:select wire:model.live="sales_person_name" :label="__('Assign Sales Person (Locks Immediately)')">
                        <option value="">{{ __('Unassigned (Open)') }}</option>
                        @foreach ($this->availableSalesPeople as $salesUser)
                            <option value="{{ $salesUser->name }}">{{ $salesUser->name }}</option>
                        @endforeach
                    </flux:select>
                </div>
            @endif

            @if ($editingId && $status === 'call_later')
                <div class="space-y-4 rounded-xl border border-amber-200 bg-amber-50/50 p-4 dark:border-amber-500/30 dark:bg-amber-500/10">
                    <p class="text-xs font-semibold tracking-wider text-amber-700 uppercase dark:text-amber-300">{{ __('Call Later Details') }}</p>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <flux:input wire:model="call_later_date" type="date" :label="__('Date to Call')" />
                        <flux:textarea wire:model="call_later_comment" :label="__('Comment')" rows="2" placeholder="Add follow-up notes..." />
                    </div>
                </div>
            @elseif ($editingId && $status === 'not_interested')
                <div class="space-y-3 rounded-xl border border-zinc-200 bg-zinc-50/70 p-4 dark:border-zinc-700 dark:bg-zinc-800/50">
                    <flux:textarea wire:model="not_interested_reason" :label="__('Reason for Not Interested')" rows="2" placeholder="Enter reason..." />
                </div>
            @elseif ($editingId && $status === 'no_response')
                <div class="space-y-3 rounded-xl border border-zinc-200 bg-zinc-50/70 p-4 dark:border-zinc-700 dark:bg-zinc-800/50">
                    <flux:textarea wire:model="not_interested_reason" :label="__('Reason for No Response')" rows="2" placeholder="Enter reason..." />
                </div>
            @elseif ($editingId && in_array($status, ['block', 'demo', 'booked']))
                <div class="space-y-4 rounded-xl border border-indigo-200 bg-indigo-50/40 p-4 dark:border-indigo-500/30 dark:bg-indigo-500/10">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="text-xs font-semibold tracking-wider text-indigo-700 uppercase dark:text-indigo-300">{{ __('Demo Teacher & Class Schedule') }}</p>
                        @if ($demo_taken_at_display)
                            <span class="text-[11px] font-medium text-emerald-700 dark:text-emerald-300">{{ __('Accepted:') }} {{ $demo_taken_at_display }}</span>
                        @endif
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <flux:select wire:model="demo_teacher_name" :label="__('Demo Teacher')">
                            <option value="">{{ __('Select a teacher') }}</option>
                            @foreach ($this->availableTeachers as $teacher)
                                <option value="{{ $teacher->name }}">{{ $teacher->name }}</option>
                            @endforeach
                        </flux:select>

                        <flux:input wire:model="demo_datetime" type="datetime-local" :label="__('Date and Time of Demo')" />
                    </div>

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
                <flux:button variant="ghost" type="button" wire:click="$set('showFormModal', false)">
                    {{ __('Cancel') }}</flux:button>
                <flux:button variant="primary" type="submit">{{ $editingId ? __('Update') : __('Create') }}
                </flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal wire:model="showDeleteModal" class="max-w-sm">
        <div class="space-y-4">
            <flux:heading size="lg">{{ __('Delete Lead?') }}</flux:heading>
            <flux:text>{{ __('This will permanently remove the lead record.') }}</flux:text>
            <div class="flex justify-end gap-2">
                <flux:button variant="ghost" wire:click="$set('showDeleteModal', false)">{{ __('Cancel') }}
                </flux:button>
                <flux:button variant="danger" wire:click="delete">{{ __('Delete') }}</flux:button>
            </div>
        </div>
    </flux:modal>
</div>
