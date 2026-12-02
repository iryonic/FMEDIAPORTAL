@extends('layouts.app')

@section('title', 'Team Members')
@section('page_title', 'Team Members')

@section('content')
<div x-data="{
        createModal: false,
        editModal: false,
        selectedUser: null,
        selectedUserRole: 'Creator',
        openEdit(userObj, roleName) {
            this.selectedUser = userObj;
            this.selectedUserRole = roleName || 'Creator';
            this.editModal = true;
        }
     }"
     class="space-y-6">

    <x-ui.page-header
        title="Team directory"
        description="Manage employee accounts, system roles, and access status">
        <x-slot:actions>
            @can('users.create')
            <button type="button" @click="createModal = true" class="btn-base btn-primary btn-mobile-touch w-full sm:w-auto">
                <i data-lucide="user-plus" class="w-4 h-4"></i>
                <span>Add member</span>
            </button>
            @endcan
        </x-slot:actions>
    </x-ui.page-header>

    <!-- Search & Role Filters -->
    <form action="{{ route('team.index') }}" method="GET" class="hub-card p-3.5 sm:p-4 flex flex-col sm:flex-row sm:items-center gap-3">
        <div class="relative flex-1 min-w-0">
            <i data-lucide="search" class="w-4 h-4 text-[#71717A] absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
            <input type="text"
                   name="search"
                   value="{{ request('search') }}"
                   aria-label="Search team members"
                   class="form-input pl-9"
                   placeholder="Search name or email">
        </div>

        <select name="role" onchange="this.form.submit()" aria-label="Filter by role" class="form-input sm:w-auto">
            <option value="">All roles</option>
            <option value="Super Admin" {{ request('role') === 'Super Admin' ? 'selected' : '' }}>Super Admin</option>
            <option value="Admin" {{ request('role') === 'Admin' ? 'selected' : '' }}>Admin</option>
            <option value="Creator" {{ request('role') === 'Creator' ? 'selected' : '' }}>Creator</option>
        </select>
    </form>

    <!-- Desktop & Tablet Table -->
    <div class="hidden md:block hub-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-[#E4E4E7] bg-[#F4F4F5] text-[#52525B] text-[12px] font-medium">
                        <th class="py-3 px-4">Member</th>
                        <th class="py-3 px-4">Role title</th>
                        <th class="py-3 px-4">System role</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4">Last activity</th>
                        <th class="py-3 px-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E4E4E7] text-[13px]">
                    @foreach($users as $emp)
                    @php $rName = $emp->getRoleNames()->first(); @endphp
                    <tr class="hover:bg-[#FFFBEB] transition-colors">
                        <td class="py-3.5 px-4">
                            <div class="flex items-center gap-3">
                                <img src="{{ $emp->avatar_url }}" alt="" class="w-8 h-8 rounded-full object-cover border border-[#E4E4E7] shrink-0">
                                <div class="min-w-0">
                                    <span class="font-semibold text-[#111114] block truncate">{{ $emp->name }}</span>
                                    <span class="text-[#52525B] block text-[12px] truncate">{{ $emp->email }}</span>
                                </div>
                            </div>
                        </td>
                        <td class="py-3.5 px-4 text-[#52525B]">
                            {{ $emp->role_title ?: 'Staff' }}
                        </td>
                        <td class="py-3.5 px-4">
                            <span class="text-[12px] font-medium inline-flex items-center gap-1.5
                                {{ $rName === 'Super Admin' ? 'text-[#111114] font-semibold' : 'text-[#52525B]' }}">
                                @if($rName === 'Super Admin')<span class="w-1.5 h-1.5 rounded-full bg-[#FFD426]" aria-hidden="true"></span>@endif
                                {{ $rName ?? 'User' }}
                            </span>
                        </td>
                        <td class="py-3.5 px-4">
                            <x-ui.status-badge :status="$emp->status" />
                        </td>
                        <td class="py-3.5 px-4 text-[#52525B] tabular-nums">
                            {{ $emp->last_login_at ? $emp->last_login_at->diffForHumans() : 'Never' }}
                        </td>
                        <td class="py-3.5 px-4 text-right whitespace-nowrap">
                            <div class="inline-flex items-center justify-end gap-1.5">
                                @can('update', $emp)
                                <button type="button"
                                        @click="openEdit({{ json_encode($emp) }}, {{ json_encode($rName) }})"
                                        class="btn-icon !w-8 !h-8"
                                        aria-label="Edit {{ $emp->name }}"
                                        title="Edit">
                                    <i data-lucide="edit-2" class="w-4 h-4"></i>
                                </button>

                                <form action="{{ route('team.toggle-status', $emp) }}" method="POST" class="inline">
                                    @csrf
                                    <button type="submit"
                                            class="btn-icon !w-8 !h-8 {{ $emp->status === 'active' ? '!text-[#A16207] hover:!bg-[#FEF9C3]' : '!text-[#15803D] hover:!bg-[#ECFDF5]' }}"
                                            aria-label="{{ $emp->status === 'active' ? 'Deactivate' : 'Activate' }} {{ $emp->name }}"
                                            title="{{ $emp->status === 'active' ? 'Deactivate' : 'Activate' }}">
                                        <i data-lucide="{{ $emp->status === 'active' ? 'user-x' : 'user-check' }}" class="w-4 h-4"></i>
                                    </button>
                                </form>

                                <form action="{{ route('team.reset-password', $emp) }}" method="POST" class="inline"
                                      data-confirm="Send or reset password for {{ $emp->name }}?"
                                      data-confirm-title="Reset password">
                                    @csrf
                                    <button type="submit"
                                            class="btn-icon !w-8 !h-8"
                                            aria-label="Reset password for {{ $emp->name }}"
                                            title="Reset password">
                                        <i data-lucide="key" class="w-4 h-4"></i>
                                    </button>
                                </form>
                                @endcan

                                @can('delete', $emp)
                                <form action="{{ route('team.destroy', $emp) }}" method="POST" class="inline"
                                      data-confirm="Delete account for {{ $emp->name }} permanently?"
                                      data-confirm-title="Delete account">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="btn-icon !w-8 !h-8 !text-[#DC2626] hover:!bg-[#FEF2F2]"
                                            aria-label="Delete {{ $emp->name }}"
                                            title="Delete">
                                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                                    </button>
                                </form>
                                @endcan
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if($users->hasPages())
        <div class="p-4 border-t border-[#E4E4E7] bg-[#F4F4F5]">{{ $users->links() }}</div>
        @endif
    </div>

    <!-- Mobile Stacked Cards (< md) -->
    <div class="md:hidden space-y-3">
        @foreach($users as $emp)
        @php $rName = $emp->getRoleNames()->first(); @endphp
        <div class="hub-card p-4 space-y-3">
            <div class="flex items-start justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <img src="{{ $emp->avatar_url }}" alt="" class="w-10 h-10 rounded-full object-cover border border-[#E4E4E7] shrink-0">
                    <div class="min-w-0">
                        <h3 class="text-[14px] font-semibold text-[#111114] truncate">{{ $emp->name }}</h3>
                        <span class="text-[12px] text-[#52525B] block truncate">{{ $emp->email }}</span>
                    </div>
                </div>
                <x-ui.status-badge :status="$emp->status" />
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2 text-[12px]">
                <span class="font-medium {{ $rName === 'Super Admin' ? 'text-[#111114] font-semibold' : 'text-[#52525B]' }}">
                    {{ $rName ?? 'User' }}
                </span>
                <span class="text-[#52525B]">{{ $emp->role_title ?: 'Staff' }}</span>
            </div>

            <div class="pt-3 border-t border-[#E4E4E7] flex items-center justify-between gap-2">
                <span class="text-[11px] text-[#71717A] tabular-nums">
                    Active {{ $emp->last_login_at ? $emp->last_login_at->diffForHumans() : 'Never' }}
                </span>

                <div class="flex items-center gap-1.5">
                    @can('update', $emp)
                    <button type="button" @click="openEdit({{ json_encode($emp) }}, {{ json_encode($rName) }})" class="btn-base btn-secondary btn-sm">
                        Edit
                    </button>
                    <form action="{{ route('team.toggle-status', $emp) }}" method="POST">
                        @csrf
                        <button type="submit" class="btn-icon !w-9 !h-9" aria-label="Toggle active status">
                            <i data-lucide="{{ $emp->status === 'active' ? 'user-x' : 'user-check' }}" class="w-4 h-4"></i>
                        </button>
                    </form>
                    @endcan
                    @can('delete', $emp)
                    <form action="{{ route('team.destroy', $emp) }}" method="POST"
                          data-confirm="Delete account for {{ $emp->name }} permanently?"
                          data-confirm-title="Delete account">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn-icon !w-9 !h-9 !text-[#DC2626]" aria-label="Delete user">
                            <i data-lucide="trash-2" class="w-4 h-4"></i>
                        </button>
                    </form>
                    @endcan
                </div>
            </div>
        </div>
        @endforeach

        @if($users->hasPages())
        <div>{{ $users->links() }}</div>
        @endif
    </div>

    <!-- CREATE USER MODAL -->
    <x-ui.modal show="createModal" title="Add team member" description="Provision a new employee workspace account." size="sm">
        <form id="create-user-form" action="{{ route('team.store') }}" method="POST" class="space-y-3.5" data-single-submit>
            @csrf
            <div>
                <label for="create_name" class="form-label">Full name <span class="text-[#DC2626]">*</span></label>
                <input id="create_name" type="text" name="name" required class="form-input">
            </div>
            <div>
                <label for="create_email" class="form-label">Email address <span class="text-[#DC2626]">*</span></label>
                <input id="create_email" type="email" name="email" required class="form-input">
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="create_role" class="form-label">System role <span class="text-[#DC2626]">*</span></label>
                    <select id="create_role" name="role" required class="form-input">
                        <option value="Creator">Creator</option>
                        @if(auth()->user()->hasRole('Super Admin'))
                            <option value="Admin">Admin</option>
                        @endif
                    </select>
                </div>
                <div>
                    <label for="create_role_title" class="form-label">Role title</label>
                    <input id="create_role_title" type="text" name="role_title" placeholder="e.g. Motion Designer" class="form-input">
                </div>
            </div>
            <div>
                <x-ui.password-input
                    id="create_password"
                    name="password"
                    label="Initial password"
                    autocomplete="new-password"
                    :required="true"
                    :minlength="8"
                    hint="Min 8 chars with uppercase, lowercase, number, and symbol."
                    placeholder="Minimum 8 characters" />
            </div>
        </form>

        <x-slot:footer>
            <button type="button" @click="createModal = false" class="btn-base btn-secondary btn-mobile-touch w-full sm:w-auto">Cancel</button>
            <button type="submit" form="create-user-form" class="btn-base btn-primary btn-mobile-touch w-full sm:w-auto">Create member</button>
        </x-slot:footer>
    </x-ui.modal>

    <!-- EDIT USER MODAL -->
    <x-ui.modal show="editModal" title="Edit member profile" size="sm">
        <form id="edit-user-form" :action="'/team/' + (selectedUser ? selectedUser.id : '')" method="POST" class="space-y-3.5" data-single-submit>
            @csrf
            @method('PUT')
            <div>
                <label for="edit_name" class="form-label">Full name <span class="text-[#DC2626]">*</span></label>
                <input id="edit_name" type="text" name="name" :value="selectedUser ? selectedUser.name : ''" required class="form-input">
            </div>
            <div>
                <label for="edit_email" class="form-label">Email address <span class="text-[#DC2626]">*</span></label>
                <input id="edit_email" type="email" name="email" :value="selectedUser ? selectedUser.email : ''" required class="form-input">
            </div>
            <div>
                <label for="edit_role_title" class="form-label">Role title</label>
                <input id="edit_role_title" type="text" name="role_title" :value="selectedUser ? selectedUser.role_title : ''" class="form-input">
            </div>

            @if(auth()->user()->hasRole('Super Admin'))
            <div>
                <label for="edit_role" class="form-label">System role</label>
                <select id="edit_role" name="role" x-model="selectedUserRole" class="form-input">
                    <option value="Creator">Creator</option>
                    <option value="Admin">Admin</option>
                    <option value="Super Admin">Super Admin</option>
                </select>
            </div>
            @endif
        </form>

        <x-slot:footer>
            <button type="button" @click="editModal = false" class="btn-base btn-secondary btn-mobile-touch w-full sm:w-auto">Cancel</button>
            <button type="submit" form="edit-user-form" class="btn-base btn-primary btn-mobile-touch w-full sm:w-auto">Save changes</button>
        </x-slot:footer>
    </x-ui.modal>

</div>
@endsection
