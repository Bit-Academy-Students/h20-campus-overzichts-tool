<?php

use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/login', function () {
    return view('loginpage');
})->name('loginpage');

Route::get('/signup', function () {
    return view('signuppage');
})->name('signup');

Route::post('/login', [UserController::class, 'login'])->name('login');

Route::middleware('auth')->group(function () {
    Route::get('/', fn () => view('dashboard'));
    Route::get('/dashboard', fn () => view('dashboard'))->name('dashboard');
    Route::get('/map', fn () => view('waterlandmap'))->name('waterlandmap');
    Route::get('/overview', fn () => view('overview'))->name('overview');
});
