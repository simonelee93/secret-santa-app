<?php

namespace App\Services;

use App\Models\Exchange;
use App\Models\Participant;
use App\Models\User;
use App\Models\WishlistItem;

class WishlistService
{
    public function membership(Exchange $exchange, User $user): Participant
    {
        return $exchange->participants()->where('user_id', $user->id)->firstOrFail();
    }

    public function item(Exchange $exchange, User $user, int $itemId): WishlistItem
    {
        return $this->membership($exchange, $user)->wishlistItems()->findOrFail($itemId);
    }

    /** @param array{description: ?string, url: ?string} $wish */
    public function add(Participant $participant, array $wish): void
    {
        $participant->wishlistItems()->create($wish);
    }

    /** @param array{description: ?string, url: ?string} $wish */
    public function update(WishlistItem $item, array $wish): void
    {
        $item->update($wish);
    }

    public function remove(Exchange $exchange, User $user, int $itemId): void
    {
        $this->item($exchange, $user, $itemId)->delete();
    }
}
