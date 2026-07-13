<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\BookUserController;
use App\Http\Controllers\ReviewController;

Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);
    Route::post('google', [AuthController::class, 'verifyGoogleToken']);
});

Route::prefix('books')->group(function () {
    Route::get('/', [BookController::class, 'index']);
    Route::post('/', [BookUserController::class, 'store']);
    Route::get('/{id}', [BookController::class, 'show']);
});

Route::prefix('library')->middleware('auth:sanctum')->group(function () {
    Route::get('/', [BookUserController::class, 'index']);
});

Route::prefix('review')->middleware('auth:sanctum')->group(function () {
    Route::get('/user/{user}', [ReviewController::class, 'ListReviewsByUserId']);
    Route::post('/', [ReviewController::class, 'create']);
    Route::put('/{review}', [ReviewController::class, 'update']);
    Route::delete('/{review}', [ReviewController::class, 'destroy']);
});




