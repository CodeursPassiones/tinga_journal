<?php

use App\Http\Controllers\Admin\EventAdminController;
use App\Http\Controllers\Web\EventWebController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Refonte B (#48) : événements
|--------------------------------------------------------------------------
| Chargé par RouteServiceProvider (groupe `web` + `design.v2`).
*/

Route::get('/evenements', [EventWebController::class, 'index'])->name('v2.events.index');
Route::get('/evenements/{slug}', [EventWebController::class, 'show'])->name('v2.events.show');

Route::prefix('admin/events')->middleware(['auth', 'role:admin|manager'])->group(function () {
    Route::get('/', [EventAdminController::class, 'index'])->name('admin.events.index');
    Route::get('/create', [EventAdminController::class, 'create'])->name('admin.events.create');
    Route::post('/', [EventAdminController::class, 'store'])->name('admin.events.store');
    Route::get('/{event}/edit', [EventAdminController::class, 'edit'])->whereNumber('event')->name('admin.events.edit');
    Route::post('/{event}', [EventAdminController::class, 'update'])->whereNumber('event')->name('admin.events.update');
    Route::post('/{event}/delete', [EventAdminController::class, 'destroy'])->whereNumber('event')->name('admin.events.destroy');
});
