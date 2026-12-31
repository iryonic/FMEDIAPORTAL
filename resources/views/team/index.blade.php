@extends('layouts.app')

@section('title', 'Team Directory')
@section('page_title', 'Team Directory')

@section('content')
@php
    $canInviteAny = auth()->user()?->can('create', [\App\Models\User::class, 'Creator']);
    $isSuperAdmin = auth()->user()->hasRole('Super Admin');

    $roleOpts = ['' => 'All roles'];
    foreach ($roles as $role) {
        $roleOpts[$role->name] = $role->name;
    }

    $statusOpts = [
        '' => 'All statuses',
        'active' => 'Active',
        'inactive' => 'Inactive',
        'suspended' => 'Suspended',
    ];

    $createRoleOpts = $isSuperAdmin
        ? ['Admin' => 'Admin (Reviewer & Publisher)', 'Creator' => 'Creator (Studio & Drafts)']
        : ['Creator' => 'Creator (Studio & Drafts)'];

    $allStaffMeta = \App\Models\User::with('roles:id,name')->get(['id', 'status']);
    $teamTotalCount = $allStaffMeta->count();
    $teamActiveCount = $allStaffMeta->where('status', 'active')->count();
    $teamAdminCount = $allStaffMeta->filter(fn ($u) => $u->roles->contains(fn ($r) => in_array($r->name, ['Super Admin', 'Admin'], true)))->count();
    $teamCreatorCount = $allStaffMeta->filter(fn ($u) => $u->roles->contains('name', 'Creator'))->count();
    $selectableMemberIds = $users->getCollection()
        ->filter(fn ($m) => $m->id !== auth()->id() && !($m->hasRole('Super Admin') && !$isSuperAdmin))
        ->pluck('id')
        ->map(fn ($id) => (int) $id)
        ->values();

    $editableRolesData = [];
    foreach ($roles as $r) {
        $editableRolesData[$r->id] = [
            'id' => $r->id,
            'name' => $r->name,
            'permissions' => $r->permissions->pluck('name')->values()->all(),
            'updateUrl' => route('team.roles.permissions.update', $r),
            'saving' => false,
        ];
    }
@endphp

