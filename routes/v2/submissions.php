<?php

use App\Http\Controllers\Admin\SubmissionAdminController;
use App\Http\Controllers\Espace\SubmissionController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Refonte F (#52) : soumission en ligne
|--------------------------------------------------------------------------
| Chargé par RouteServiceProvider (groupe `web` + `design.v2`).
*/

Route::prefix('espace/soumissions')->middleware('auth')->group(function () {
    // Réservé au rôle auteur.
    Route::middleware('role:author')->group(function () {
        Route::get('/', [SubmissionController::class, 'index'])->name('espace.submissions.index');
        Route::get('/nouvelle', [SubmissionController::class, 'create'])->name('espace.submissions.create');
        Route::post('/', [SubmissionController::class, 'store'])->name('espace.submissions.store');
        Route::get('/{submission}/etape/{step}', [SubmissionController::class, 'step'])
            ->whereNumber(['submission', 'step'])->name('espace.submissions.step');
        Route::post('/{submission}/etape/{step}', [SubmissionController::class, 'save'])
            ->whereNumber(['submission', 'step'])->name('espace.submissions.save');
        Route::delete('/{submission}', [SubmissionController::class, 'destroy'])
            ->whereNumber('submission')->name('espace.submissions.destroy');
        Route::post('/fichiers/{file}/supprimer', [SubmissionController::class, 'destroyFile'])
            ->whereNumber('file')->name('espace.submissions.files.destroy');
    });

    // Contrôle de propriété dans le contrôleur (403 pour tout autre utilisateur connecté).
    Route::get('/{submission}', [SubmissionController::class, 'show'])->whereNumber('submission')->name('espace.submissions.show');
    Route::post('/{submission}/retrait', [SubmissionController::class, 'withdraw'])->whereNumber('submission')->name('espace.submissions.withdraw');
    // Téléchargement : propriétaire ou admin|manager (fichiers sur le disque privé).
    Route::get('/fichiers/{file}', [SubmissionController::class, 'download'])->whereNumber('file')->name('espace.submissions.files.download');
});

// Rédaction : liste des soumissions reçues (lecture seule ; le circuit complet est le lot G).
Route::prefix('admin/soumissions')->middleware(['auth', 'role:admin|manager'])->group(function () {
    Route::get('/', [SubmissionAdminController::class, 'index'])->name('admin.submissions.index');
});
