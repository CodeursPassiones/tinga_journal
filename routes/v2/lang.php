<?php

use App\Http\Controllers\LocaleController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Refonte J (#56) : sélecteur de langue FR / EN
|--------------------------------------------------------------------------
| Chargé par RouteServiceProvider (groupe `web` + `design.v2`). GET (lien du sélecteur) et POST (formulaire,
| CSRF) : dans les deux cas, seule la préférence de langue est modifiée.
*/

Route::match(['get', 'post'], '/langue/{locale}', [LocaleController::class, 'switch'])
    ->where('locale', 'fr|en')
    ->name('lang.switch');