<div class="space-y-6 pb-20 md:pb-8"
     x-data="{
        inviteOpen: {{ ($errors->any() && old('_modal') === 'invite') ? 'true' : 'false' }},
        editOpen: false,
        matrixOpen: false,
        selectedIds: [],
        pageIds: @js($selectableMemberIds),
        rolesState: @js($editableRolesData),
        activeRoleTab: '{{ optional($roles->firstWhere('name', 'Admin') ?? $roles->first())->id }}',
        toggleSelect(id) {
            if (this.selectedIds.includes(id)) this.selectedIds = this.selectedIds.filter(x => x !== id);
            else this.selectedIds.push(id);
        },
        isAllSelected() {
            return this.pageIds.length > 0 && this.pageIds.every(id => this.selectedIds.includes(id));
        },
        isIndeterminate() {
            return this.selectedIds.length > 0 && !this.isAllSelected();
        },
        toggleSelectAllPage() {
            this.selectedIds = this.isAllSelected() ? [] : [...this.pageIds];
        },
        submitBulk(actionName) {
            if (!this.selectedIds.length) return;
            this.$refs.teamBulkAction.value = actionName;
            this.$refs.teamBulkForm.submit();
        },
        toggleRolePerm(roleId, permName) {
            const r = this.rolesState[roleId];
            if (!r || r.name === 'Super Admin') return;
            if (r.permissions.includes(permName)) {
                r.permissions = r.permissions.filter(p => p !== permName);
            } else {
                r.permissions.push(permName);
            }
        },
        async saveRolePermissions(roleId) {
            const r = this.rolesState[roleId];
            if (!r || r.name === 'Super Admin' || r.saving) return;
            r.saving = true;
            try {
                const token = document.querySelector('meta[name=csrf-token]')?.content || '';
                const res = await fetch(r.updateUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': token,
                    },
                    body: JSON.stringify({ permissions: r.permissions }),
                });
                const payload = await res.json().catch(() => ({}));
                if (res.ok && payload.success !== false) {
                    if (Array.isArray(payload.permissions)) {
                        r.permissions = payload.permissions;
                    }
                    window.AppToast?.show(payload.message || 'Role permissions saved.', 'success');
                } else {
                    window.AppToast?.show(payload.message || 'Unable to update role permissions.', 'error');
                }
            } catch (e) {
                window.AppToast?.show('Network error while saving role permissions.', 'error');
            } finally {
                r.saving = false;
            }
        },
        editBaseUrl: '{{ route('team.update', '__ID__') }}',
        editAction: '',
        editForm: {
            id: null,
            name: '',
            email: '',
            role: 'Creator',
            role_title: '',
            phone: '',
            status: 'active',
            is_self: false
        },
        openEdit(member) {
            this.editForm = Object.assign({
                id: null, name: '', email: '', role: 'Creator', role_title: '', phone: '', status: 'active', is_self: false
            }, member);
            this.editAction = this.editBaseUrl.replace('__ID__', member.id);
            this.editOpen = true;
        }
     }">

    <x-ui.page-header title="Team directory"
                      description="Manage workspace access levels, employee profiles, and permission boundaries.">
        <x-slot:actions>
            <div data-tab-glide="segmented" class="inline-flex p-1 rounded-[8px] bg-primary-soft dark:bg-[#141418] border border-[#E5E7F0] dark:border-[#26262C]">
                <a href="{{ route('team.index') }}"
                   aria-current="page"
                   class="px-3 py-1.5 rounded-[6px] bg-white dark:bg-[#0B0B0D] text-primary dark:text-primary-dark-text text-[12.5px] font-medium inline-flex items-center">
                    Staff directory
                </a>
                <a href="{{ route('team.creators') }}"
                   aria-current="false"
                   class="px-3 py-1.5 rounded-[6px] text-[#5D6078] dark:text-[#A1A1B5] hover:text-[#1D1E2C] dark:hover:text-[#F4F5FF] text-[12.5px] font-medium inline-flex items-center">
                    Creator pipeline
                </a>
            </div>
            @if($isSuperAdmin)
                <a href="{{ route('team.permissions') }}" class="btn-base btn-soft btn-sm">
                    <x-ui.icon name="lock" class="w-4 h-4" />
                    <span>Permission sets</span>
                </a>
            @endif
            <button type="button" @click="matrixOpen = true" class="btn-base btn-secondary btn-sm">
                <x-ui.icon name="shield" class="w-4 h-4 text-primary-ink dark:text-primary-dark-text" />
                <span>{{ $isSuperAdmin ? 'Roles & permissions' : 'Permissions matrix' }}</span>
            </button>
            @if($canInviteAny)
                <button type="button" @click="inviteOpen = true" class="btn-base btn-primary btn-sm">
                    <x-ui.icon name="user-plus" class="w-4 h-4" />
                    <span>Add team member</span>
                </button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <!-- Role & Status Filter Chips -->
    <div class="flex flex-wrap items-center gap-2 text-[12.5px] text-[#5D6078] dark:text-[#A1A1B5] px-0.5 tabular-nums">
        <a href="{{ route('team.index') }}"
           class="inline-flex items-center gap-1.5 px-3 py-1 rounded-[6px] border transition-colors {{ !request()->filled('role') && !request()->filled('status') ? 'bg-primary-soft dark:bg-primary-soft border-primary-border dark:border-primary-border text-primary dark:text-primary-dark-text font-medium' : 'bg-white dark:bg-[#0B0B0D] border-[#E5E7F0] dark:border-[#26262C] hover:border-primary-border' }}">
            <span class="font-semibold">{{ $teamTotalCount }}</span> staff
        </a>
        <a href="{{ route('team.index', ['status' => 'active']) }}"
           class="inline-flex items-center gap-1.5 px-3 py-1 rounded-[6px] border transition-colors {{ request('status') === 'active' ? 'bg-[#ECFDF5] dark:bg-[#06281D] border-[#A7F3D0] dark:border-[#0E4A35] text-[#00865A] dark:text-[#34D399] font-medium' : 'bg-white dark:bg-[#0B0B0D] border-[#E5E7F0] dark:border-[#26262C] hover:border-primary-border' }}">
            <span class="font-semibold">{{ $teamActiveCount }}</span> active
        </a>
        <a href="{{ route('team.index', ['role' => 'Admin']) }}"
           class="inline-flex items-center gap-1.5 px-3 py-1 rounded-[6px] border transition-colors {{ request('role') === 'Admin' ? 'bg-[#EFF6FF] dark:bg-[#0C1E3A] border-[#BFDBFE] dark:border-[#1E3A68] text-[#1D4ED8] dark:text-[#60A5FA] font-medium' : 'bg-white dark:bg-[#0B0B0D] border-[#E5E7F0] dark:border-[#26262C] hover:border-primary-border' }}">
            <span class="font-semibold">{{ $teamAdminCount }}</span> admins
        </a>
        <a href="{{ route('team.index', ['role' => 'Creator']) }}"
           class="inline-flex items-center gap-1.5 px-3 py-1 rounded-[6px] border transition-colors {{ request('role') === 'Creator' ? 'bg-primary-soft dark:bg-primary-soft border-primary-border dark:border-primary-border text-primary dark:text-primary-dark-text font-medium' : 'bg-white dark:bg-[#0B0B0D] border-[#E5E7F0] dark:border-[#26262C] hover:border-primary-border' }}">
            <span class="font-semibold">{{ $teamCreatorCount }}</span> creators
        </a>
    </div>

    <!-- Search & Filters -->
    <x-ui.filter-bar action="{{ route('team.index') }}"
                     search-placeholder="Search staff by name, email, or title..."
                     :reset-href="route('team.index')"
                     :has-active-filter="request()->hasAny(['search', 'role', 'status'])">
        <div class="w-full sm:w-44">
            <x-ui.select name="role"
                         :value="request('role', '')"
                         :options="$roleOpts"
                         placeholder="All roles"
                         :submit-on-change="true" />
        </div>
        <div class="w-full sm:w-40">
            <x-ui.select name="status"
                         :value="request('status', '')"
                         :options="$statusOpts"
                         placeholder="All statuses"
                         :submit-on-change="true" />
        </div>
    </x-ui.filter-bar>

    <!-- Directory Content -->
    @if($users->isEmpty())
        <x-ui.empty-state
            icon="users"
            title="No team members match these filters"
            description="Adjust your role or search query, or add a new workspace colleague.">
            @if($canInviteAny)
                <x-slot:action>
                    <button type="button" @click="inviteOpen = true" class="btn-base btn-primary btn-sm">
                        <x-ui.icon name="user-plus" class="w-4 h-4" />
                        <span>Add team member</span>
                    </button>
                </x-slot:action>
            @endif
        </x-ui.empty-state>
    @else
        <!-- Desktop & Tablet Data Table -->
        <div class="hidden md:block hub-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th class="w-10 !px-3">
                                @if($selectableMemberIds->isNotEmpty())
                                    <x-ui.checkbox ::checked="isAllSelected()" ::indeterminate.prop="isIndeterminate()" @change="toggleSelectAllPage()" aria-label="Select all eligible members" />
                                @endif
                            </th>
                            <th>Member</th>
                            <th class="!px-3">Role &amp; scope</th>
                            <th class="!px-3">Status</th>
                            <th class="!px-3">Last active</th>
                            <th class="text-right !pl-3">Manage</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($users as $member)
                            @php
                                $primaryRole = $member->roles->first()?->name ?? 'Creator';
                                $initials = collect(explode(' ', trim($member->name)))
                                    ->filter()
                                    ->take(2)
                                    ->map(fn ($w) => strtoupper(substr($w, 0, 1)))
                                    ->join('') ?: 'U';
                                $hasAvatarFile = $member->avatar && file_exists(public_path('storage/' . $member->avatar));
                                $rolePillClass = match ($primaryRole) {
                                    'Super Admin' => 'bg-primary-soft text-primary border-primary-border dark:bg-primary-soft dark:text-primary-dark-text dark:border-primary-border',
                                    'Admin' => 'bg-[#EFF6FF] text-[#1D4ED8] border-[#BFDBFE] dark:bg-[#0C1E3A] dark:text-[#60A5FA] dark:border-[#1E3A68]',
                                    default => 'bg-[#ECFDF5] text-[#00865A] border-[#A7F3D0] dark:bg-[#06281D] dark:text-[#34D399] dark:border-[#0E4A35]',
                                };
                                $roleIcon = match ($primaryRole) {
                                    'Super Admin' => 'crown',
                                    'Admin' => 'shield-check',
                                    default => 'pen-tool',
                                };
                                $roleScope = match ($primaryRole) {
                                    'Super Admin' => 'Full platform governance',
                                    'Admin' => 'Review, publish & CMS',
                                    default => 'Studio & drafts',
                                };
                                $memberPayload = [
                                    'id' => $member->id,
                                    'name' => $member->name,
                                    'email' => $member->email,
                                    'role' => $primaryRole,
                                    'role_title' => $member->role_title ?? '',
                                    'phone' => $member->phone ?? '',
                                    'status' => $member->status ?? 'active',
                                    'is_self' => $member->id === auth()->id(),
                                ];
                                $canSelectMember = $member->id !== auth()->id()
                                    && !($member->hasRole('Super Admin') && !$isSuperAdmin)
                                    && (auth()->user()->can('update', $member) || auth()->user()->can('delete', $member));
                            @endphp
                            <tr :class="selectedIds.includes({{ $member->id }}) ? 'bg-primary-soft/45 dark:bg-primary-soft' : ''">
                                <td class="w-10 !px-3">
                                    @if($canSelectMember)
                                        <x-ui.checkbox ::checked="selectedIds.includes({{ $member->id }})"
                                                       @change="toggleSelect({{ $member->id }})"
                                                       aria-label="Select {{ $member->name }}" />
                                    @endif
                                </td>
                                <td>
                                    <div class="flex items-center gap-3 min-w-0">
                                        <x-ui.avatar :user="$member" size="lg" rounded="rounded-[8px]" :live-self="$member->id === auth()->id()" />
                                        <div class="min-w-0 max-w-[240px] overflow-hidden">
                                            <div class="flex items-center gap-2">
                                                <span class="font-medium text-[13.5px] text-[#1D1E2C] dark:text-[#F4F5FF] truncate">{{ $member->name }}</span>
                                                @if($member->id === auth()->id())
                                                    <span class="px-1.5 py-0.5 rounded-[4px] bg-primary-soft dark:bg-primary-soft border border-primary-border dark:border-primary-border text-primary dark:text-primary-dark-text text-[10.5px] font-medium leading-none shrink-0">You</span>
                                                @endif
                                            </div>
                                            <div class="text-[12px] text-[#5D6078] dark:text-[#A1A1B5] truncate mt-0.5">
                                                {{ $member->email }}
                                                @if($member->role_title)
                                                    <span>&middot; {{ $member->role_title }}</span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="!px-3">
                                    <div class="space-y-0.5">
                                        <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-[6px] border text-[11.5px] font-medium whitespace-nowrap {{ $rolePillClass }}">
                                            <x-ui.icon :name="$roleIcon" class="w-3 h-3 shrink-0" />
                                            <span>{{ $primaryRole }}</span>
                                        </span>
                                        <span class="hidden 2xl:block text-[11px] text-[#5D6078] dark:text-[#8E92A6] pl-0.5 whitespace-nowrap">{{ $roleScope }}</span>
                                    </div>
                                </td>
                                <td class="!px-3">
                                    <x-ui.status-badge :status="$member->status ?? 'active'" />
                                </td>
                                <td class="!px-3">
                                    @if($member->last_login_at)
                                        <span class="text-[12.5px] font-medium text-[#1D1E2C] dark:text-[#F4F5FF] whitespace-nowrap block">{{ $member->last_login_at->diffForHumans() }}</span>
                                        <span class="text-[11px] text-[#5D6078] dark:text-[#8E92A6] tabular-nums block">{{ $member->last_login_at->format('M j, Y') }}</span>
                                    @else
                                        <span class="text-[12px] text-[#8E92A6] whitespace-nowrap">Never signed in</span>
                                    @endif
                                </td>
                                <td class="text-right">
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        @can('update', $member)
                                            @if($member->id !== auth()->id() && !($member->hasRole('Super Admin') && !$isSuperAdmin))
                                                <form action="{{ route('team.toggle-status', $member) }}" method="POST"
                                                      data-confirm="{{ $member->status === 'active' ? 'Deactivate' : 'Activate' }} {{ $member->name }}'s access?"
                                                      data-confirm-title="Update account status">
                                                    @csrf
                                                    <button type="submit"
                                                            class="btn-icon !w-8 !h-8"
                                                            title="{{ $member->status === 'active' ? 'Deactivate' : 'Reactivate' }}"
                                                            aria-label="{{ $member->status === 'active' ? 'Deactivate' : 'Reactivate' }} {{ $member->name }}">
                                                        <x-ui.icon :name="$member->status === 'active' ? 'user-minus' : 'user-check'" class="w-4 h-4" />
                                                    </button>
                                                </form>
                                            @endif
                                        @endcan

                                        @can('resetPassword', $member)
                                            <form action="{{ route('team.reset-password', $member) }}" method="POST"
                                                  data-confirm="Generate a new temporary password for {{ $member->name }} and log them out?"
                                                  data-confirm-title="Reset temporary password">
                                                @csrf
                                                <button type="submit"
                                                        class="btn-icon !w-8 !h-8"
                                                        title="Generate temporary password"
                                                        aria-label="Reset password for {{ $member->name }}">
                                                    <x-ui.icon name="key-round" class="w-4 h-4" />
                                                </button>
                                            </form>
                                        @endcan

                                        @can('delete', $member)
                                            <form action="{{ route('team.destroy', $member) }}" method="POST"
                                                  data-confirm="Permanently remove {{ $member->name }} from this workspace?"
                                                  data-confirm-title="Delete team member">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                        class="btn-icon !w-8 !h-8 hover:!text-[#D92D20] hover:!bg-[#FEF3F2] hover:!border-[#FECACA]"
                                                        title="Delete member"
                                                        aria-label="Delete {{ $member->name }}">
                                                    <x-ui.icon name="trash-2" class="w-4 h-4" />
                                                </button>
                                            </form>
                                        @endcan

                                        @if($isSuperAdmin && !$member->hasRole('Super Admin'))
                                            <a href="{{ route('team.permissions', ['user' => $member->id]) }}"
                                               class="btn-icon !w-8 !h-8"
                                               title="Manage permission set & menus"
                                               aria-label="Manage permissions for {{ $member->name }}">
                                                <x-ui.icon name="lock" class="w-4 h-4 text-primary-ink dark:text-primary-dark-text" />
                                            </a>
                                        @endif

                                        @can('update', $member)
                                            <button type="button"
                                                    @click="openEdit(@js($memberPayload))"
                                                    class="btn-base btn-secondary btn-sm ml-1">
                                                <x-ui.icon name="pencil" class="w-3.5 h-3.5 text-primary dark:text-primary-dark-text" />
                                                <span>Edit</span>
                                            </button>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Mobile Directory (< md) -->
        <div class="grid grid-cols-1 gap-3 md:hidden">
            @foreach($users as $member)
                @php
                    $primaryRole = $member->roles->first()?->name ?? 'Creator';
                    $initials = collect(explode(' ', trim($member->name)))
                        ->filter()
                        ->take(2)
                        ->map(fn ($w) => strtoupper(substr($w, 0, 1)))
                        ->join('') ?: 'U';
                    $hasAvatarFile = $member->avatar && file_exists(public_path('storage/' . $member->avatar));
                    $rolePillClass = match ($primaryRole) {
                        'Super Admin' => 'bg-primary-soft text-primary border-primary-border dark:bg-primary-soft dark:text-primary-dark-text dark:border-primary-border',
                        'Admin' => 'bg-[#EFF6FF] text-[#1D4ED8] border-[#BFDBFE] dark:bg-[#0C1E3A] dark:text-[#60A5FA] dark:border-[#1E3A68]',
                        default => 'bg-[#ECFDF5] text-[#00865A] border-[#A7F3D0] dark:bg-[#06281D] dark:text-[#34D399] dark:border-[#0E4A35]',
                    };
                    $memberPayload = [
                        'id' => $member->id,
                        'name' => $member->name,
                        'email' => $member->email,
                        'role' => $primaryRole,
                        'role_title' => $member->role_title ?? '',
                        'phone' => $member->phone ?? '',
                        'status' => $member->status ?? 'active',
                        'is_self' => $member->id === auth()->id(),
                    ];
                    $canSelectMember = $member->id !== auth()->id()
                        && !($member->hasRole('Super Admin') && !$isSuperAdmin)
                        && (auth()->user()->can('update', $member) || auth()->user()->can('delete', $member));
                @endphp
                <div class="hub-card p-4 space-y-3" :class="selectedIds.includes({{ $member->id }}) ? 'ring-2 ring-primary border-primary' : ''">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            @if($canSelectMember)
                                <x-ui.checkbox ::checked="selectedIds.includes({{ $member->id }})"
                                               @change="toggleSelect({{ $member->id }})"
                                               aria-label="Select {{ $member->name }}"
                                               wrapperClass="shrink-0" />
                            @endif
                            <x-ui.avatar :user="$member" size="xl" rounded="rounded-[8px]" :live-self="$member->id === auth()->id()" />
                            <div class="min-w-0">
                                <div class="text-[14px] font-semibold text-[#1D1E2C] dark:text-[#F4F5FF] truncate">
                                    {{ $member->name }}
                                    @if($member->id === auth()->id()) <span class="text-primary dark:text-primary-dark-text text-[11px]">(You)</span> @endif
                                </div>
                                <div class="text-[12px] text-[#5D6078] dark:text-[#A1A1B5] truncate">{{ $member->email }}</div>
                            </div>
                        </div>
                        <x-ui.status-badge :status="$member->status ?? 'active'" />
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 text-[12px]">
                        <span class="inline-flex items-center px-2 py-0.5 rounded-[6px] border font-medium {{ $rolePillClass }}">
                            {{ $primaryRole }}
                        </span>
                        <span class="text-[#5D6078] dark:text-[#A1A1B5]">
                            {{ $member->last_login_at ? 'Active ' . $member->last_login_at->diffForHumans() : 'Never signed in' }}
                        </span>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 pt-3 border-t border-[#E5E7F0] dark:border-[#26262C]">
                        @can('update', $member)
                            <button type="button" @click="openEdit(@js($memberPayload))" class="btn-base btn-secondary btn-sm flex-1">
                                <x-ui.icon name="pencil" class="w-3.5 h-3.5" />
                                <span>Edit</span>
                            </button>
                            @if($member->id !== auth()->id() && !($member->hasRole('Super Admin') && !$isSuperAdmin))
                                <form action="{{ route('team.toggle-status', $member) }}" method="POST"
                                      data-confirm="{{ $member->status === 'active' ? 'Deactivate' : 'Activate' }} {{ $member->name }}'s access?"
                                      data-confirm-title="Update account status">
                                    @csrf
                                    <button type="submit" class="btn-base btn-secondary btn-sm" aria-label="{{ $member->status === 'active' ? 'Deactivate' : 'Reactivate' }}">
                                        <x-ui.icon :name="$member->status === 'active' ? 'user-minus' : 'user-check'" class="w-3.5 h-3.5" />
                                    </button>
                                </form>
                            @endif
                        @endcan
                        @can('resetPassword', $member)
                            <form action="{{ route('team.reset-password', $member) }}" method="POST"
                                  data-confirm="Generate a new temporary password for {{ $member->name }}?"
                                  data-confirm-title="Reset password">
                                @csrf
                                <button type="submit" class="btn-base btn-secondary btn-sm" aria-label="Reset password">
                                    <x-ui.icon name="key-round" class="w-3.5 h-3.5" />
                                </button>
                            </form>
                        @endcan
                        @can('delete', $member)
                            <form action="{{ route('team.destroy', $member) }}" method="POST"
                                  data-confirm="Delete {{ $member->name }}'s account permanently?"
                                  data-confirm-title="Delete member">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn-base btn-danger btn-sm" aria-label="Delete member">
                                    <x-ui.icon name="trash-2" class="w-3.5 h-3.5" />
                                </button>
                            </form>
                        @endcan
                    </div>
                </div>
            @endforeach
        </div>

        @if($users->hasPages())
            <div class="pt-1">{{ $users->links() }}</div>
        @endif

        @if(auth()->user()->hasAnyRole(['Super Admin', 'Admin']))
            <x-ui.bulk-bar select-all-expr="toggleSelectAllPage()" all-selected-expr="isAllSelected()">
                <form x-ref="teamBulkForm" action="{{ route('team.bulk') }}" method="POST" class="flex flex-wrap items-center gap-1.5">
                    @csrf
                    <input type="hidden" name="action" x-ref="teamBulkAction" value="activate">
                    <template x-for="id in selectedIds" :key="'tb-' + id">
                        <input type="hidden" name="user_ids[]" :value="id">
                    </template>
                    <button type="button" @click="submitBulk('activate')" class="px-3 py-1.5 rounded-[6px] bg-[#00865A] hover:opacity-90 text-white text-[12px] font-medium">
                        Activate
                    </button>
                    <button type="button" @click="submitBulk('deactivate')" class="px-3 py-1.5 rounded-[6px] bg-white/15 hover:bg-white/25 text-white text-[12px] font-medium">
                        Deactivate
                    </button>
                    <x-ui.hold-button label="Hold to remove"
                                      holding-label="Keep holding..."
                                      done-label="Removing..."
                                      icon="trash-2"
                                      variant="danger"
                                      :duration="900"
                                      @hold-confirmed="submitBulk('delete')" />
                </form>
            </x-ui.bulk-bar>
        @endif
    @endif

    <!-- Invite Team Member Modal -->
    <x-ui.modal show="inviteOpen" title="Add team member" description="Create credentials and assign a role-based workspace scope." size="md">
        <form action="{{ route('team.store') }}" method="POST" class="space-y-4" data-single-submit>
            @csrf
            <input type="hidden" name="_modal" value="invite">

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F4F5FF] mb-1.5">Full name <span class="text-[#D92D20]">*</span></label>
                    <x-ui.input name="name" :value="old('name')" placeholder="e.g. Ananya Sharma" required />
                    <x-ui.field-error field="name" />
                </div>
                <div>
                    <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F4F5FF] mb-1.5">Work email <span class="text-[#D92D20]">*</span></label>
                    <x-ui.input type="email" name="email" :value="old('email')" placeholder="ananya@fmmedia.in" required />
                    <x-ui.field-error field="email" />
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F4F5FF] mb-1.5">Workspace role <span class="text-[#D92D20]">*</span></label>
                    <x-ui.select name="role" :value="old('role', 'Creator')" :options="$createRoleOpts" />
                    <x-ui.field-error field="role" />
                </div>
                <div>
                    <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F4F5FF] mb-1.5">Job title</label>
                    <x-ui.input name="role_title" :value="old('role_title')" placeholder="e.g. Senior Content Producer" />
                    <x-ui.field-error field="role_title" />
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F4F5FF] mb-1.5">Phone (optional)</label>
                    <x-ui.input name="phone" :value="old('phone')" placeholder="+91 98..." />
                    <x-ui.field-error field="phone" />
                </div>
                <div>
                    <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F4F5FF] mb-1.5">Initial password <span class="text-[#D92D20]">*</span></label>
                    <x-ui.password-input id="create_password" name="password" placeholder="Min 8 chars, mixed case + symbol" required />
                    <x-ui.field-error field="password" />
                </div>
            </div>

            <div class="p-3 rounded-[8px] bg-[#F9F9FE] dark:bg-[#121216] border border-[#E5E7F0] dark:border-[#26262C] text-[12px] text-[#5D6078] dark:text-[#A1A1B5] flex items-center gap-2">
                <x-ui.icon name="info" class="w-4 h-4 text-primary dark:text-primary-dark-text shrink-0" />
                <span>Passwords require at least 8 characters with uppercase, lowercase, a digit, and a symbol.</span>
            </div>

            <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5 pt-2">
                <button type="button" @click="inviteOpen = false" class="btn-base btn-secondary btn-md">Cancel</button>
                <button type="submit" class="btn-base btn-primary btn-md">Create member account</button>
            </div>
        </form>
    </x-ui.modal>

    <!-- Edit Member Modal -->
    <x-ui.modal show="editOpen" title="Edit team profile" description="Update member metadata, workspace role, or account state." size="md">
        <form :action="editAction" method="POST" class="space-y-4" data-single-submit>
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F4F5FF] mb-1.5">Full name</label>
                    <input type="text" name="name" x-model="editForm.name" class="form-input" required>
                </div>
                <div>
                    <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F4F5FF] mb-1.5">Work email</label>
                    <input type="email" name="email" x-model="editForm.email" class="form-input" required>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F4F5FF] mb-1.5">Job title</label>
                    <input type="text" name="role_title" x-model="editForm.role_title" class="form-input">
                </div>
                <div>
                    <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F4F5FF] mb-1.5">Phone</label>
                    <input type="text" name="phone" x-model="editForm.phone" class="form-input">
                </div>
            </div>

            @if($isSuperAdmin)
            <div>
                <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F4F5FF] mb-1.5">Assigned role</label>
                <input type="hidden" name="role" :value="editForm.role">
                <div class="grid grid-cols-3 gap-2">
                    @foreach(['Super Admin', 'Admin', 'Creator'] as $rName)
                        <button type="button"
                                @click="editForm.role = '{{ $rName }}'"
                                class="min-h-[38px] px-2.5 rounded-[8px] border text-[12px] font-medium transition-colors"
                                :class="editForm.role === '{{ $rName }}' ? 'bg-primary-soft dark:bg-primary-soft border-primary text-primary dark:text-primary-dark-text' : 'bg-white dark:bg-[#0B0B0D] border-[#E5E7F0] dark:border-[#26262C] text-[#5D6078] dark:text-[#A1A1B5] hover:border-primary-border'">
                            {{ $rName }}
                        </button>
                    @endforeach
                </div>
            </div>
            @endif

            <div x-show="!editForm.is_self">
                <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F4F5FF] mb-1.5">Account access state</label>
                <input type="hidden" name="status" :value="editForm.status">
                <div class="grid grid-cols-3 gap-2">
                    @foreach(['active' => 'Active', 'inactive' => 'Inactive', 'suspended' => 'Suspended'] as $stKey => $stLbl)
                        <button type="button"
                                @click="editForm.status = '{{ $stKey }}'"
                                class="min-h-[38px] px-2.5 rounded-[8px] border text-[12px] font-medium transition-colors"
                                :class="editForm.status === '{{ $stKey }}' ? 'bg-primary-soft dark:bg-primary-soft border-primary text-primary dark:text-primary-dark-text' : 'bg-white dark:bg-[#0B0B0D] border-[#E5E7F0] dark:border-[#26262C] text-[#5D6078] dark:text-[#A1A1B5] hover:border-primary-border'">
                            {{ $stLbl }}
                        </button>
                    @endforeach
                </div>
            </div>

            <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5 pt-2">
                <button type="button" @click="editOpen = false" class="btn-base btn-secondary btn-md">Cancel</button>
                <button type="submit" class="btn-base btn-primary btn-md">Save changes</button>
            </div>
        </form>
    </x-ui.modal>

    <!-- RBAC Role Permissions Drawer (Interactive for Super Admin) -->
    <x-ui.drawer show="matrixOpen"
                 title="{{ $isSuperAdmin ? 'Roles & permission controls' : 'Role permissions matrix' }}"
                 subtitle="{{ $isSuperAdmin ? 'Configure granular server-enforced permissions per workspace role.' : 'Server-enforced capabilities by team access level.' }}">
        <div class="space-y-4">
            @if($isSuperAdmin && isset($allPermissions) && $allPermissions->isNotEmpty())
                <!-- Role Selector Tabs -->
                <div class="flex items-center gap-1 p-1 rounded-[8px] bg-primary-soft dark:bg-[#141418] border border-[#E5E7F0] dark:border-[#26262C]">
                    @foreach($roles as $role)
                        <button type="button"
                                @click="activeRoleTab = '{{ $role->id }}'"
                                class="flex-1 px-2.5 py-1.5 rounded-[6px] text-[12px] font-medium transition-colors truncate"
                                :class="activeRoleTab === '{{ $role->id }}' ? 'bg-white dark:bg-[#0B0B0D] text-primary dark:text-primary-dark-text' : 'text-[#5D6078] dark:text-[#A1A1B5] hover:text-[#1D1E2C]'">
                            {{ $role->name }}
                        </button>
                    @endforeach
                </div>

                @foreach($roles as $role)
                    <div x-show="activeRoleTab === '{{ $role->id }}'" class="space-y-3">
                        @if($role->name === 'Super Admin')
                            <div class="p-3.5 rounded-[8px] bg-primary-soft dark:bg-primary-soft border border-primary-border dark:border-primary-border text-[12.5px] text-[#1D1E2C] dark:text-[#F4F5FF] space-y-1">
                                <div class="font-semibold text-primary dark:text-primary-dark-text flex items-center gap-1.5">
                                    <x-ui.icon name="crown" class="w-4 h-4" />
                                    <span>Unrestricted Super Admin</span>
                                </div>
                                <p class="text-[#5D6078] dark:text-[#A1A1B5] text-[12px]">Super Admin always holds full workspace governance and cannot be restricted.</p>
                            </div>
                        @else
                            <div class="flex items-center justify-between text-[12px] text-[#5D6078] dark:text-[#A1A1B5]">
                                <span><span class="font-semibold text-[#1D1E2C] dark:text-[#F4F5FF] tabular-nums" x-text="(rolesState['{{ $role->id }}']?.permissions || []).length"></span> of {{ $allPermissions->count() }} permissions enabled</span>
                                <button type="button"
                                        @click="saveRolePermissions({{ $role->id }})"
                                        :disabled="rolesState['{{ $role->id }}']?.saving"
                                        class="btn-base btn-primary btn-sm">
                                    <x-ui.icon name="save" class="w-3.5 h-3.5" />
                                    <span x-text="rolesState['{{ $role->id }}']?.saving ? 'Saving...' : 'Save permissions'"></span>
                                </button>
                            </div>

                            <div class="divide-y divide-[#E5E7F0] dark:divide-[#26262C] border border-[#E5E7F0] dark:border-[#26262C] rounded-[8px] overflow-hidden bg-white dark:bg-[#0B0B0D]">
                                @foreach($allPermissions as $perm)
                                    <label class="flex items-center justify-between gap-3 px-3.5 py-2.5 cursor-pointer hover:bg-[#F9F9FE] dark:hover:bg-[#121216]">
                                        <div class="min-w-0">
                                            <div class="text-[12.5px] font-medium text-[#1D1E2C] dark:text-[#F4F5FF]">{{ ucwords(str_replace(['.', '_', '-'], ' ', $perm->name)) }}</div>
                                            <div class="font-mono text-[11px] text-[#8E92A6] truncate">{{ $perm->name }}</div>
                                        </div>
                                        <x-ui.checkbox ::checked="(rolesState['{{ $role->id }}']?.permissions || []).includes('{{ $perm->name }}')"
                                                       @change="toggleRolePerm({{ $role->id }}, '{{ $perm->name }}')" />
                                    </label>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endforeach
            @endif

            <!-- Capability Reference Summary -->
            <div class="space-y-2.5 pt-2 border-t border-[#E5E7F0] dark:border-[#26262C]">
                <div class="text-[12px] font-semibold text-[#1D1E2C] dark:text-[#F4F5FF]">Role capability overview</div>
                @php
                    $matrix = [
                        ['Area' => 'Content Studio & Media', 'Super Admin' => 'Full', 'Admin' => 'Full', 'Creator' => 'Create & Edit'],
                        ['Area' => 'Approvals Desk', 'Super Admin' => 'Approve & Gate', 'Admin' => 'Approve / Reject', 'Creator' => 'Submit only'],
                        ['Area' => 'Queue & Retry Jobs', 'Super Admin' => 'Full control', 'Admin' => 'Full control', 'Creator' => 'Read status'],
                        ['Area' => 'Social Accounts & OAuth', 'Super Admin' => 'Connect & Keys', 'Admin' => 'View channels', 'Creator' => '—'],
                        ['Area' => 'Website CMS & Blogs', 'Super Admin' => 'Full', 'Admin' => 'Full', 'Creator' => '—'],
                        ['Area' => 'Team & Credentials', 'Super Admin' => 'All roles', 'Admin' => 'Creators only', 'Creator' => 'Self profile'],
                        ['Area' => 'Storage, System & Logs', 'Super Admin' => 'Full', 'Admin' => 'Audit logs', 'Creator' => '—'],
                    ];
                @endphp
                @foreach($matrix as $row)
                    <div class="p-3 rounded-[8px] border border-[#E5E7F0] dark:border-[#26262C] bg-[#F9F9FE] dark:bg-[#121216] space-y-2">
                        <div class="text-[12.5px] font-medium text-[#1D1E2C] dark:text-[#F4F5FF]">{{ $row['Area'] }}</div>
                        <div class="grid grid-cols-3 gap-1.5 text-[11px]">
                            <div class="p-1.5 rounded-[6px] bg-white dark:bg-[#0B0B0D] border border-[#E5E7F0] dark:border-[#26262C]">
                                <span class="block text-primary dark:text-primary-dark-text font-medium">Super Admin</span>
                                <span class="font-medium text-[#1D1E2C] dark:text-[#F4F5FF]">{{ $row['Super Admin'] }}</span>
                            </div>
                            <div class="p-1.5 rounded-[6px] bg-white dark:bg-[#0B0B0D] border border-[#E5E7F0] dark:border-[#26262C]">
                                <span class="block text-[#1D4ED8] dark:text-[#60A5FA] font-medium">Admin</span>
                                <span class="font-medium text-[#1D1E2C] dark:text-[#F4F5FF]">{{ $row['Admin'] }}</span>
                            </div>
                            <div class="p-1.5 rounded-[6px] bg-white dark:bg-[#0B0B0D] border border-[#E5E7F0] dark:border-[#26262C]">
                                <span class="block text-[#00865A] dark:text-[#34D399] font-medium">Creator</span>
                                <span class="font-medium text-[#1D1E2C] dark:text-[#F4F5FF]">{{ $row['Creator'] }}</span>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </x-ui.drawer>
</div>
@endsection
