<?php

namespace App\Http\Requests;

use App\Models\Exchange;
use App\Models\Participant;
use App\Models\WishlistItem;
use App\Services\WishlistService;
use Illuminate\Foundation\Http\FormRequest;

class SaveWishlistItemRequest extends FormRequest
{
    private Participant $participant;

    private WishlistItem $item;

    public function authorize(WishlistService $wishlists): bool
    {
        $exchange = $this->route('exchange');
        abort_unless($exchange instanceof Exchange, 404);

        $itemId = $this->route('item');

        if ($itemId === null) {
            $this->participant = $wishlists->membership($exchange, $this->user());
        } else {
            $this->item = $wishlists->item($exchange, $this->user(), (int) $itemId);
        }

        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'description' => ['nullable', 'required_without:url', 'string', 'max:2000'],
            'url' => ['nullable', 'required_without:description', 'url:http,https', 'max:2048'],
        ];
    }

    public function participant(): Participant
    {
        return $this->participant;
    }

    public function item(): WishlistItem
    {
        return $this->item;
    }

    /** @return array{description: ?string, url: ?string} */
    public function wish(): array
    {
        return [
            'description' => $this->validated('description'),
            'url' => $this->validated('url'),
        ];
    }
}
