<?php

use App\Models\AdminUser;
use App\Models\Course;
use App\Models\CourseAssigned;
use App\Models\Student;
use Flux\Flux;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Students')] class extends Component {
    use WithPagination;

    public string $search = '';
    public string $categoryFilter = '';
    #[Url(as: 'status')]
    public string $statusFilter = '';
    #[Url(as: 'teacher')]
    public string $teacherFilter = '';

    public bool $showFormModal = false;
    public bool $showDeleteModal = false;

    public ?int $editingId = null;
    public ?int $deletingId = null;

    public string $student_number = '';
    public string $student_phone_no = '';
    public string $student_name = '';
    public string $student_class = '';
    public string $student_school = '';
    public string $student_type = 'online';
    public string $contact_person = '';
    public string $course_studying = '';
    public string $teacher_assigned = '';
    public string $start_date = '';
    public string $end_date = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedTeacherFilter(): void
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
    public function canManageStudents(): bool
    {
        return auth()->user()?->isSuperAdmin() ?? false;
    }

    #[Computed]
    public function students()
    {
        return Student::query()
            ->visibleToUser(auth()->user())
            ->with(['courseAssignments'])
            ->when($this->search !== '', function ($query) {
                $query->where(function ($q) {
                    $q->where('student_number', 'like', "%{$this->search}%")
                        ->orWhere('student_name', 'like', "%{$this->search}%")
                        ->orWhere('student_phone_no', 'like', "%{$this->search}%")
                        ->orWhere('student_class', 'like', "%{$this->search}%")
                        ->orWhere('student_school', 'like', "%{$this->search}%")
                        ->orWhere('contact_person', 'like', "%{$this->search}%")
                        ->orWhere('course_studying', 'like', "%{$this->search}%")
                        ->orWhere('teacher_assigned', 'like', "%{$this->search}%");
                });
            })
            ->when($this->categoryFilter !== '', function ($query) {
                $courseNames = Course::query()->where('category', $this->categoryFilter)->pluck('course_name')->all();

                $query->where(function ($q) use ($courseNames) {
                    foreach ($courseNames as $courseName) {
                        $q->orWhere('course_studying', 'like', "%{$courseName}%");
                    }

                    $q->orWhereHas('courseAssignments.course', fn($cq) => $cq->where('category', $this->categoryFilter));
                });
            })
            ->when($this->statusFilter === 'booked', fn($q) => $q->whereNull('end_date'))
            ->when($this->statusFilter === 'completed', fn($q) => $q->whereNotNull('end_date'))
            ->when($this->teacherFilter !== '', fn($q) => $q->where('teacher_assigned', $this->teacherFilter))
            ->orderByDesc('student_id')
            ->paginate(20);
    }

    #[Computed]
    public function availableCourses()
    {
        return Course::query()->where('active_status', true)->orderBy('course_name')->get();
    }

    #[Computed]
    public function availableTeachers()
    {
        return AdminUser::query()->where('role', 'teacher')->where('active_status', true)->orderBy('name')->get();
    }

    public function openCreate(): void
    {
        abort_unless($this->canManageStudents, 403);
        $this->resetForm();
        $this->start_date = now()->toDateString();
        $this->student_number = 'AP' . (10000 + ((int) Student::max('student_id') + 1));
        $this->showFormModal = true;
    }

    public function openEdit(int $id): void
    {
        abort_unless($this->canManageStudents, 403);
        $student = Student::findOrFail($id);

        $this->editingId = $student->student_id;
        $this->student_number = $student->student_number;
        $this->student_phone_no = $student->student_phone_no;
        $this->student_name = (string) ($student->student_name ?? '');
        $this->student_class = (string) ($student->student_class ?? '');
        $this->student_school = (string) ($student->student_school ?? '');
        $this->student_type = (string) ($student->student_type ?: 'online');
        $this->contact_person = (string) ($student->contact_person ?? '');
        $this->course_studying = $student->course_studying;
        $this->teacher_assigned = (string) ($student->teacher_assigned ?? '');
        $this->start_date = $student->start_date?->toDateString() ?? '';
        $this->end_date = $student->end_date?->toDateString() ?? '';

        $this->resetValidation();
        $this->showFormModal = true;
    }

    public function save(): void
    {
        abort_unless($this->canManageStudents, 403);
        $validated = $this->validate([
            'student_number' => ['required', 'string', 'max:100', Rule::unique('students', 'student_number')->ignore($this->editingId, 'student_id')],
            'student_phone_no' => ['required', 'string', 'max:50'],
            'student_name' => ['required', 'string', 'max:255'],
            'student_class' => ['nullable', 'string', 'max:100'],
            'student_school' => ['nullable', 'string', 'max:255'],
            'student_type' => ['required', Rule::in(array_keys(Student::TYPES))],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'course_studying' => ['required', 'string', 'max:255'],
            'teacher_assigned' => ['nullable', 'string', 'max:255'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);

        $validated['start_date'] = $validated['start_date'] ?: null;
        $validated['end_date'] = $validated['end_date'] ?: null;

        if ($this->editingId) {
            $student = Student::findOrFail($this->editingId);
            $student->update($validated);
            Flux::toast(variant: 'success', text: __('Student updated.'));
        } else {
            $student = Student::create($validated);
            Flux::toast(variant: 'success', text: __('Student enrolled.'));
        }

        $this->syncCourseAssignment($student);

        $this->showFormModal = false;
        $this->resetForm();
    }

    private function syncCourseAssignment(Student $student): void
    {
        if (!$student->course_studying) {
            return;
        }

        $courseId = Course::query()->where('course_name', $student->course_studying)->value('course_id');
        $teacherId = $student->teacher_assigned ? AdminUser::query()->where('role', 'teacher')->where('name', $student->teacher_assigned)->value('admin_user_id') : null;

        $assignment = CourseAssigned::firstOrNew([
            'student_id' => $student->student_id,
            'course_name' => $student->course_studying,
        ]);

        $assignment->course_id = $courseId;
        $assignment->teacher_id = $teacherId;
        $assignment->teacher_name = $student->teacher_assigned ?: null;
        $assignment->start_date = $assignment->start_date ?: $student->start_date ?? now()->toDateString();
        if ($student->end_date) {
            $assignment->end_date = $student->end_date;
        }
        $assignment->save();
    }

    public function confirmDelete(int $id): void
    {
        abort_unless($this->canManageStudents, 403);
        $student = Student::findOrFail($id);
        abort_if(!$student->end_date, 403);
        $this->deletingId = $id;
        $this->showDeleteModal = true;
    }

    public function delete(): void
    {
        abort_unless($this->canManageStudents, 403);
        if ($this->deletingId) {
            $student = Student::findOrFail($this->deletingId);
            abort_if(!$student->end_date, 403);
            $student->delete();
            Flux::toast(variant: 'success', text: __('Student deleted.'));
        }

        $this->deletingId = null;
        $this->showDeleteModal = false;
    }

    private function resetForm(): void
    {
        $this->editingId = null;
        $this->student_number = '';
        $this->student_phone_no = '';
        $this->student_name = '';
        $this->student_class = '';
        $this->student_school = '';
        $this->student_type = 'online';
        $this->contact_person = '';
        $this->course_studying = '';
        $this->teacher_assigned = '';
        $this->start_date = '';
        $this->end_date = '';
        $this->resetValidation();
    }
}; ?>

<div class="space-y-6">
    <!-- Page Header Card -->
    <div
        class="relative overflow-hidden rounded-2xl border border-zinc-200/90 bg-white/95 p-6 shadow-sm dark:border-zinc-800 dark:bg-zinc-900/95">
        <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-sky-500 to-cyan-500"></div>
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <flux:heading size="xl">{{ __('Students') }}</flux:heading>
                <flux:text class="mt-1">
                    {{ $this->canManageStudents
                        ? __('Manage enrolled students, assigned teachers, courses, and study dates.')
                        : __('View enrolled students, assigned teachers, courses, and study dates.') }}
                </flux:text>
            </div>

            @if ($this->canManageStudents)
                <flux:button variant="primary" icon="plus" wire:click="openCreate">
                    {{ __('Add Student') }}
                </flux:button>
            @endif
        </div>
    </div>

    <div
        class="flex flex-col gap-3 rounded-2xl border border-zinc-200/90 bg-white/95 p-4 shadow-sm sm:flex-row sm:items-center dark:border-zinc-800 dark:bg-zinc-900/95">
        <div class="flex-1">
            <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass"
                :placeholder="__('Search by student #, name, phone, class, school, course, or teacher...')" />
        </div>
        <div class="w-full sm:w-48">
            <flux:select wire:model.live="categoryFilter">
                <option value="">{{ __('All Categories') }}</option>
                @foreach (Course::CATEGORIES as $cat)
                    <option value="{{ $cat }}">{{ $cat }}</option>
                @endforeach
            </flux:select>
        </div>
        @if (!$this->isTeacher)
            <div class="w-full sm:w-48">
                <flux:select wire:model.live="teacherFilter">
                    <option value="">{{ __('All Teachers') }}</option>
                    @foreach ($this->availableTeachers as $teacher)
                        <option value="{{ $teacher->name }}">{{ $teacher->name }}</option>
                    @endforeach
                </flux:select>
            </div>
        @endif
        <div class="w-full sm:w-44">
            <flux:select wire:model.live="statusFilter">
                <option value="">{{ __('All Statuses') }}</option>
                <option value="booked">{{ __('Booked') }}</option>
                <option value="completed">{{ __('Completed') }}</option>
            </flux:select>
        </div>
    </div>

    <div
        class="overflow-hidden rounded-2xl border border-zinc-200/90 bg-white/95 shadow-lg shadow-zinc-900/5 dark:border-zinc-800 dark:bg-zinc-900/95">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-zinc-200 text-sm dark:divide-zinc-700">
                <thead class="bg-zinc-50 dark:bg-zinc-800/60">
                    <tr class="text-left text-xs font-medium tracking-wider text-zinc-500 uppercase dark:text-zinc-400">
                        <th class="px-4 py-3">{{ __('Student #') }}</th>
                        <th class="px-4 py-3">{{ __('Student & School') }}</th>
                        <th class="px-4 py-3">{{ __('Type') }}</th>
                        <th class="px-4 py-3">{{ __('Phone & Contact') }}</th>
                        <th class="px-4 py-3">{{ __('Course Studying') }}</th>
                        @if (!$this->isTeacher)
                            <th class="px-4 py-3">{{ __('Teacher Teaching') }}</th>
                        @endif
                        <th class="px-4 py-3">{{ __('Duration') }}</th>
                        @if ($this->isTeacher || $this->canManageStudents)
                            <th class="px-4 py-3 text-right">{{ __('Actions') }}</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                    @forelse ($this->students as $student)
                        @php($linkedLeadId = $student->courseAssignments->firstWhere('lead_id', '!=', null)?->lead_id)
                        <tr wire:key="student-{{ $student->student_id }}"
                            class="hover:bg-zinc-50/70 dark:hover:bg-zinc-800/40">
                            <td class="px-4 py-3 font-mono text-xs font-medium text-zinc-900 dark:text-white">
                                {{ $student->student_number }}</td>
                            <td class="px-4 py-3">
                                <div class="font-medium text-zinc-900 dark:text-white">
                                    {{ $student->student_name ?: '—' }}</div>
                                <div class="text-xs text-zinc-500 dark:text-zinc-400">
                                    {{ $student->student_class ?: '—' }}
                                    {{ $student->student_school ? '• ' . $student->student_school : '' }}
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <span @class([
                                    'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold',
                                    'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300' =>
                                        ($student->student_type ?? 'online') === 'online',
                                    'bg-amber-50 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300' =>
                                        ($student->student_type ?? 'online') === 'offline',
                                ])>
                                    {{ Student::TYPES[$student->student_type ?? 'online'] ?? ucfirst($student->student_type ?? 'online') }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <x-phone-actions :number="$student->student_phone_no" />
                                <div class="text-xs text-zinc-500 dark:text-zinc-400">
                                    {{ $student->contact_person ?: '—' }}</div>
                            </td>
                            <td class="px-4 py-3 text-zinc-700 dark:text-zinc-300">{{ $student->course_studying }}</td>
                            @if (!$this->isTeacher)
                                <td class="px-4 py-3 text-zinc-700 dark:text-zinc-300">
                                    {{ $student->teacher_assigned ?: '—' }}</td>
                            @endif
                            <td class="px-4 py-3 text-xs text-zinc-600 dark:text-zinc-400">
                                {{ $student->start_date?->format('d/m/Y') ?: '—' }}
                                &rarr;
                                {{ $student->end_date?->format('d/m/Y') ?: 'Ongoing' }}
                            </td>
                            @if ($this->isTeacher || $this->canManageStudents)
                                <td class="px-4 py-3 text-right">
                                    @if ($this->isTeacher)
                                        @if ($linkedLeadId)
                                            <div class="inline-flex items-center gap-2">
                                                <button type="button"
                                                    onclick="Livewire.dispatch('open-teacher-activity-history-modal', { leadId: {{ $linkedLeadId }} })"
                                                    title="{{ __('Recent Activities') }}"
                                                    aria-label="{{ __('Recent Activities') }}"
                                                    class="cursor-pointer inline-flex items-center justify-center rounded-lg border border-zinc-200 bg-white p-1.5 text-zinc-600 transition hover:bg-zinc-100 hover:text-zinc-900 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-300 dark:hover:bg-zinc-700">
                                                    <flux:icon name="clock" class="size-4" />
                                                </button>
                                                <button type="button"
                                                    onclick="Livewire.dispatch('open-teacher-activity-modal', { leadId: {{ $linkedLeadId }} })"
                                                    class="cursor-pointer inline-flex items-center rounded-full bg-orange-100 px-2.5 py-0.5 text-xs font-semibold text-orange-700 transition hover:bg-orange-200 dark:bg-orange-500/15 dark:text-orange-300">
                                                    {{ __('Update Activity') }}
                                                </button>
                                                <button type="button"
                                                    onclick="Livewire.dispatch('open-teacher-lead-modal', { leadId: {{ $linkedLeadId }} })"
                                                    class="cursor-pointer rounded-lg bg-emerald-600 px-2.5 py-1 text-xs font-medium text-white shadow-xs transition hover:bg-emerald-700">
                                                    {{ __('Booking details') }}
                                                </button>
                                            </div>
                                        @else
                                            <span class="text-xs text-zinc-400">—</span>
                                        @endif
                                    @else
                                        <div class="inline-flex items-center gap-1.5">
                                            @if ($linkedLeadId)
                                                <button type="button"
                                                    onclick="Livewire.dispatch('open-teacher-activity-history-modal', { leadId: {{ $linkedLeadId }} })"
                                                    title="{{ __('Recent Activities') }}"
                                                    aria-label="{{ __('Recent Activities') }}"
                                                    class="cursor-pointer inline-flex items-center justify-center rounded-lg border border-zinc-200 bg-white p-1.5 text-zinc-600 transition hover:bg-zinc-100 hover:text-zinc-900 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-300 dark:hover:bg-zinc-700">
                                                    <flux:icon name="clock" class="size-4" />
                                                </button>
                                            @endif
                                            <flux:button size="sm" variant="filled"
                                                wire:click="openEdit({{ $student->student_id }})">{{ __('Edit') }}
                                            </flux:button>
                                            @if ($student->end_date)
                                                <flux:button size="sm" variant="danger"
                                                    wire:click="confirmDelete({{ $student->student_id }})">
                                                    {{ __('Delete') }}</flux:button>
                                            @endif
                                        </div>
                                    @endif
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ !$this->isTeacher && !$this->canManageStudents ? 7 : 7 }}"
                                class="px-6 py-14 text-center">
                                <div class="mx-auto flex max-w-sm flex-col items-center">
                                    <span
                                        class="flex size-12 items-center justify-center rounded-2xl bg-sky-50 text-sky-600 dark:bg-sky-500/15 dark:text-sky-400">
                                        <flux:icon name="academic-cap" class="size-6" />
                                    </span>
                                    <p class="mt-3 text-sm font-semibold text-zinc-900 dark:text-white">
                                        {{ __('No students enrolled yet') }}</p>
                                    <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">
                                        {{ $this->canManageStudents ? __('Enroll your first student and assign a course and teacher.') : __('No students match the selected filters.') }}
                                    </p>
                                    @if ($this->canManageStudents)
                                        <flux:button variant="primary" size="sm" icon="plus" class="mt-4"
                                            wire:click="openCreate">
                                            {{ __('Add Student') }}
                                        </flux:button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($this->students->hasPages())
            <div class="border-t border-zinc-200 px-4 py-3 dark:border-zinc-800">
                {{ $this->students->links() }}
            </div>
        @endif
    </div>

    @if ($this->canManageStudents)
        <flux:modal wire:model="showFormModal" class="w-full max-w-3xl">
            <form wire:submit="save" class="space-y-4">
                <flux:heading size="lg">{{ $editingId ? __('Edit Student') : __('Add Student') }}</flux:heading>

                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:input wire:model="student_number" :label="__('Student Number')" required />
                    <flux:input wire:model="student_name" :label="__('Student Name')" required />
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:input wire:model="student_phone_no" :label="__('Student Phone No')" required />
                    <flux:input wire:model="contact_person" :label="__('Contact Person')" />
                </div>

                <div class="grid gap-4 sm:grid-cols-3">
                    <flux:input wire:model="student_class" :label="__('Student Class')" placeholder="e.g. Grade 10" />
                    <flux:input wire:model="student_school" :label="__('Student School')"
                        placeholder="e.g. Oakridge High" />
                    <flux:select wire:model="student_type" :label="__('Student Type')" required>
                        @foreach (Student::TYPES as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </flux:select>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    @if ($this->availableCourses->isNotEmpty())
                        <flux:select wire:model="course_studying" :label="__('Course Studying')" required>
                            <option value="">{{ __('Select a course') }}</option>
                            @foreach ($this->availableCourses as $course)
                                <option value="{{ $course->course_name }}">{{ $course->course_name }}</option>
                            @endforeach
                        </flux:select>
                    @else
                        <flux:input wire:model="course_studying" :label="__('Course Studying')" required />
                    @endif

                    @if ($this->availableTeachers->isNotEmpty())
                        <flux:select wire:model="teacher_assigned" :label="__('Teacher Assigned')">
                            <option value="">{{ __('Select a teacher') }}</option>
                            @foreach ($this->availableTeachers as $teacher)
                                <option value="{{ $teacher->name }}">{{ $teacher->name }}</option>
                            @endforeach
                        </flux:select>
                    @else
                        <flux:input wire:model="teacher_assigned" :label="__('Teacher Assigned')" />
                    @endif
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:input wire:model="start_date" type="date" :label="__('Start Date')" />
                    <flux:input wire:model="end_date" type="date" :label="__('End Date')" />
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
                <flux:heading size="lg">{{ __('Delete Student?') }}</flux:heading>
                <flux:text>{{ __('This will permanently remove the student record.') }}</flux:text>
                <div class="flex justify-end gap-2">
                    <flux:button variant="ghost" wire:click="$set('showDeleteModal', false)">{{ __('Cancel') }}
                    </flux:button>
                    <flux:button variant="danger" wire:click="delete">{{ __('Delete') }}</flux:button>
                </div>
            </div>
        </flux:modal>
    @endif

    @if ($this->isTeacher)
        <livewire:teacher-lead-updater />
    @endif

    @if ($this->isTeacher || $this->canManageStudents)
        <livewire:teacher-activity-updater />
    @endif
</div>
