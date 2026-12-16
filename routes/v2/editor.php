<?php

use App\Http\Controllers\Admin\Editor\ArticleEditorController;
use App\Http\Controllers\Admin\Editor\IssueEditorController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Refonte I (#55) : éditeur d'article et numéros (administration v2)
|--------------------------------------------------------------------------
| Chargé par RouteServiceProvider (groupe `web` + `design.v2`). Toutes les actions qui modifient
| des données sont en POST (CSRF). Les écrans v1 `admin.articles.*` / `admin.issues.*` restent inchangés.
*/

Route::prefix('admin')->middleware(['auth', 'role:admin|manager'])->group(function () {
    Route::prefix('editeur')->controller(ArticleEditorController::class)->group(function () {
        Route::get('/', 'index')->name('admin.editor.index');
        Route::get('/articles/nouveau', 'create')->name('admin.editor.create');
        Route::post('/articles', 'store')->name('admin.editor.store');
        Route::get('/articles/{article}/modifier', 'edit')->whereNumber('article')->name('admin.editor.edit');
        Route::post('/articles/{article}', 'update')->whereNumber('article')->name('admin.editor.update');
        Route::get('/articles/{article}/apercu', 'preview')->whereNumber('article')->name('admin.editor.preview');
        Route::post('/articles/{article}/supprimer', 'destroy')->whereNumber('article')->name('admin.editor.destroy');
    });

    Route::prefix('numeros')->controller(IssueEditorController::class)->group(function () {
        Route::get('/', 'index')->name('admin.issues-v2.index');
        Route::get('/nouveau', 'create')->name('admin.issues-v2.create');
        Route::post('/', 'store')->name('admin.issues-v2.store');
        Route::get('/{issue}/modifier', 'edit')->whereNumber('issue')->name('admin.issues-v2.edit');
        Route::post('/{issue}', 'update')->whereNumber('issue')->name('admin.issues-v2.update');
        Route::get('/{issue}/apercu', 'preview')->whereNumber('issue')->name('admin.issues-v2.preview');
        Route::post('/{issue}/supprimer', 'destroy')->whereNumber('issue')->name('admin.issues-v2.destroy');
        // Publication : rédaction en chef seulement.
        Route::post('/{issue}/publier', 'publish')->whereNumber('issue')->middleware('role:admin')->name('admin.issues-v2.publish');
        Route::post('/{issue}/depublier', 'unpublish')->whereNumber('issue')->middleware('role:admin')->name('admin.issues-v2.unpublish');
    });
});
