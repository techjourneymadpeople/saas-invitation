<?php

use App\Http\Controllers\App\DashboardController;
use App\Http\Controllers\App\EventController;
use App\Http\Controllers\App\EventSessionController;
use App\Http\Controllers\App\GuestCategoryController;
use App\Http\Controllers\App\GuestController;
use App\Http\Controllers\App\InvitationController;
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

        Route::get('events/{event}/guests', [GuestController::class, 'index'])->name('events.guests.index');
        Route::post('events/{event}/guests', [GuestController::class, 'store'])->name('events.guests.store');
        Route::put('events/{event}/guests/{guest}', [GuestController::class, 'update'])->name('events.guests.update');
        Route::delete('events/{event}/guests/{guest}', [GuestController::class, 'destroy'])->name('events.guests.destroy');

        Route::post('events/{event}/guest-categories', [GuestCategoryController::class, 'store'])->name('events.guest-categories.store');
        Route::put('events/{event}/guest-categories/{category}', [GuestCategoryController::class, 'update'])->name('events.guest-categories.update');
        Route::delete('events/{event}/guest-categories/{category}', [GuestCategoryController::class, 'destroy'])->name('events.guest-categories.destroy');

        Route::get('/media/api', [MediaController::class, 'apiList'])->name('media.api');
        Route::post('/media', [MediaController::class, 'store'])->name('media.store');
    });
