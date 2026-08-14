<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\ExploreController;
use App\Http\Controllers\LikeController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

// Public authentication routes
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Protected routes (require a valid Sanctum token)
Route::middleware('auth:sanctum')->group(function () {
    // Auth / session
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // Explore
    Route::get('/explore', [ExploreController::class, 'index']);

    // Messages
    Route::get('/conversations', [MessageController::class, 'conversations']);
    Route::get('/messages/unread', [MessageController::class, 'unread']);
    Route::get('/messages/{user}', [MessageController::class, 'thread']);
    Route::post('/messages/{user}', [MessageController::class, 'send']);

    // Feed & posts
    Route::get('/posts', [PostController::class, 'index']);
    Route::post('/posts', [PostController::class, 'store']);
    Route::get('/posts/{post}', [PostController::class, 'show']);
    Route::delete('/posts/{post}', [PostController::class, 'destroy']);

    // Comments
    Route::post('/posts/{post}/comments', [CommentController::class, 'store']);
    Route::delete('/comments/{comment}', [CommentController::class, 'destroy']);

    // Likes
    Route::post('/posts/{post}/like', [LikeController::class, 'toggle']);

    // Profiles
    Route::get('/users/{user}', [ProfileController::class, 'show']);
    Route::put('/profile', [ProfileController::class, 'update']);
});
