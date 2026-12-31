<?php

namespace App\Http\Controllers;

use App\Http\Requests\Team\StoreTeamMemberRequest;
use App\Models\ActivityLog;
use App\Models\User;
use App\Support\AccessControl;
use App\Support\ShellCache;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class TeamController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', User::class);

        $currentUser = auth()->user();
        $query = User::with('roles')->latest();
        $roles = Role::with('permissions')->get();
        $allPermissions = Permission::orderBy('name')->get();

        $roleFilter = $request->string('role')->trim()->value();
        if ($roleFilter !== '' && $roles->contains('name', $roleFilter)) {
            $query->role($roleFilter);
        }

        $statusFilter = $request->string('status')->trim()->value();
        if ($statusFilter !== '' && in_array($statusFilter, ['active', 'inactive', 'suspended'], true)) {
            $query->where('status', $statusFilter);
        }

        if ($search = $request->string('search')->trim()->value()) {
            $escaped = addcslashes($search, '%_\\');
            $query->where(function ($q) use ($escaped) {
                $q->where('name', 'like', "%{$escaped}%")
                    ->orWhere('email', 'like', "%{$escaped}%")
                    ->orWhere('role_title', 'like', "%{$escaped}%");
            });
        }

        $users = $query->paginate(15)->withQueryString();

        return view('team.index', compact('users', 'roles', 'allPermissions'));
    }

    /**
     * Per-user Permission Sets & Navigation Menu Visibility Studio (Super Admin Only).
     */
    public function permissions(Request $request): View
    {
        if (! auth()->user()->hasRole('Super Admin')) {
            abort(403, 'Only Super Admin can manage per-user permission sets.');
        }

        $permissionGroups = AccessControl::permissionGroups();
        $navGroups = AccessControl::navGroups();
        $rolePresets = AccessControl::rolePresets();
        $totalPerms = count(AccessControl::allPermissionKeys());
        $totalNav = count(AccessControl::allNavKeys());

        $users = User::with('roles:id,name')->orderBy('name')->get();
        $usersPayload = $users->map(static function (User $u): array {
            $effPerms = AccessControl::effectivePermissions($u);
            $effNav = AccessControl::effectiveNav($u);
            $roleName = $u->roles->first()?->name ?? 'Creator';
            $initials = collect(explode(' ', trim($u->name)))
                ->filter()
                ->take(2)
                ->map(static fn ($w) => strtoupper(substr($w, 0, 1)))
                ->join('') ?: 'U';

            return [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'role' => $roleName,
                'role_title' => (string) ($u->role_title ?? ''),
                'status' => (string) ($u->status ?? 'active'),
                'initials' => $initials,
                'avatar_url' => $u->local_avatar_url,
                'is_super_admin' => $u->hasRole('Super Admin'),
                'is_self' => $u->id === auth()->id(),
                'has_overrides' => AccessControl::hasCustomOverrides($u),
                'permissions' => $effPerms,
                'nav' => $effNav,
                'update_url' => route('team.permissions.update', $u),
                'reset_url' => route('team.permissions.reset', $u),
            ];
        })->values()->all();

        $selectedUserId = $request->integer('user');
        if (! collect($usersPayload)->contains('id', $selectedUserId)) {
            $firstNonSuper = collect($usersPayload)->firstWhere('is_super_admin', false);
            $selectedUserId = (int) ($firstNonSuper['id'] ?? ($usersPayload[0]['id'] ?? 0));
        }

        return view('team.permissions', compact(
            'permissionGroups',
            'navGroups',
            'rolePresets',
            'usersPayload',
            'selectedUserId',
            'totalPerms',
            'totalNav'
        ));
    }

    public function updateUserPermissions(Request $request, User $user): JsonResponse|RedirectResponse
    {
        if (! auth()->user()->hasRole('Super Admin')) {
            abort(403, 'Only Super Admin can update user permission sets.');
        }

        if ($user->hasRole('Super Admin')) {
            $msg = 'Super Admin accounts retain full unrestricted access and cannot be restricted.';
            if ($request->wantsJson() || $request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }

            return back()->with('error', $msg);
        }

        $validPerms = AccessControl::allPermissionKeys();
        $validNav = AccessControl::allNavKeys();

        $validated = $request->validate([
            'permissions' => ['required', 'array'],
            'nav' => ['required', 'array'],
        ]);

        $permOverrides = [];
        foreach ($validPerms as $k) {
            if (array_key_exists($k, $validated['permissions'])) {
                $permOverrides[$k] = (bool) $validated['permissions'][$k];
            }
        }

        $navOverrides = [];
        foreach ($validNav as $k) {
            if (array_key_exists($k, $validated['nav'])) {
                $navOverrides[$k] = (bool) $validated['nav'][$k];
            }
        }

        $user->forceFill([
            'permission_overrides' => $permOverrides,
            'nav_permissions' => $navOverrides,
        ])->save();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        ShellCache::forgetGlobal();

        $grantedPerms = count(array_filter($permOverrides));
        $grantedNav = count(array_filter($navOverrides));

        ActivityLog::create([
            'user_id' => auth()->id(),
            'event' => 'user_permissions_updated',
            'description' => "Updated custom permission set for {$user->name} ({$grantedPerms} permissions, {$grantedNav} nav items).",
            'subject_type' => User::class,
            'subject_id' => $user->id,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        $msg = "Saved permission set for {$user->name} ({$grantedPerms} permissions · {$grantedNav} menus).";
        if ($request->wantsJson() || $request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'has_overrides' => true,
                'permissions' => AccessControl::effectivePermissions($user->fresh()),
                'nav' => AccessControl::effectiveNav($user->fresh()),
            ]);
        }

        return back()->with('success', $msg);
    }

    public function resetUserPermissions(Request $request, User $user): JsonResponse|RedirectResponse
    {
        if (! auth()->user()->hasRole('Super Admin')) {
            abort(403, 'Only Super Admin can reset user permission sets.');
        }

        $user->forceFill([
            'permission_overrides' => null,
            'nav_permissions' => null,
        ])->save();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        ShellCache::forgetGlobal();

        ActivityLog::create([
            'user_id' => auth()->id(),
            'event' => 'user_permissions_reset',
            'description' => "Reset {$user->name} back to default role permissions and menus.",
            'subject_type' => User::class,
            'subject_id' => $user->id,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        $fresh = $user->fresh();
        $msg = "{$user->name} reset to default role permissions.";
        if ($request->wantsJson() || $request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'has_overrides' => false,
                'permissions' => AccessControl::effectivePermissions($fresh),
                'nav' => AccessControl::effectiveNav($fresh),
            ]);
        }

        return back()->with('success', $msg);
    }

    public function updateRolePermissions(Request $request, Role $role): JsonResponse|RedirectResponse
    {
        if (! auth()->user()->hasRole('Super Admin')) {
            abort(403, 'Only Super Admin can modify role permissions.');
        }

        if ($role->name === 'Super Admin') {
            $msg = 'Super Admin retains unrestricted workspace privileges.';
            if ($request->wantsJson() || $request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }

            return back()->with('error', $msg);
        }

        $validated = $request->validate([
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ]);

        $perms = array_values(array_unique($validated['permissions'] ?? []));
        $role->syncPermissions($perms);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        ShellCache::forgetGlobal();

        ActivityLog::create([
            'user_id' => auth()->id(),
            'event' => 'role_permissions_updated',
            'description' => "Updated {$role->name} role permissions (".count($perms).' active).',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        $msg = "Updated permissions for {$role->name} role (".count($perms).' granted).';
        if ($request->wantsJson() || $request->expectsJson()) {
            return response()->json(['success' => true, 'message' => $msg, 'permissions' => $perms]);
        }

        return back()->with('success', $msg);
    }

    public function creators(Request $request): View
    {
        Gate::authorize('viewAny', User::class);

        $query = User::role('Creator')->withCount([
            'contents as total_posts',
            'contents as approved_posts' => fn ($q) => $q->whereIn('status', ['approved', 'published', 'scheduled']),
            'contents as pending_posts' => fn ($q) => $q->whereIn('status', ['submitted', 'under_review']),
        ])->latest();

        if ($search = $request->string('search')->trim()->value()) {
            $escaped = addcslashes($search, '%_\\');
            $query->where(function ($q) use ($escaped) {
                $q->where('name', 'like', "%{$escaped}%")
                    ->orWhere('email', 'like', "%{$escaped}%");
            });
        }

        $creators = $query->paginate(15)->withQueryString();

        return view('team.creators', compact('creators'));
    }

    public function store(StoreTeamMemberRequest $request): RedirectResponse
    {
        $currentUser = auth()->user();
        $validated = $request->validated();

        $user = DB::transaction(function () use ($validated, $currentUser, $request) {
            $user = User::create([
                'name' => trim($validated['name']),
                'email' => Str::lower(trim($validated['email'])),
                'password' => Hash::make($validated['password']),
                'role_title' => $validated['role_title'] ?? $validated['role'],
                'phone' => $validated['phone'] ?? null,
                'status' => 'active',
            ]);

            $user->assignRole($validated['role']);

            ActivityLog::create([
                'user_id' => $currentUser->id,
                'event' => 'user_created',
                'description' => "Created employee account '{$user->name}' ({$user->email}) with role: {$validated['role']}.",
                'subject_type' => User::class,
                'subject_id' => $user->id,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            return $user;
        });

        return back()->with('success', "Employee account '{$user->name}' created successfully.");
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('update', $user);

        $currentUser = auth()->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,'.$user->id],
            'role' => ['nullable', 'in:Super Admin,Admin,Creator'],
            'role_title' => ['nullable', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:50'],
            'status' => ['nullable', 'in:active,inactive,suspended'],
        ]);

        if (! empty($validated['role']) && ! $currentUser->hasRole('Super Admin')) {
            abort(403, 'Only Super Admin can modify system roles.');
        }

        if ($user->id === $currentUser->id && isset($validated['status']) && $validated['status'] !== 'active') {
            return back()->with('error', 'You cannot deactivate your own active account.');
        }

        if ($user->hasRole('Super Admin') && ! empty($validated['role']) && $validated['role'] !== 'Super Admin') {
            if ($user->id === $currentUser->id || User::role('Super Admin')->where('status', 'active')->count() <= 1) {
                return back()->with('error', 'Cannot demote yourself or the sole remaining Super Admin account.');
            }
        }

        if ($user->hasRole('Super Admin') && isset($validated['status']) && $validated['status'] !== 'active') {
            if (User::role('Super Admin')->where('status', 'active')->count() <= 1) {
                return back()->with('error', 'Cannot suspend or deactivate the sole active Super Admin account.');
            }
        }

        $user->update([
            'name' => trim($validated['name']),
            'email' => Str::lower(trim($validated['email'])),
            'role_title' => $validated['role_title'] ?? $user->role_title,
            'phone' => $validated['phone'] ?? $user->phone,
            'status' => ($currentUser->hasAnyRole(['Super Admin', 'Admin']) && $user->id !== $currentUser->id)
                ? ($validated['status'] ?? $user->status)
                : $user->status,
        ]);

        if ($currentUser->hasRole('Super Admin') && ! empty($validated['role'])) {
            $user->syncRoles([$validated['role']]);
            ShellCache::forgetGlobal();
        }

        if ($user->status !== 'active' && config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        }

        ActivityLog::create([
            'user_id' => $currentUser->id,
            'event' => 'user_updated',
            'description' => "Updated employee profile '{$user->name}' ({$user->email}).",
            'subject_type' => User::class,
            'subject_id' => $user->id,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return back()->with('success', "Employee profile '{$user->name}' updated.");
    }

    public function toggleStatus(User $user): RedirectResponse
    {
        Gate::authorize('update', $user);

        if ($user->hasRole('Super Admin') && ! auth()->user()->hasRole('Super Admin')) {
            abort(403, 'Cannot change Super Admin account status.');
        }

        if ($user->id === auth()->id()) {
            return back()->with('error', 'You cannot deactivate your own account.');
        }

        $newStatus = ($user->status === 'active') ? 'inactive' : 'active';
        if ($user->hasRole('Super Admin') && $newStatus !== 'active' && User::role('Super Admin')->where('status', 'active')->count() <= 1) {
            return back()->with('error', 'Cannot deactivate the sole remaining active Super Admin.');
        }

        $user->status = $newStatus;
        $user->save();

        if ($newStatus !== 'active' && config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        }

        ActivityLog::create([
            'user_id' => auth()->id(),
            'event' => 'user_status_toggled',
            'description' => "Account for {$user->name} changed to {$newStatus}.",
            'subject_type' => User::class,
            'subject_id' => $user->id,
        ]);

        return back()->with('success', "Account for '{$user->name}' is now {$newStatus}.");
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('resetPassword', $user);

        $tempPassword = Str::password(14, letters: true, numbers: true, symbols: true, spaces: false);
        $user->forceFill([
            'password' => Hash::make($tempPassword),
            'remember_token' => Str::random(60),
        ])->save();

        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        }

        ActivityLog::create([
            'user_id' => auth()->id(),
            'event' => 'user_password_reset_by_admin',
            'description' => "Administrative password reset executed for {$user->name} by ".auth()->user()->name,
            'subject_type' => User::class,
            'subject_id' => $user->id,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return back()->with('success', "Temporary password generated for {$user->name}: {$tempPassword}");
    }

    public function destroy(User $user): RedirectResponse
    {
        Gate::authorize('delete', $user);

        if ($user->id === auth()->id()) {
            return back()->with('error', 'You cannot delete your own account.');
        }

        if ($user->hasRole('Super Admin') && User::role('Super Admin')->count() <= 1) {
            return back()->with('error', 'Cannot delete the sole remaining Super Admin account.');
        }

        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        }

        $name = $user->name;
        $user->delete();

        ActivityLog::create([
            'user_id' => auth()->id(),
            'event' => 'user_deleted',
            'description' => "Deleted employee account '{$name}'.",
            'subject_type' => User::class,
            'subject_id' => $user->id,
        ]);

        return back()->with('success', "Employee '{$name}' account deleted.");
    }

    public function bulkAction(Request $request): RedirectResponse
    {
        $currentUser = auth()->user();
        if (! $currentUser->hasAnyRole(['Super Admin', 'Admin'])) {
            abort(403, 'Unauthorized bulk team management action.');
        }

        $validated = $request->validate([
            'action' => ['required', 'in:activate,deactivate,delete'],
            'user_ids' => ['required', 'array', 'min:1'],
            'user_ids.*' => ['integer', 'exists:users,id'],
        ]);

        $action = $validated['action'];
        $members = User::with('roles')->whereIn('id', $validated['user_ids'])->get();
        $processed = 0;
        $skipped = 0;

        foreach ($members as $member) {
            if ($member->id === $currentUser->id) {
                $skipped++;

                continue;
            }

            if ($action === 'delete') {
                if (Gate::denies('delete', $member)) {
                    $skipped++;

                    continue;
                }
                if ($member->hasRole('Super Admin') && User::role('Super Admin')->count() <= 1) {
                    $skipped++;

                    continue;
                }
                if (config('session.driver') === 'database') {
                    DB::table(config('session.table', 'sessions'))->where('user_id', $member->id)->delete();
                }
                $name = $member->name;
                $memberId = $member->id;
                $member->delete();

                ActivityLog::create([
                    'user_id' => $currentUser->id,
                    'event' => 'user_deleted',
                    'description' => "Deleted employee account '{$name}' via bulk action.",
                    'subject_type' => User::class,
                    'subject_id' => $memberId,
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                ]);
                $processed++;

                continue;
            }

            if (Gate::denies('update', $member) || ($member->hasRole('Super Admin') && ! $currentUser->hasRole('Super Admin'))) {
                $skipped++;

                continue;
            }

            $newStatus = $action === 'activate' ? 'active' : 'inactive';
            if ($member->hasRole('Super Admin') && $newStatus !== 'active' && User::role('Super Admin')->where('status', 'active')->count() <= 1) {
                $skipped++;

                continue;
            }

            if ($member->status !== $newStatus) {
                $member->status = $newStatus;
                $member->save();

                if ($newStatus !== 'active' && config('session.driver') === 'database') {
                    DB::table(config('session.table', 'sessions'))->where('user_id', $member->id)->delete();
                }

                ActivityLog::create([
                    'user_id' => $currentUser->id,
                    'event' => 'user_status_toggled',
                    'description' => "Account for {$member->name} changed to {$newStatus} via bulk action.",
                    'subject_type' => User::class,
                    'subject_id' => $member->id,
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                ]);
            }
            $processed++;
        }

        $label = match ($action) {
            'activate' => 'Activated',
            'deactivate' => 'Deactivated',
            'delete' => 'Removed',
        };
        $msg = "{$label} {$processed} team member(s).";
        if ($skipped > 0) {
            $msg .= " {$skipped} protected or self account(s) skipped.";
        }

        return back()->with($processed > 0 ? 'success' : 'warning', $msg);
    }
}
