<?php

namespace App\Http\Controllers;

use App\Http\Requests\Team\StoreTeamMemberRequest;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class TeamController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', User::class);

        $currentUser = auth()->user();
        $query = User::with('roles')->latest();

        if ($role = $request->input('role')) {
            $query->role($role);
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('role_title', 'like', "%{$search}%");
            });
        }

        $users = $query->paginate(15)->withQueryString();
        $roles = Role::all();

        return view('team.index', compact('users', 'roles'));
    }

    public function creators(Request $request): View
    {
        Gate::authorize('viewAny', User::class);

        $query = User::role('Creator')->withCount([
            'contents as total_posts',
            'contents as approved_posts' => fn($q) => $q->whereIn('status', ['approved', 'published', 'scheduled']),
            'contents as pending_posts' => fn($q) => $q->whereIn('status', ['submitted', 'under_review']),
        ])->latest();

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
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
            'email' => ['required', 'email', 'max:255', 'unique:users,email,' . $user->id],
            'role' => ['nullable', 'in:Super Admin,Admin,Creator'],
            'role_title' => ['nullable', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:50'],
            'status' => ['nullable', 'in:active,inactive,suspended'],
        ]);

        if (!empty($validated['role']) && !$currentUser->hasRole('Super Admin')) {
            abort(403, 'Only Super Admin can modify system roles.');
        }

        if ($user->id === $currentUser->id && isset($validated['status']) && $validated['status'] !== 'active') {
            return back()->with('error', 'You cannot deactivate your own active account.');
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

        if ($currentUser->hasRole('Super Admin') && !empty($validated['role'])) {
            $user->syncRoles([$validated['role']]);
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

        if ($user->hasRole('Super Admin') && !auth()->user()->hasRole('Super Admin')) {
            abort(403, 'Cannot change Super Admin account status.');
        }

        if ($user->id === auth()->id()) {
            return back()->with('error', 'You cannot deactivate your own account.');
        }

        $newStatus = ($user->status === 'active') ? 'inactive' : 'active';
        $user->status = $newStatus;
        $user->save();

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

        ActivityLog::create([
            'user_id' => auth()->id(),
            'event' => 'user_password_reset_by_admin',
            'description' => "Administrative password reset executed for {$user->name} by " . auth()->user()->name,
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
}

