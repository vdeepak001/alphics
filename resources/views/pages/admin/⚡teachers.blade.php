<?php

use App\Models\AdminUser;
use App\Models\Student;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Teacher')] class extends Component {
    use WithPagination;

    public string $search = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function teachers()
    {
        return AdminUser::query()
            ->where('role', 'teacher')
            ->where('active_status', true)
            ->when($this->search !== '', function ($query) {
                $query->where(function ($q) {
                    $q->where('name', 'like', "%{$this->search}%")
                        ->orWhere('email', 'like', "%{$this->search}%")
                        ->orWhere('phone_no', 'like', "%{$this->search}%")
                        ->orWhere('teaching_courses', 'like', "%{$this->search}%");
                });
            })
            ->orderBy('name')
            ->paginate(20);
    }

    #[Computed]
    public function activeStudentCounts()
    {
        return Student::query()
            ->whereNull('end_date')
            ->selectRaw('teacher_assigned, COUNT(*) as aggregate')
            ->groupBy('teacher_assigned')
            ->pluck('aggregate', 'teacher_assigned');
    }
}; ?>

<div class="space-y-6">
    <!-- Page Header Card -->
    <div class="relative overflow-hidden rounded-2xl border border-zinc-200/90 bg-white/95 p-6 shadow-sm dark:border-zinc-800 dark:bg-zinc-900/95">
        <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-amber-500 to-orange-500"></div>
        <div>
            <span class="inline-flex items-center rounded-md bg-amber-50 px-2.5 py-0.5 text-xs font-medium text-amber-700 dark:bg-amber-500/15 dark:text-amber-300">{{ __('Operations • Faculty Directory') }}</span>
            <flux:heading size="xl" class="mt-2">{{ __('Teacher') }}</flux:heading>
            <flux:text class="mt-1">{{ __('View active teachers, contact details, and teaching courses.') }}</flux:text>
        </div>
    </div>

    <!-- Filters -->
    <div class="flex flex-col gap-3 rounded-2xl border border-zinc-200/90 bg-white/95 p-4 shadow-sm sm:flex-row sm:items-center dark:border-zinc-800 dark:bg-zinc-900/95">
        <div class="flex-1">
            <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" :placeholder="__('Search by teacher name, email, phone, or course...')" />
        </div>
    </div>

    <!-- Table -->
    <div class="overflow-hidden rounded-2xl border border-zinc-200/90 bg-white/95 shadow-lg shadow-zinc-900/5 dark:border-zinc-800 dark:bg-zinc-900/95">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-zinc-200 text-sm dark:divide-zinc-700">
                <thead class="bg-zinc-50 dark:bg-zinc-800/60">
                    <tr class="text-left text-xs font-medium tracking-wider text-zinc-500 uppercase dark:text-zinc-400">
                        <th class="px-4 py-3">{{ __('ID') }}</th>
                        <th class="px-4 py-3">{{ __('Name & Email') }}</th>
                        <th class="px-4 py-3">{{ __('Phone') }}</th>
                        <th class="px-4 py-3">{{ __('Type') }}</th>
                        <th class="px-4 py-3">{{ __('Teaching Courses') }}</th>
                        <th class="px-4 py-3">{{ __('Active Students') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                    @forelse ($this->teachers as $teacher)
                        <tr wire:key="teacher-{{ $teacher->admin_user_id }}" class="hover:bg-zinc-50/70 dark:hover:bg-zinc-800/40">
                            <td class="px-4 py-3 font-mono text-xs text-zinc-500">{{ ($this->teachers->firstItem() ?? 1) + $loop->index }}</td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-zinc-100 text-xs font-semibold text-zinc-700 dark:bg-zinc-800 dark:text-zinc-200">
                                        {{ str($teacher->name)->substr(0, 2)->upper() }}
                                    </span>
                                    <div>
                                        <div class="font-medium text-zinc-900 dark:text-white">{{ $teacher->name }}</div>
                                        <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ $teacher->email }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-zinc-600 dark:text-zinc-300">{{ $teacher->phone_no ?: '—' }}</td>
                            <td class="px-4 py-3 text-zinc-600 dark:text-zinc-300">
                                {{ $teacher->type ? str($teacher->type)->replace('_', ' ')->title() : '—' }}
                            </td>
                            <td class="px-4 py-3">
                                @if (!empty($teacher->teaching_courses))
                                    <div class="flex flex-wrap gap-1">
                                        @foreach ($teacher->teaching_courses as $courseName)
                                            <span class="inline-flex items-center rounded-md bg-zinc-100 px-2 py-0.5 text-xs font-medium text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300">
                                                {{ $courseName }}
                                            </span>
                                        @endforeach
                                    </div>
                                @else
                                    <span class="text-zinc-400">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300">
                                    {{ (int) ($this->activeStudentCounts[$teacher->name] ?? 0) }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-10 text-center text-zinc-500 dark:text-zinc-400">
                                {{ __('No active teachers found.') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($this->teachers->hasPages())
            <div class="border-t border-zinc-200 px-4 py-3 dark:border-zinc-700">
                {{ $this->teachers->links() }}
            </div>
        @endif
    </div>
</div>
