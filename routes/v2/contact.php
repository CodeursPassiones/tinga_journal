<?php

use App\Http\Controllers\Admin\ContactMessageAdminController;
use App\Http\Controllers\Web\ContactWebController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Refonte C (#49) : contact (public) et boîte de réception (administration)
|--------------------------------------------------------------------------
| Chargé par RouteServiceProvider (groupe `web` + `design.v2`).
*/

Route::get('/contact', [ContactWebController::class, 'show'])->name('v2.contact.show');
Route::post('/contact', [ContactWebController::class, 'send'])->name('v2.contact.send');

Route::prefix('admin/messages-contact')->middleware(['auth', 'role:admin|manager'])->group(function () {
    Route::get('/', [ContactMessageAdminController::class, 'index'])->name('admin.contact-messages.index');
    Route::get('/{message}', [ContactMessageAdminController::class, 'show'])->whereNumber('message')->name('admin.contact-messages.show');
    Route::post('/{message}/etat', [ContactMessageAdminController::class, 'update'])->whereNumber('message')->name('admin.contact-messages.update');
    // Suppression : rédaction en chef seulement.
    Route::post('/{message}/supprimer', [ContactMessageAdminController::class, 'destroy'])
        ->whereNumber('message')->middleware('role:admin')->name('admin.contact-messages.destroy');
});
