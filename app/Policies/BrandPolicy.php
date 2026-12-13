<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Brand;
use App\Models\User;

class BrandPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(UserRole::Admin, UserRole::Manager, UserRole::Editor);
    }

    public function view(User $user, Brand $brand): bool
    {
        return $user->hasAnyRole(UserRole::Admin, UserRole::Manager, UserRole::Editor);
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(UserRole::Admin, UserRole::Manager);
    }

    public function update(User $user, Brand $brand): bool
    {
        return $user->hasAnyRole(UserRole::Admin, UserRole::Manager);
    }

    public function delete(User $user, Brand $brand): bool
    {
        return $user->hasAnyRole(UserRole::Admin, UserRole::Manager);
    }
}
