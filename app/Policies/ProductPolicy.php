<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Product;
use App\Models\User;

class ProductPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(UserRole::Admin, UserRole::Manager, UserRole::Editor);
    }

    public function view(User $user, Product $product): bool
    {
        return $user->hasAnyRole(UserRole::Admin, UserRole::Manager, UserRole::Editor);
    }

    public function create(User $user): bool
    {
        // Every product must have an initial price. Editors cannot set prices.
        return $user->hasAnyRole(UserRole::Admin, UserRole::Manager);
    }

    public function update(User $user, Product $product): bool
    {
        return $user->hasAnyRole(UserRole::Admin, UserRole::Manager, UserRole::Editor);
    }

    public function updatePrice(User $user, Product $product): bool
    {
        return $user->hasAnyRole(UserRole::Admin, UserRole::Manager);
    }

    public function viewPriceHistory(User $user, Product $product): bool
    {
        return $user->hasAnyRole(UserRole::Admin, UserRole::Manager);
    }

    public function publish(User $user, Product $product): bool
    {
        return $user->hasAnyRole(UserRole::Admin, UserRole::Manager);
    }

    public function delete(User $user, Product $product): bool
    {
        return $user->hasAnyRole(UserRole::Admin, UserRole::Manager);
    }

    public function restore(User $user, Product $product): bool
    {
        return $user->hasAnyRole(UserRole::Admin, UserRole::Manager);
    }

    public function forceDelete(User $user, Product $product): bool
    {
        return $user->hasRole(UserRole::Admin);
    }
}
