<?php

use App\Http\Controllers\Admin\CommitteeAdminController;
use App\Http\Controllers\Admin\DocumentAdminController;
use App\Http\Controllers\Admin\SettingsAdminController;
use App\Http\Controllers\Web\RevueWebController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Refonte C (#49) : la revue, instructions, soumettre, pages légales, comités, documents, paramètres
|--------------------------------------------------------------------------
| Chargé par RouteServiceProvider (groupe `web` + `design.v2`).
*/

Route::get('/la-revue', [RevueWebController::class, 'about'])->name('v2.about');
Route::get('/auteurs', [RevueWebController::class, 'instructions'])->name('v2.instructions');
Route::get('/soumettre', [RevueWebController::class, 'submitInfo'])->name('v2.submit-info');
Route::get('/conditions-utilisation', [RevueWebController::class, 'terms'])->name('v2.legal.terms');
Route::get('/confidentialite', [RevueWebController::class, 'privacy'])->name('v2.legal.privacy');

Route::prefix('admin')->middleware(['auth'])->group(function () {
    Route::middleware('role:admin|manager')->group(function () {
        Route::prefix('comites')->name('admin.committees.')->group(function () {
            Route::get('/', [CommitteeAdminController::class, 'index'])->name('index');
            Route::get('/membres/nouveau', [CommitteeAdminController::class, 'create'])->name('create');
            Route::post('/membres', [CommitteeAdminController::class, 'store'])->name('store');
            Route::get('/membres/{member}/modifier', [CommitteeAdminController::class, 'edit'])->whereNumber('member')->name('edit');
            Route::post('/membres/{member}', [CommitteeAdminController::class, 'update'])->whereNumber('member')->name('update');
            Route::post('/membres/{member}/supprimer', [CommitteeAdminController::class, 'destroy'])->whereNumber('member')->name('destroy');
        });

        Route::prefix('documents')->name('admin.documents.')->group(function () {
            Route::get('/', [DocumentAdminController::class, 'index'])->name('index');
            Route::get('/nouveau', [DocumentAdminController::class, 'create'])->name('create');
            Route::post('/', [DocumentAdminController::class, 'store'])->name('store');
            Route::get('/{document}/modifier', [DocumentAdminController::class, 'edit'])->whereNumber('document')->name('edit');
            Route::post('/{document}', [DocumentAdminController::class, 'update'])->whereNumber('document')->name('update');
            Route::post('/{document}/supprimer', [DocumentAdminController::class, 'destroy'])->whereNumber('document')->name('destroy');
        });
    });

    // Paramètres de la revue : rédaction en chef seulement.
    Route::prefix('parametres')->middleware('role:admin')->name('admin.settings.')->group(function () {
        Route::get('/', [SettingsAdminController::class, 'index'])->name('index');
        Route::post('/', [SettingsAdminController::class, 'update'])->name('update');
    });
});
