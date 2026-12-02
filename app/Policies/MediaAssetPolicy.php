<?php

namespace App\Policies;

use App\Models\MediaAsset;
use App\Models\User;

class MediaAssetPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyPermission(['media.upload', 'media.manage']);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('media.upload');
    }

    public function update(User $user, MediaAsset $asset): bool
    {
        if ($user->hasRole('Super Admin') || $user->hasPermissionTo('media.manage')) {
            return true;
        }

        return $asset->user_id === $user->id;
    }

    public function delete(User $user, MediaAsset $asset): bool
    {
        if ($user->hasRole('Super Admin')) {
            return true;
        }

        if ($user->hasRole('Admin')) {
            return $user->hasPermissionTo('media.manage');
        }

        // Creator can only delete assets they uploaded that are not in use
        return $asset->user_id === $user->id && $asset->usage_count === 0;
    }
}

