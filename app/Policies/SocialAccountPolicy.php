<?php

namespace App\Policies;

use App\Models\SocialAccount;
use App\Models\User;

class SocialAccountPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['Super Admin', 'Admin']);
    }

    public function view(User $user, SocialAccount $account): bool
    {
        return $user->hasAnyRole(['Super Admin', 'Admin']);
    }

    public function manage(User $user): bool
    {
        return $user->hasRole('Super Admin');
    }

    public function connect(User $user): bool
    {
        return $user->hasRole('Super Admin');
    }

    public function disconnect(User $user): bool
    {
        return $user->hasRole('Super Admin');
    }

    public function reauthorize(User $user): bool
    {
        return $user->hasRole('Super Admin');
    }
}

