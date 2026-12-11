<?php

use App\Http\Controllers\Api\MidtransWebhookController;
use App\Http\Controllers\Api\PublicInvitationInteractionController;
use Illuminate\Support\Facades\Route;

Route::prefix('public')->group(function () {
    Route::post('invitations/{slug}/rsvp', [PublicInvitationInteractionController::class, 'storeRsvp'])
        ->middleware('throttle:public-rsvp')
        ->name('api.public.invitations.rsvp');

    Route::get('invitations/{slug}/wishes', [PublicInvitationInteractionController::class, 'indexWishes'])
        ->middleware('throttle:public-read')
        ->name('api.public.invitations.wishes.index');

    Route::post('invitations/{slug}/wishes', [PublicInvitationInteractionController::class, 'storeWish'])
        ->middleware('throttle:public-wishes')
        ->name('api.public.invitations.wishes.store');

    Route::post('webhooks/midtrans', MidtransWebhookController::class)
        ->middleware('throttle:midtrans-webhook')
        ->name('api.public.webhooks.midtrans');
});
