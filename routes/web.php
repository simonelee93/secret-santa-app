<?php

use App\Http\Controllers\ExchangeController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\WishlistItemController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');
Route::get('invitations/{token}', [InvitationController::class, 'open'])
    ->where('token', '[A-Za-z0-9]{64}')->middleware('throttle:30,1')->name('invitations.open');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', [ExchangeController::class, 'index'])->name('dashboard');
    Route::post('invitations/accept', [InvitationController::class, 'accept'])->name('invitations.accept');

    Route::prefix('exchanges')->name('exchanges.')->scopeBindings()->group(function () {
        Route::post('/', [ExchangeController::class, 'store'])->name('store');
        Route::get('{exchange}', [ExchangeController::class, 'show'])->name('show');
        Route::post('{exchange}/participants', [ExchangeController::class, 'addParticipant'])->name('participants.store');
        Route::delete('{exchange}/participants/{participant}', [ExchangeController::class, 'removeParticipant'])->name('participants.destroy');
        Route::post('{exchange}/participants/{participant}/invitation', [InvitationController::class, 'send'])
            ->middleware('throttle:30,1')->name('participants.invite');
        Route::post('{exchange}/draw', [ExchangeController::class, 'draw'])->name('draw');
        Route::post('{exchange}/wishlist', [WishlistItemController::class, 'store'])->name('wishlist.store');
        Route::patch('{exchange}/wishlist/{item}', [WishlistItemController::class, 'update'])->whereNumber('item')->name('wishlist.update');
        Route::delete('{exchange}/wishlist/{item}', [WishlistItemController::class, 'destroy'])->whereNumber('item')->name('wishlist.destroy');
    });
});

require __DIR__.'/settings.php';
