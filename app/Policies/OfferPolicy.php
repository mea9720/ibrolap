<?php

namespace App\Policies;

use App\Enums\OfferStatus;
use App\Enums\UserRole;
use App\Models\Offer;
use App\Models\User;

class OfferPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(UserRole::Admin, UserRole::Manager);
    }

    public function view(User $user, Offer $offer): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function cancel(User $user, Offer $offer): bool
    {
        return $this->viewAny($user)
            && in_array($offer->effectiveStatus(), [OfferStatus::Scheduled, OfferStatus::Active], true);
    }
}
