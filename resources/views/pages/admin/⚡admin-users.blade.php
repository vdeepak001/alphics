<?php

use App\Models\AdminUser;
use App\Models\Course;
use App\Models\User;
use Flux\Flux;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Admin Users')] class extends Component {
    use WithPagination;

    public string $search = '';
    public string $roleFilter = '';

    public bool $showFormModal = false;
    public bool $showDeleteModal = false;

    public ?int $editingId = null;
    public ?int $deletingId = null;

    public string $name = '';
    public string $email = '';
    public string $phone_no = '';
    public string $password = '';
    public string $role = 'teacher';
    public string $type = 'full_time';
    public array $teaching_courses = [];
    public bool $active_status = true;

    public function mount(): void
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedRoleFilter(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function adminUsers()
    {
        return AdminUser::query()
            ->when($this->search !== '', function ($query) {
                $query->where(function ($q) {
                    $q->where('name', 'like', "%{$this->search}%")
                        ->orWhere('email', 'like', "%{$this->search}%")
                        ->orWhere('phone_no', 'like', "%{$this->search}%");
                });
            })
            ->when($this->roleFilter !== '', fn ($q) => $q->where('role', $this->roleFilter))
            ->orderBy('admin_user_id')
            ->paginate(20);
    }

    #[Computed]
    public function availableCourses()
    {
        return Course::query()->where('active_status', true)->orderBy('course_name')->get();
    }

    public function updatedRole(string $value): void
    {
        if ($value !== 'teacher') {
            $this->teaching_courses = [];
        }
    }

    public function openCreate(): void
    {
        $this->resetForm();
        $this->showFormModal = true;
    }

    public function openEdit(int $id): void
    {
        $adminUser = AdminUser::findOrFail($id);

        $this->editingId = $adminUser->admin_user_id;
        $this->name = $adminUser->name;
        $this->email = $adminUser->email;
        $this->phone_no = (string) ($adminUser->phone_no ?? '');
        $this->password = '';
        $this->role = $adminUser->role;
        $this->type = (string) ($adminUser->type ?? 'full_time');
        $this->teaching_courses = $adminUser->teaching_courses ?? [];
        $this->active_status = (bool) $adminUser->active_status;

        $this->resetValidation();
        $this->showFormModal = true;
    }

    public function save(): void
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('admin_users', 'email')->ignore($this->editingId, 'admin_user_id'),
            ],
            'phone_no' => ['nullable', 'string', 'max:50'],
            'password' => [$this->editingId ? 'nullable' : 'required', 'string', 'min:8'],
            'role' => ['required', Rule::in(['super_admin', 'admin', 'teacher', 'sales', 'sales_admin', 'accounts'])],
            'type' => ['nullable', Rule::in(['full_time', 'part_time', 'contract'])],
            'teaching_courses' => ['array'],
            'active_status' => ['boolean'],
        ];

        $validated = $this->validate($rules);

        $data = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone_no' => $validated['phone_no'] ?: null,
            'role' => $validated['role'],
            'type' => $validated['type'] ?: null,
            'teaching_courses' => $validated['role'] === 'teacher' ? $validated['teaching_courses'] : [],
            'active_status' => $validated['active_status'],
        ];

        if (! empty($validated['password'])) {
            $data['password'] = $validated['password'];
        }

        if ($this->editingId) {
            $adminUser = AdminUser::findOrFail($this->editingId);
            $previousEmail = $adminUser->email;
            $adminUser->update($data);

            $user = User::query()->where('email', $previousEmail)->first();
            if ($user) {
                $userData = [
                    'name' => $data['name'],
                    'email' => $data['email'],
                    'role' => $data['role'],
                ];
                if (! empty($validated['password'])) {
                    $userData['password'] = $validated['password'];
                }
                $user->update($userData);
            }

            Flux::toast(variant: 'success', text: __('Admin user updated.'));
        } else {
            AdminUser::create($data);

            User::query()->updateOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'role' => $data['role'],
                    'password' => $validated['password'],
                    'email_verified_at' => now(),
                ]
            );

            Flux::toast(variant: 'success', text: __('Admin user created.'));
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
            $adminUser = AdminUser::findOrFail($this->deletingId);
            User::query()->where('email', $adminUser->email)->where('id', '!=', auth()->id())->delete();
            $adminUser->delete();
            Flux::toast(variant: 'success', text: __('Admin user deleted.'));
        }

        $this->deletingId = null;
        $this->showDeleteModal = false;
    }

    private function resetForm(): void
    {
        $this->editingId = null;
        $this->name = '';
        $this->email = '';
        $this->phone_no = '';
        $this->password = '';
        $this->role = 'teacher';
        $this->type = 'full_time';
        $this->teaching_courses = [];
        $this->active_status = true;
        $this->resetValidation();
    }
}; ?>

