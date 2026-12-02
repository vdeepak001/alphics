<?php

use App\Models\Course;
use App\Models\Lead;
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

    public function mount(): void
    {
        if (request()->boolean('create')) {
            $this->openCreate();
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

    public function updatedCategory(): void
    {
        $this->course_interested = '';
    }

    #[Computed]
    public function leads()
    {
        return Lead::query()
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
            ->orderByDesc('lead_id')
            ->paginate(10);
    }

    #[Computed]
    public function statusCounts(): array
    {
        $counts = Lead::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status')->all();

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

    public function openCreate(): void
    {
        $this->resetForm();
        $this->lead_date = now()->toDateString();
        $this->lead_number = 'LD-' . str_pad((string) (Lead::max('lead_id') + 1), 4, '0', STR_PAD_LEFT);
        $this->showFormModal = true;
    }

    public function openEdit(int $id): void
    {
        $lead = Lead::findOrFail($id);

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
        ], [
            'student_phone_no.required' => __('Phone number is required.'),
            'student_phone_no.regex' => __('Please enter a valid phone number (7 to 20 digits).'),
        ]);

        $validated['lead_date'] = $validated['lead_date'] ?: now()->toDateString();
        $validated['student_name'] = $validated['student_name'] ?? '';
        $validated['category'] = $validated['category'] ?: null;
        $validated['lead_from'] = $validated['lead_from'] ?: null;
        $validated['status'] = $validated['status'] ?: 'open';

        if ($this->editingId) {
            Lead::findOrFail($this->editingId)->update($validated);
            Flux::toast(variant: 'success', text: __('Lead updated.'));
        } else {
            $validated['status'] = 'open';
            $validated['lead_number'] = $this->lead_number ?: ('LD-'.str_pad((string) (Lead::max('lead_id') + 1), 4, '0', STR_PAD_LEFT));
            Lead::create($validated);
            Flux::toast(variant: 'success', text: __('Lead created.'));
        }

        $this->showFormModal = false;
        $this->resetForm();
    }

    public function confirmDelete(int $id): void
    {
        $this->deletingId = $id;
        $this->showDeleteModal = true;
    }

    public function delete(): void
    {
        if ($this->deletingId) {
            Lead::findOrFail($this->deletingId)->delete();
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
        $this->email_id = '';
        $this->lead_from = '';
        $this->status = 'open';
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

            <flux:button variant="primary" icon="plus" wire:click="openCreate">
                {{ __('Add Lead') }}
            </flux:button>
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
        class="flex flex-col gap-3 rounded-2xl border border-zinc-200/90 bg-white/95 p-4 shadow-sm sm:flex-row sm:items-center dark:border-zinc-800 dark:bg-zinc-900/95">
        <div class="flex-1">
            <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass"
                :placeholder="__('Search by lead #, student name, phone, or email...')" />
        </div>
        <div class="w-full sm:w-48">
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
                                    {{ $lead->lead_date?->format('Y-m-d') }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-medium text-zinc-900 dark:text-white">{{ $lead->student_name }}</div>
                                <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ $lead->student_phone_no }}
                                    {{ $lead->email_id ? '• ' . $lead->email_id : '' }}</div>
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
                                    <span
                                        class="inline-flex items-center rounded-md bg-zinc-100 px-2 py-0.5 text-xs font-medium text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300">{{ $lead->lead_from }}</span>
                                @else
                                    <span class="text-zinc-400">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-zinc-700 dark:text-zinc-300">
                                {{ $lead->course_interested ?: '—' }}</td>
                            <td class="px-4 py-3 text-zinc-700 dark:text-zinc-300">
                                <div>{{ $lead->course_interested ?: '—' }}</div>
                                @if ($lead->category)
                                    <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ $lead->category }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <span @class([
                                    'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium',
                                    'bg-sky-50 text-sky-700 dark:bg-sky-500/15 dark:text-sky-300' => $lead->status === 'open',
                                    'bg-amber-50 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300' => $lead->status === 'call_later',
                                    'bg-zinc-100 text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300' => $lead->status === 'not_interested',
                                    'bg-rose-50 text-rose-700 dark:bg-rose-500/15 dark:text-rose-300' => $lead->status === 'block',
                                    'bg-indigo-50 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300' => $lead->status === 'demo',
                                    'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300' => $lead->status === 'booked',
                                ])>
                                    {{ Lead::STATUSES[$lead->status] ?? str($lead->status)->replace('_', ' ')->title() }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <flux:button size="sm" variant="ghost"
                                        wire:click="openEdit({{ $lead->lead_id }})">{{ __('Edit') }}</flux:button>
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

                <flux:select wire:model="status" :label="__('Status')">
                    @if ($editingId)
                        @foreach (Lead::STATUSES as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    @else
                        <option value="open">{{ __('Open') }}</option>
                    @endif
                </flux:select>
            </div>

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
