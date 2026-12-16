<?php

use App\Http\Controllers\Admin\UserRoleAdminController;
use App\Http\Controllers\Espace\ProfileController;
use App\Http\Controllers\Web\InvitationWebController;
use App\Http\Controllers\Web\RegisterWebController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Refonte E (#51) : inscription, invitations, profil, utilisateurs et rôles
|--------------------------------------------------------------------------
| Chargé par RouteServiceProvider (groupe `web` + `design.v2`).
*/

// Inscription publique (visiteurs non connectés).
Route::middleware('guest')->group(function () {
    Route::get('/inscription', [RegisterWebController::class, 'show'])->name('v2.register');
    Route::post('/inscription', [RegisterWebController::class, 'store'])->middleware('throttle:6,60')->name('v2.register.store');
    Route::get('/inscription/confirmation', [RegisterWebController::class, 'done'])->name('v2.register.done');
    Route::post('/inscription/renvoyer', [RegisterWebController::class, 'resend'])->middleware('throttle:3,60')->name('v2.verification.resend');
});

// Lien signé reçu par courriel (accessible connecté ou non).
Route::get('/inscription/verification/{id}/{hash}', [RegisterWebController::class, 'verify'])
    ->whereNumber('id')->middleware(['signed', 'throttle:20,1'])->name('verification.verify');

// Invitation : le même lien signé affiche le formulaire (GET) et l'enregistre (POST).
Route::middleware(['signed', 'throttle:20,1'])->group(function () {
    Route::get('/invitation/{user}', [InvitationWebController::class, 'show'])->whereNumber('user')->name('v2.invitation.show');
    Route::post('/invitation/{user}', [InvitationWebController::class, 'accept'])->whereNumber('user')->name('v2.invitation.accept');
});

// Profil dans l'espace.
Route::prefix('espace')->middleware('auth')->group(function () {
    Route::get('/mon-compte', [ProfileController::class, 'show'])->name('espace.account');
    Route::post('/mon-compte', [ProfileController::class, 'update'])->name('espace.profile.update');
    Route::post('/mon-compte/mot-de-passe', [ProfileController::class, 'password'])->name('espace.profile.password');
});

// Administration des utilisateurs et rôles : rédaction en chef seulement.
Route::prefix('admin/utilisateurs')->middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/', [UserRoleAdminController::class, 'index'])->name('admin.users-roles.index');
    Route::get('/inviter', [UserRoleAdminController::class, 'create'])->name('admin.users-roles.create');
    Route::post('/inviter', [UserRoleAdminController::class, 'invite'])->name('admin.users-roles.invite');
    Route::get('/{user}', [UserRoleAdminController::class, 'show'])->whereNumber('user')->name('admin.users-roles.show');
    Route::post('/{user}/roles', [UserRoleAdminController::class, 'roles'])->whereNumber('user')->name('admin.users-roles.roles');
    Route::post('/{user}/suspendre', [UserRoleAdminController::class, 'suspend'])->whereNumber('user')->name('admin.users-roles.suspend');
    Route::post('/{user}/reactiver', [UserRoleAdminController::class, 'reactivate'])->whereNumber('user')->name('admin.users-roles.reactivate');
    Route::post('/{user}/reinviter', [UserRoleAdminController::class, 'reinvite'])->whereNumber('user')->name('admin.users-roles.reinvite');
    Route::post('/{user}/supprimer', [UserRoleAdminController::class, 'destroy'])->whereNumber('user')->name('admin.users-roles.destroy');
});
