<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\CountryController;

use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\FilmController;
use App\Http\Controllers\Admin\CategoryFilmController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

Route::name('admin.')->group(function () {
    Route::middleware('guest:admin')->group(function () {
        Route::get('/login', [AuthController::class, 'index'])->name('login');
        Route::post('/login', [AuthController::class, 'login'])
            ->middleware('throttle:10,1')
            ->name('login.store');
    });

    Route::middleware('auth:admin')->group(function () {
        Route::get('/', DashboardController::class)->name('dashboard');
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
        Route::resource('countries', CountryController::class)->except('show');
        Route::resource('categories', CategoryController::class)->except('show');
        Route::resource('films', FilmController::class);
        Route::resource('films.categories', CategoryFilmController::class)->only(['index', 'create', 'store', 'destroy']);
        Route::resource('users', UserController::class)->only(['index', 'destroy']);
        Route::patch('users/{user}/restore', [UserController::class, 'restore'])->whereNumber('user')->name('users.restore');
    });
});