<div class="space-y-6">
    <!-- Page Header Card -->
    <div class="relative overflow-hidden rounded-2xl border border-zinc-200/90 bg-white/95 p-6 shadow-sm dark:border-zinc-800 dark:bg-zinc-900/95">
        <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-amber-500 to-orange-500"></div>
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <span class="inline-flex items-center rounded-md bg-amber-50 px-2.5 py-0.5 text-xs font-medium text-amber-700 dark:bg-amber-500/15 dark:text-amber-300">{{ __('Operations • Access Control') }}</span>
                <flux:heading size="xl" class="mt-2">{{ __('Admin Users') }}</flux:heading>
                <flux:text class="mt-1">{{ __('Manage Super Admins, Online Teachers, and Sales team accounts.') }}</flux:text>
            </div>

            <flux:button variant="primary" icon="plus" wire:click="openCreate">
                {{ __('Add Admin User') }}
            </flux:button>
        </div>
    </div>

    <!-- Filters -->
    <div class="flex flex-col gap-3 rounded-2xl border border-zinc-200/90 bg-white/95 p-4 shadow-sm sm:flex-row sm:items-center dark:border-zinc-800 dark:bg-zinc-900/95">
        <div class="flex-1">
            <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" :placeholder="__('Search by name, email, or phone...')" />
        </div>
        <div class="w-full sm:w-52">
            <flux:select wire:model.live="roleFilter">
                <option value="">{{ __('All Roles') }}</option>
                <option value="super_admin">{{ __('Super Admin') }}</option>
                <option value="admin">{{ __('Admin') }}</option>
                <option value="teacher">{{ __('Teacher') }}</option>
                <option value="sales">{{ __('Sales') }}</option>
                <option value="sales_admin">{{ __('Sales Admin') }}</option>
                <option value="accounts">{{ __('Accounts') }}</option>
            </flux:select>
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
                        <th class="px-4 py-3">{{ __('Role / Type') }}</th>
                        <th class="px-4 py-3">{{ __('Teaching Courses') }}</th>
                        <th class="px-4 py-3">{{ __('Status') }}</th>
                        <th class="px-4 py-3 text-right">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                    @forelse ($this->adminUsers as $item)
                        <tr wire:key="admin-user-{{ $item->admin_user_id }}" class="hover:bg-zinc-50/70 dark:hover:bg-zinc-800/40">
                            <td class="px-4 py-3 font-mono text-xs text-zinc-500">{{ ($this->adminUsers->firstItem() ?? 1) + $loop->index }}</td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-zinc-100 text-xs font-semibold text-zinc-700 dark:bg-zinc-800 dark:text-zinc-200">
                                        {{ str($item->name)->substr(0, 2)->upper() }}
                                    </span>
                                    <div>
                                        <div class="font-medium text-zinc-900 dark:text-white">{{ $item->name }}</div>
                                        <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ $item->email }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-zinc-600 dark:text-zinc-300">{{ $item->phone_no ?: '—' }}</td>
                            <td class="px-4 py-3">
                                <span @class([
                                    'inline-flex items-center rounded-md px-2 py-0.5 text-xs font-medium',
                                    'bg-amber-50 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300' => $item->role === 'super_admin',
                                    'bg-sky-50 text-sky-700 dark:bg-sky-500/15 dark:text-sky-300' => $item->role === 'admin',
                                    'bg-indigo-50 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300' => $item->role === 'teacher',
                                    'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300' => $item->role === 'sales',
                                    'bg-teal-50 text-teal-700 dark:bg-teal-500/15 dark:text-teal-300' => $item->role === 'sales_admin',
                                    'bg-purple-50 text-purple-700 dark:bg-purple-500/15 dark:text-purple-300' => $item->role === 'accounts',
                                ])>
                                    {{ str($item->role)->replace('_', ' ')->title() }}
                                </span>
                                @if ($item->type)
                                    <span class="ml-1 text-xs text-zinc-500 dark:text-zinc-400">
                                        ({{ str($item->type)->replace('_', ' ')->title() }})
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                @if (! empty($item->teaching_courses))
                                    <div class="flex flex-wrap gap-1">
                                        @foreach ($item->teaching_courses as $courseName)
                                            <span class="rounded bg-zinc-100 px-2 py-0.5 text-xs text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300">{{ $courseName }}</span>
                                        @endforeach
                                    </div>
                                @else
                                    <span class="text-zinc-400">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                @if ($item->active_status)
                                    <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300">{{ __('Active') }}</span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-zinc-100 px-2.5 py-0.5 text-xs font-medium text-zinc-600 dark:bg-zinc-800 dark:text-zinc-400">{{ __('Inactive') }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <flux:button size="sm" variant="ghost" wire:click="openEdit({{ $item->admin_user_id }})">{{ __('Edit') }}</flux:button>
                                    <flux:button size="sm" variant="danger" wire:click="confirmDelete({{ $item->admin_user_id }})">{{ __('Delete') }}</flux:button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-14 text-center">
                                <div class="mx-auto flex max-w-sm flex-col items-center">
                                    <span class="flex size-12 items-center justify-center rounded-2xl bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-400">
                                        <flux:icon name="users" class="size-6" />
                                    </span>
                                    <p class="mt-3 text-sm font-semibold text-zinc-900 dark:text-white">{{ __('No admin users found') }}</p>
                                    <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">{{ __('Add Super Admins, Online Teachers, or Sales team members.') }}</p>
                                    <flux:button variant="primary" size="sm" icon="plus" class="mt-4" wire:click="openCreate">
                                        {{ __('Add Admin User') }}
                                    </flux:button>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($this->adminUsers->hasPages())
            <div class="border-t border-zinc-200 px-4 py-3 dark:border-zinc-800">
                {{ $this->adminUsers->links() }}
            </div>
        @endif
    </div>

    <!-- Create / Edit Modal -->
    <flux:modal wire:model="showFormModal" class="w-full max-w-3xl">
        <form wire:submit="save" class="space-y-4">
            <div>
                <flux:heading size="lg">{{ $editingId ? __('Edit Admin User') : __('Add Admin User') }}</flux:heading>
                <flux:text class="mt-1">{{ __('User credentials will be synced so they can sign in immediately.') }}</flux:text>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <flux:input wire:model="name" :label="__('Full Name')" required />
                <flux:input wire:model="email" type="email" :label="__('Email')" required />
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <flux:input wire:model="phone_no" :label="__('Phone No')" placeholder="+1 555 0100" />
                <flux:input wire:model="password" type="password" :label="$editingId ? __('New Password (optional)') : __('Password')" :required="! $editingId" viewable />
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <flux:select wire:model.live="role" :label="__('Role')" required>
                    <option value="super_admin">{{ __('Super Admin') }}</option>
                    <option value="admin">{{ __('Admin') }}</option>
                    <option value="teacher">{{ __('Teacher') }}</option>
                    <option value="sales">{{ __('Sales') }}</option>
                    <option value="sales_admin">{{ __('Sales Admin') }}</option>
                    <option value="accounts">{{ __('Accounts') }}</option>
                </flux:select>

                <flux:select wire:model="type" :label="__('Type')">
                    <option value="full_time">{{ __('Full Time') }}</option>
                    <option value="part_time">{{ __('Part Time') }}</option>
                    <option value="contract">{{ __('Contract') }}</option>
                </flux:select>
            </div>

            @if ($role === 'teacher')
                <div>
                    <flux:label>{{ __('Teaching Courses (by Category) (Optional)') }}</flux:label>
                    <div class="mt-2 max-h-52 space-y-3 overflow-y-auto rounded-lg border border-zinc-200 p-3 dark:border-zinc-700">
                        @php
                            $groupedCourses = $this->availableCourses->groupBy('category');
                        @endphp
                        @forelse ($groupedCourses as $category => $courses)
                            <div>
                                <p class="mb-1.5 text-xs font-semibold tracking-wider text-zinc-500 uppercase dark:text-zinc-400">
                                    {{ $category ?: __('General') }}
                                </p>
                                <div class="grid gap-2 sm:grid-cols-2">
                                    @foreach ($courses as $course)
                                        <label class="flex items-center gap-2 text-sm text-zinc-700 dark:text-zinc-300">
                                            <input type="checkbox" value="{{ $course->course_name }}" wire:model="teaching_courses" class="rounded border-zinc-300 text-indigo-600 focus:ring-indigo-500">
                                            <span>{{ $course->course_name }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @empty
                            <p class="text-xs text-zinc-500">{{ __('Create courses first to assign them to teachers.') }}</p>
                        @endforelse
                    </div>
                </div>
            @endif

            <flux:checkbox wire:model="active_status" :label="__('Active Status')" />

            <div class="flex justify-end gap-2 pt-2">
                <flux:button variant="ghost" type="button" wire:click="$set('showFormModal', false)">{{ __('Cancel') }}</flux:button>
                <flux:button variant="primary" type="submit">{{ $editingId ? __('Update') : __('Create') }}</flux:button>
            </div>
        </form>
    </flux:modal>

    <!-- Delete Confirmation Modal -->
    <flux:modal wire:model="showDeleteModal" class="max-w-sm">
        <div class="space-y-4">
            <flux:heading size="lg">{{ __('Delete Admin User?') }}</flux:heading>
            <flux:text>{{ __('This will permanently remove the admin user record.') }}</flux:text>
            <div class="flex justify-end gap-2">
                <flux:button variant="ghost" wire:click="$set('showDeleteModal', false)">{{ __('Cancel') }}</flux:button>
                <flux:button variant="danger" wire:click="delete">{{ __('Delete') }}</flux:button>
            </div>
        </div>
    </flux:modal>
</div>
