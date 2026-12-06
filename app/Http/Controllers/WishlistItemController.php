<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveWishlistItemRequest;
use App\Models\Exchange;
use App\Services\WishlistService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class WishlistItemController extends Controller
{
    public function __construct(private readonly WishlistService $wishlists) {}

    public function store(SaveWishlistItemRequest $request, Exchange $exchange): RedirectResponse
    {
        $this->wishlists->add($request->participant(), $request->wish());

        return back();
    }

    public function update(SaveWishlistItemRequest $request, Exchange $exchange, int $item): RedirectResponse
    {
        $this->wishlists->update($request->item(), $request->wish());

        return back();
    }

    public function destroy(Request $request, Exchange $exchange, int $item): RedirectResponse
    {
        $this->wishlists->remove($exchange, $request->user(), $item);

        return back();
    }
}
