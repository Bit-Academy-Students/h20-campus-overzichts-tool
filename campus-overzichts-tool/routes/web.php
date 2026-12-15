<?php

use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/login', function () {
    return view('loginpage');
})->name('loginpage');

Route::get('/signup', function () {
    return view('signuppage');
})->name('signup');

Route::get('/signupredirect', function () {
    return view('signupredirect');
})->middleware(['auth', 'role:pending'])->name('signupredirect');

Route::post('/login', [UserController::class, 'login'])->name('login')->middleware('throttle:5,1');

Route::middleware(['auth', 'role:municipality,admin'])->group(function () {
    Route::get('/', fn() => view('dashboard'));
    Route::get('/dashboard', fn() => view('dashboard'))->name('dashboard');
    Route::get('/map', fn() => view('waterlandmap'))->name('waterlandmap');
    Route::get('/overview', fn() => view('overview'))->name('overview');
    Route::get('/articles/create', fn() => view('create'))->name('articles.create');
    Route::get('/contact-persons', fn() => view('contactpersons'))->name('contactpersons');
    Route::get('/contact-persons/create', fn() => view('contactpersoncreate'))->name('contactpersons.create');
});

route::middleware(['auth', 'role:admin'])->group(function(){
    Route::get('/adminpanel', fn() => view('adminpanel'))->name('adminpanel');
});
