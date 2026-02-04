<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookUserController;

Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);
});

Route::prefix('books')->middleware('auth:sanctum')->group(function () {
    Route::get('/', [BookUserController::class, 'index']);
    Route::post('/', [BookUserController::class, 'store']);
});

