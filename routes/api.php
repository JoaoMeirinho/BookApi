<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\BookUserController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\FollowController;
use App\Http\Controllers\PostController;

Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);
    Route::post('google', [AuthController::class, 'verifyGoogleToken']);
    Route::post('logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');
});

Route::prefix('books')->group(function () {
    Route::get('/', [BookController::class, 'index']);
    Route::post('/', [BookUserController::class, 'store'])->middleware('auth:sanctum');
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

Route::prefix('follow')->middleware('auth:sanctum')->group(function () {
    Route::post('/{user}', [FollowController::class, 'follow']);
    Route::get('/{user}/followers', [FollowController::class, 'listFollowers']);
    Route::get('/{user}/following', [FollowController::class, 'listFollowing']);
});

Route::prefix('posts')->group(function () {
    Route::get('/', [PostController::class, 'index']);
    Route::get('/feed', [PostController::class, 'feed'])->middleware('auth:sanctum');
    Route::get('/{post}', [PostController::class, 'show']);
    Route::post('/', [PostController::class, 'store'])->middleware('auth:sanctum');
    Route::put('/{post}', [PostController::class, 'update'])->middleware('auth:sanctum');
    Route::delete('/{post}', [PostController::class, 'destroy'])->middleware('auth:sanctum');
    Route::post('/{post}/like', [PostController::class, 'like'])->middleware('auth:sanctum');
});

Route::prefix('comment')->group(function () {
    Route::get('/post/{postId}/top', [CommentController::class, 'listTopLevelCommentsByPostId']);
    Route::get('/post/{postId}/all', [CommentController::class, 'listCommentsByPostId']);
    Route::post('/', [CommentController::class, 'create'])->middleware('auth:sanctum');
    Route::delete('/{comment}', [CommentController::class, 'destroy'])->middleware('auth:sanctum');
});

