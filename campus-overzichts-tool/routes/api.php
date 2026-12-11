<?php

use App\Http\Controllers\AssignmentClaimController;
use App\Http\Controllers\AssignmentController;
use App\Http\Controllers\AssignmentFavoritesController;
use App\Http\Controllers\AssignmentTagController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\ClientTagController;
use App\Http\Controllers\ContactPersonController;
use App\Http\Controllers\ContractorController;
use App\Http\Controllers\ContractorTagController;
use App\Http\Controllers\KeywordController;
use App\Http\Controllers\SourceController;
use App\Http\Controllers\TagController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Alle routes krijgen automatisch het prefix /api
// kijk in docs endpoints.md voor info guys

// deze is open
Route::middleware(['web', 'throttle:5,1'])->group(function () {
    Route::post('users', [UserController::class, 'store'])->name('users.store');
});

// Alleen voor ingelogde gebruikers
Route::middleware(['web', 'auth', 'role:municipality,admin'])->group(function () {
    Route::patch('profile', [UserController::class, 'updateProfile']);
    Route::apiResource('assignments', AssignmentController::class);
    Route::apiResource('assignment-claims', AssignmentClaimController::class);
    Route::apiResource('assignments.tags', AssignmentTagController::class)->only(['index', 'store', 'destroy']);
    Route::get('assignment-favorites', [AssignmentFavoritesController::class, 'index'])->name('assignment-favorites.index');
    Route::post('assignment-favorites', [AssignmentFavoritesController::class, 'store'])->name('assignment-favorites.store');
    Route::delete('assignment-favorites/{user}/{assignment}', [AssignmentFavoritesController::class, 'destroy'])
        ->name('assignment-favorites.destroy');
    Route::apiResource('clients', ClientController::class);
    Route::apiResource('client-tags', ClientTagController::class)->only('store');
    Route::apiResource('contact-persons', ContactPersonController::class);
    Route::apiResource('contractors', ContractorController::class);
    Route::apiResource('contractor-tags', ContractorTagController::class)->only('store');
    Route::apiResource('tags', TagController::class);
    Route::apiResource('keywords', KeywordController::class);
    Route::apiResource('sources', SourceController::class);
});

// alleen voor admins
Route::middleware(['web', 'auth', 'role:admin'])->group(function () {
    Route::apiResource('users', UserController::class)->except('store');
});
