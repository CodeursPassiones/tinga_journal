<?php

use App\Http\Controllers\Espace\DashboardController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Refonte 0 : coque de l'espace /espace
|--------------------------------------------------------------------------
| Chargé automatiquement par RouteServiceProvider (groupe `web` + `design.v2`).
| Les lots suivants ajoutent leurs routes `espace.*` dans LEUR fichier
| (routes/v2/<lot>.php), à l'intérieur de Route::prefix('espace')->middleware('auth').
*/

Route::prefix('espace')->middleware('auth')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('espace.dashboard');
});
