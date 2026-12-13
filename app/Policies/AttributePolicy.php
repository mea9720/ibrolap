<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Attribute;
use App\Models\User;

class AttributePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(UserRole::Admin, UserRole::Manager, UserRole::Editor);
    }

    public function view(User $user, Attribute $attribute): bool
    {
        return $user->hasAnyRole(UserRole::Admin, UserRole::Manager, UserRole::Editor);
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(UserRole::Admin, UserRole::Manager);
    }

    public function update(User $user, Attribute $attribute): bool
    {
        return $user->hasAnyRole(UserRole::Admin, UserRole::Manager);
    }

    public function delete(User $user, Attribute $attribute): bool
    {
        return $user->hasAnyRole(UserRole::Admin, UserRole::Manager);
    }
}
