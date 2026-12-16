<?php

use App\Http\Controllers\Espace\NotificationController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Refonte H (#54) : centre de notifications et préférences
|--------------------------------------------------------------------------
| Chargé par RouteServiceProvider (groupe `web` + `design.v2`). Toutes les actions sont en POST (CSRF).
*/

Route::prefix('espace')->middleware('auth')->controller(NotificationController::class)->group(function () {
    Route::get('/notifications', 'index')->name('espace.notifications.index');
    Route::post('/notifications/tout-lire', 'readAll')->name('espace.notifications.read-all');
    Route::post('/notifications/{notification}/ouvrir', 'open')->whereUuid('notification')->name('espace.notifications.open');
    Route::post('/mon-compte/notifications', 'preferences')->name('espace.account.notifications');
});
