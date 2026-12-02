<?php

namespace App\Policies;

use App\Models\Content;
use App\Models\User;

class ContentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyPermission(['content.view', 'content.create']);
    }

    public function view(User $user, Content $content): bool
    {
        if ($user->hasRole('Super Admin') || $user->hasRole('Admin')) {
            return true;
        }

        // Creator can only view their own content or content that is published/approved
        return $content->user_id === $user->id || in_array($content->status, ['published', 'approved', 'scheduled']);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('content.create');
    }

    public function update(User $user, Content $content): bool
    {
        if ($user->hasRole('Super Admin') || $user->hasRole('Admin')) {
            return true;
        }

        // Creator can only edit their own drafts or when revisions are requested
        return $content->user_id === $user->id && in_array($content->status, ['draft', 'revision_requested']);
    }

    public function delete(User $user, ?Content $content = null): bool
    {
        if ($user->hasRole('Super Admin')) {
            return true;
        }

        if ($content === null) {
            return $user->hasPermissionTo('content.delete');
        }

        if ($user->hasRole('Admin')) {
            // Admin can delete if permitted
            return $user->hasPermissionTo('content.delete');
        }

        // Creator can only delete their own drafts
        return $content->user_id === $user->id && $content->status === 'draft';
    }

    public function approve(User $user, ?Content $content = null): bool
    {
        return $user->hasPermissionTo('content.approve');
    }

    public function reject(User $user, ?Content $content = null): bool
    {
        return $user->hasPermissionTo('content.reject');
    }

    public function requestRevision(User $user, ?Content $content = null): bool
    {
        return $user->hasRole('Super Admin') || $user->hasRole('Admin');
    }

    public function publish(User $user, ?Content $content = null): bool
    {
        return $user->hasPermissionTo('content.publish');
    }

    public function schedule(User $user, ?Content $content = null): bool
    {
        return $user->hasPermissionTo('content.schedule');
    }
}

