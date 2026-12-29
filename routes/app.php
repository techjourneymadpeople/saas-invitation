<?php

use App\Http\Controllers\App\BillingController;
use App\Http\Controllers\App\CheckInController;
use App\Http\Controllers\App\DashboardController;
use App\Http\Controllers\App\EventController;
use App\Http\Controllers\App\EventInteractionController;
use App\Http\Controllers\App\EventSessionController;
use App\Http\Controllers\App\GuestCategoryController;
use App\Http\Controllers\App\GuestController;
use App\Http\Controllers\App\GuestImportController;
use App\Http\Controllers\App\InvitationController;
use App\Http\Controllers\App\InvitationCustomizationController;
use App\Http\Controllers\App\MediaController;
use App\Http\Controllers\App\TenantSwitchController;
use App\Http\Middleware\SetTenantContext;
use Illuminate\Support\Facades\Route;

Route::prefix('app')
    ->name('app.')
    ->middleware(['auth', SetTenantContext::class])
    ->group(function () {
        Route::get('/', function () {
            return redirect()->route('app.dashboard');
        });

        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::post('/tenants/switch', [TenantSwitchController::class, 'store'])->name('tenants.switch');

        Route::resource('events', EventController::class);
        Route::post('events/{event}/sessions', [EventSessionController::class, 'store'])->name('events.sessions.store');
        Route::put('events/{event}/sessions/{session}', [EventSessionController::class, 'update'])->name('events.sessions.update');
        Route::delete('events/{event}/sessions/{session}', [EventSessionController::class, 'destroy'])->name('events.sessions.destroy');
        Route::put('events/{event}/invitation', [InvitationController::class, 'update'])->name('events.invitation.update');
        Route::post('events/{event}/invitation/publish', [InvitationController::class, 'publish'])->name('events.invitation.publish');
        Route::post('events/{event}/invitation/unpublish', [InvitationController::class, 'unpublish'])->name('events.invitation.unpublish');
        Route::post('events/{event}/invitation/preview-token', [InvitationController::class, 'generatePreviewToken'])->name('events.invitation.preview-token');
        Route::delete('events/{event}/invitation/preview-token', [InvitationController::class, 'revokePreviewToken'])->name('events.invitation.preview-token.revoke');
        Route::get('events/{event}/invitation/check-slug', [InvitationController::class, 'checkSlug'])->name('events.invitation.check-slug');
        Route::get('events/{event}/invitation/customize', [InvitationCustomizationController::class, 'edit'])->name('events.invitation.customize');
        Route::post('events/{event}/invitation/template', [InvitationCustomizationController::class, 'selectTemplate'])->name('events.invitation.template');
        Route::put('events/{event}/invitation/content', [InvitationCustomizationController::class, 'updateContent'])->name('events.invitation.content');
        Route::post('events/{event}/invitation/generate-ai', [InvitationCustomizationController::class, 'generateWithAi'])
            ->middleware('throttle:ai-customize')
            ->name('events.invitation.generate-ai');
        Route::post('events/{event}/invitation/revise-ai', [InvitationCustomizationController::class, 'reviseWithAi'])
            ->middleware('throttle:ai-customize')
            ->name('events.invitation.revise-ai');
        Route::post('events/{event}/invitation/music', [InvitationCustomizationController::class, 'uploadMusic'])->name('events.invitation.music');
        Route::get('events/{event}/invitation/preview', [InvitationCustomizationController::class, 'preview'])->name('events.invitation.preview');

        Route::get('events/{event}/interactions', [EventInteractionController::class, 'index'])->name('events.interactions.index');
        Route::post('events/{event}/wishes/{wish}/approve', [EventInteractionController::class, 'approveWish'])->name('events.wishes.approve');
        Route::post('events/{event}/wishes/{wish}/reject', [EventInteractionController::class, 'rejectWish'])->name('events.wishes.reject');
        Route::delete('events/{event}/wishes/{wish}', [EventInteractionController::class, 'destroyWish'])->name('events.wishes.destroy');
        Route::post('events/{event}/gift-accounts', [EventInteractionController::class, 'storeGiftAccount'])->name('events.gift-accounts.store');
        Route::delete('events/{event}/gift-accounts/{giftAccount}', [EventInteractionController::class, 'destroyGiftAccount'])->name('events.gift-accounts.destroy');

        Route::get('events/{event}/guests', [GuestController::class, 'index'])->name('events.guests.index');
        Route::get('events/{event}/guests/import', [GuestImportController::class, 'index'])->name('events.guests.import.index');
        Route::post('events/{event}/guests/import', [GuestImportController::class, 'upload'])->name('events.guests.import.upload');
        Route::get('events/{event}/guests/import/{guestImport}', [GuestImportController::class, 'show'])->name('events.guests.import.show');
        Route::post('events/{event}/guests/import/{guestImport}/confirm', [GuestImportController::class, 'confirm'])->name('events.guests.import.confirm');
        Route::get('events/{event}/guests/export/excel', [GuestController::class, 'exportExcel'])->name('events.guests.export.excel');
        Route::get('events/{event}/guests/export/pdf', [GuestController::class, 'exportPdf'])->name('events.guests.export.pdf');
        Route::get('events/{event}/guests/{guest}/qr/png', [GuestController::class, 'downloadQrPng'])->name('events.guests.qr.png');
        Route::get('events/{event}/guests/{guest}/qr/pdf', [GuestController::class, 'downloadQrPdf'])->name('events.guests.qr.pdf');

        Route::get('events/{event}/checkin', [CheckInController::class, 'index'])->name('events.checkin.index');
        Route::get('events/{event}/checkin/roster', [CheckInController::class, 'roster'])->name('events.checkin.roster');
        Route::get('events/{event}/checkin/search', [CheckInController::class, 'search'])
            ->middleware('throttle:checkin-search')
            ->name('events.checkin.search');
        Route::post('events/{event}/checkin/scan', [CheckInController::class, 'scan'])->name('events.checkin.scan');
        Route::post('events/{event}/checkin/sync', [CheckInController::class, 'sync'])
            ->middleware('throttle:checkin-sync')
            ->name('events.checkin.sync');
        Route::post('events/{event}/checkin/{checkIn}/cancel', [CheckInController::class, 'cancel'])->name('events.checkin.cancel');
        Route::get('events/{event}/checkin/dashboard', [CheckInController::class, 'dashboard'])->name('events.checkin.dashboard');
        Route::get('events/{event}/checkin/export', [CheckInController::class, 'export'])->name('events.checkin.export');
        Route::post('events/{event}/checkin/operators', [CheckInController::class, 'assignOperator'])->name('events.checkin.operators.assign');
        Route::delete('events/{event}/checkin/operators/{operator}', [CheckInController::class, 'removeOperator'])->name('events.checkin.operators.remove');
        Route::post('events/{event}/guests', [GuestController::class, 'store'])->name('events.guests.store');
        Route::put('events/{event}/guests/{guest}', [GuestController::class, 'update'])->name('events.guests.update');
        Route::delete('events/{event}/guests/{guest}', [GuestController::class, 'destroy'])->name('events.guests.destroy');

        Route::post('events/{event}/guest-categories', [GuestCategoryController::class, 'store'])->name('events.guest-categories.store');
        Route::put('events/{event}/guest-categories/{category}', [GuestCategoryController::class, 'update'])->name('events.guest-categories.update');
        Route::delete('events/{event}/guest-categories/{category}', [GuestCategoryController::class, 'destroy'])->name('events.guest-categories.destroy');

        Route::get('/media/api', [MediaController::class, 'apiList'])->name('media.api');
        Route::post('/media', [MediaController::class, 'store'])->name('media.store');

        Route::get('/billing', [BillingController::class, 'index'])->name('billing.index');
        Route::post('/billing/checkout', [BillingController::class, 'checkout'])
            ->middleware('throttle:promo-checkout')
            ->name('billing.checkout');
        Route::get('/billing/orders/{order}', [BillingController::class, 'showOrder'])->name('billing.orders.show');
        Route::get('/billing/orders/{order}/invoice', [BillingController::class, 'invoice'])->name('billing.orders.invoice');
    });
