<?php

use App\Http\Controllers\Admin\SubmissionAdminController;
use App\Http\Controllers\Admin\SubmissionWorkflowController;
use App\Http\Controllers\Espace\ReviewController;
use App\Http\Controllers\Espace\SubmissionRevisionController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Refonte G (#53) : circuit éditorial, évaluateurs, messages
|--------------------------------------------------------------------------
| Chargé par RouteServiceProvider (groupe `web` + `design.v2`). Toutes les actions sont en POST (CSRF).
*/

// Rédaction (admin|manager) : fiche et actions sur une soumission. La décision est réservée à `admin`.
Route::prefix('admin/soumissions')->middleware(['auth', 'role:admin|manager'])->group(function () {
    Route::get('/{submission}', [SubmissionAdminController::class, 'show'])->whereNumber('submission')->name('admin.submissions.show');

    Route::controller(SubmissionWorkflowController::class)->group(function () {
        Route::post('/{submission}/evaluation', 'startReview')->whereNumber('submission')->name('admin.submissions.start-review');
        Route::post('/{submission}/evaluateurs', 'assign')->whereNumber('submission')->name('admin.submissions.reviewers.assign');
        Route::post('/{submission}/evaluateurs/invitation', 'invite')->whereNumber('submission')->name('admin.submissions.reviewers.invite');
        Route::post('/evaluations/{assignment}/relance', 'remind')->whereNumber('assignment')->name('admin.submissions.reviewers.remind');
        Route::post('/evaluations/{assignment}/echeance', 'updateDue')->whereNumber('assignment')->name('admin.submissions.reviewers.due');
        Route::post('/evaluations/{assignment}/retrait', 'removeReviewer')->whereNumber('assignment')->name('admin.submissions.reviewers.remove');
        Route::post('/evaluations/{assignment}/messages', 'reviewerMessage')->whereNumber('assignment')->name('admin.submissions.reviewers.messages');
        Route::post('/{submission}/messages', 'authorMessage')->whereNumber('submission')->name('admin.submissions.messages');
        Route::post('/{submission}/retrait', 'withdraw')->whereNumber('submission')->name('admin.submissions.withdraw');
        Route::post('/{submission}/article', 'prepareArticle')->whereNumber('submission')->name('admin.submissions.prepare-article');
        Route::post('/{submission}/decision', 'decide')->whereNumber('submission')->middleware('role:admin')->name('admin.submissions.decide');
    });
});

// Auteur : version révisée et messages avec la rédaction (contrôle de propriété dans le contrôleur).
Route::prefix('espace/soumissions')->middleware(['auth', 'role:author'])->controller(SubmissionRevisionController::class)->group(function () {
    Route::get('/{submission}/revision', 'create')->whereNumber('submission')->name('espace.submissions.revise');
    Route::post('/{submission}/revision', 'store')->whereNumber('submission')->name('espace.submissions.revise.store');
    Route::post('/{submission}/messages', 'message')->whereNumber('submission')->name('espace.submissions.messages');
});

// Évaluateur : invitations, rapports, manuscrit anonymisé uniquement.
Route::prefix('espace/evaluations')->middleware(['auth', 'role:reviewer'])->controller(ReviewController::class)->group(function () {
    Route::get('/', 'index')->name('espace.reviews.index');
    Route::get('/{assignment}', 'show')->whereNumber('assignment')->name('espace.reviews.show');
    Route::post('/{assignment}/reponse', 'respond')->whereNumber('assignment')->name('espace.reviews.respond');
    Route::post('/{assignment}/rapport', 'save')->whereNumber('assignment')->name('espace.reviews.save');
    Route::get('/{assignment}/manuscrit/{file}', 'manuscript')->whereNumber(['assignment', 'file'])->name('espace.reviews.manuscript');
    Route::post('/{assignment}/messages', 'message')->whereNumber('assignment')->name('espace.reviews.messages');
});
