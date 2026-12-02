<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['Super Admin', 'Admin']);
    }

    public function view(User $user, User $target): bool
    {
        if ($user->hasRole('Super Admin')) {
            return true;
        }

        if ($user->hasRole('Admin')) {
            return $target->hasRole('Creator') || $target->id === $user->id;
        }

        return $user->id === $target->id;
    }

    public function create(User $user, string $roleToAssign = 'Creator'): bool
    {
        if ($user->hasRole('Super Admin')) {
            return true;
        }

        if ($user->hasRole('Admin')) {
            return $roleToAssign === 'Creator';
        }

        return false;
    }

    public function update(User $user, User $target): bool
    {
        if ($user->hasRole('Super Admin')) {
            return true;
        }

        if ($user->hasRole('Admin')) {
            // Admin can only edit Creators and their own profile, NOT Super Admin or other Admins
            return ($target->hasRole('Creator') || $target->id === $user->id) && !$target->hasRole('Super Admin');
        }

        return $user->id === $target->id;
    }

    public function delete(User $user, User $target): bool
    {
        if ($user->id === $target->id) {
            return false; // Cannot delete oneself
        }

        if ($user->hasRole('Super Admin')) {
            return true;
        }

        if ($user->hasRole('Admin')) {
            // Admin can only delete/deactivate Creators
            return $target->hasRole('Creator');
        }

        return false;
    }

    public function resetPassword(User $user, User $target): bool
    {
        if ($user->id === $target->id) {
            return false; // Self password changes must verify current_password in Settings
        }

        if ($user->hasRole('Super Admin')) {
            return true;
        }

        if ($user->hasRole('Admin')) {
            return $target->hasRole('Creator');
        }

        return false;
    }
}

