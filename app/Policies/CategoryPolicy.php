<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\User;

class CategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(UserRole::Admin, UserRole::Manager, UserRole::Editor);
    }

    public function view(User $user, Category $category): bool
    {
        return $user->hasAnyRole(UserRole::Admin, UserRole::Manager, UserRole::Editor);
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(UserRole::Admin, UserRole::Manager);
    }

    public function update(User $user, Category $category): bool
    {
        return $user->hasAnyRole(UserRole::Admin, UserRole::Manager);
    }

    public function delete(User $user, Category $category): bool
    {
        return $user->hasAnyRole(UserRole::Admin, UserRole::Manager);
    }
}
