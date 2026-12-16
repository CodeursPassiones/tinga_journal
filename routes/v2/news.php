<?php

use App\Http\Controllers\Admin\CallAdminController;
use App\Http\Controllers\Admin\NewsAdminController;
use App\Http\Controllers\Web\CallWebController;
use App\Http\Controllers\Web\NewsWebController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Refonte A (#47) : actualités, appels à contributions, flux RSS
|--------------------------------------------------------------------------
| Chargé par RouteServiceProvider (groupe `web` + `design.v2`).
*/

// Public
Route::get('/actualites', [NewsWebController::class, 'index'])->name('v2.news.index');
Route::get('/actualites/rss', [NewsWebController::class, 'rss'])->name('v2.news.rss');
Route::get('/actualites/{slug}', [NewsWebController::class, 'show'])->name('v2.news.show');
Route::get('/appels-a-contributions', [CallWebController::class, 'index'])->name('v2.calls.index');
Route::get('/appels-a-contributions/{slug}', [CallWebController::class, 'show'])->name('v2.calls.show');

// Administration v2 (rédaction en chef et gestion)
Route::middleware(['auth', 'role:admin|manager'])->prefix('admin')->group(function () {
    Route::prefix('actualites')->name('admin.news.')->group(function () {
        Route::get('/', [NewsAdminController::class, 'index'])->name('index');
        Route::get('/nouvelle', [NewsAdminController::class, 'create'])->name('create');
        Route::post('/', [NewsAdminController::class, 'store'])->name('store');
        Route::get('/{news}/modifier', [NewsAdminController::class, 'edit'])->name('edit')->whereNumber('news');
        Route::put('/{news}', [NewsAdminController::class, 'update'])->name('update')->whereNumber('news');
        Route::post('/{news}/publication', [NewsAdminController::class, 'toggle'])->name('toggle')->whereNumber('news');
        Route::delete('/{news}', [NewsAdminController::class, 'destroy'])->name('destroy')->whereNumber('news');
    });

    Route::prefix('appels')->name('admin.calls.')->group(function () {
        Route::get('/', [CallAdminController::class, 'index'])->name('index');
        Route::get('/nouveau', [CallAdminController::class, 'create'])->name('create');
        Route::post('/', [CallAdminController::class, 'store'])->name('store');
        Route::get('/{call}/modifier', [CallAdminController::class, 'edit'])->name('edit')->whereNumber('call');
        Route::put('/{call}', [CallAdminController::class, 'update'])->name('update')->whereNumber('call');
        Route::post('/{call}/publication', [CallAdminController::class, 'toggle'])->name('toggle')->whereNumber('call');
        Route::delete('/{call}', [CallAdminController::class, 'destroy'])->name('destroy')->whereNumber('call');
    });
});
