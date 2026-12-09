<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CatalogController;
use App\Http\Controllers\Api\UserController;
use App\Http\Middleware\RequireApiToken;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::prefix('v1')->group(function () {
    Route::get('films', [CatalogController::class, 'index']);
    Route::get('films/{film}', [CatalogController::class, 'show']);
    Route::get('films/{film}/reviews', [CatalogController::class, 'reviews']);
    Route::get('categories', [CatalogController::class, 'categories']);
    Route::get('countries', [CatalogController::class, 'countries']);
    Route::get('genders', [CatalogController::class, 'genders']);
    Route::middleware('throttle:15,1')->group(function () {
        Route::post('auth/signup', [AuthController::class, 'signup']);
        Route::post('auth/signin', [AuthController::class, 'signin']);
    });

    Route::middleware(['auth:sanctum', RequireApiToken::class])->group(function () {
        Route::post('auth/signout', [AuthController::class, 'signout']);
        Route::get('users/{user}', [UserController::class, 'show']);
        Route::put('users', [UserController::class, 'update']);
        Route::delete('users', [UserController::class, 'destroy']);
        Route::get('users/{user}/reviews', [UserController::class, 'reviews']);
        Route::post('users/{user}/reviews', [UserController::class, 'storeReview']);
        Route::delete('users/{user}/reviews/{id}', [UserController::class, 'destroyReview']);
        Route::get('users/{user}/ratings', [UserController::class, 'ratings']);
        Route::post('users/{user}/ratings', [UserController::class, 'storeRating']);
        Route::delete('users/{user}/ratings/{id}', [UserController::class, 'destroyRating']);
    });
});
