<?php

use App\Http\Controllers\Web\Issues\ArticleExportController;
use App\Http\Controllers\Web\Issues\PublicationController;
use Illuminate\Support\Facades\Route;

/*
| Refonte D (#50) : numéros publiés, page d'un numéro, exports de citation.
| Chargé par RouteServiceProvider (web + design.v2 : 404 tant que le flag est coupé).
*/
Route::get('/publications', [PublicationController::class, 'index'])->name('v2.issues.index');
Route::get('/publications/{issue}', [PublicationController::class, 'show'])->whereNumber('issue')->name('v2.issues.show');
Route::get('/citation/{article}/bibtex', [ArticleExportController::class, 'bibtex'])->whereNumber('article')->name('v2.articles.bibtex');
Route::get('/citation/{article}/ris', [ArticleExportController::class, 'ris'])->whereNumber('article')->name('v2.articles.ris');
