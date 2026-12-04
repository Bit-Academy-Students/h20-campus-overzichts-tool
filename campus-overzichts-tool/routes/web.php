<?php

use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('dashboard');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->name('dashboard');

Route::get('/login', function () {
    return view('loginpage');
})->name('loginpage');

Route::get('/waterlandmap', function () {
    return view('waterlandmap');
})->name('waterlandmap');

Route::get('/overview', function () {
    return view('overview');
})->name('overview');

Route::get('/signup', function () {
    return view('signuppage');
})->name('signup');

Route::get('/adminpanel', function () {
    return view('adminpanel');
})->name('adminpanel');

Route::post('/login', [UserController::class, 'login'])->name('login');
