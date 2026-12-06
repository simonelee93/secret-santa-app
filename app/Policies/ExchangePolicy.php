<?php

namespace App\Policies;

use App\Models\Exchange;
use App\Models\User;

class ExchangePolicy
{
    public function create(User $user): bool
    {
        return $user->is_organizer;
    }

    public function manage(User $user, Exchange $exchange): bool
    {
        return $user->id === $exchange->owner_id;
    }
}
