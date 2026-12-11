<?php

namespace App\Policies;

use App\Models\StoredAsset;
use App\Models\User;
use App\UserRole;

class StoredAssetPolicy
{
    public function create(User $user): bool
    {
        return in_array($user->role, [UserRole::Superadmin, UserRole::Admin, UserRole::Designer], true);
    }

    public function view(User $user, StoredAsset $asset): bool
    {
        return in_array($user->role, [UserRole::Superadmin, UserRole::Admin], true)
            || ($user->role === UserRole::Client
                && $asset->tenant_id !== null
                && $user->tenant_id === $asset->tenant_id);
    }
}
