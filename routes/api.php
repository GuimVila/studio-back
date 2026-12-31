<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ContactController;
use App\Http\Controllers\Api\ReadingProgressController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\EmailVerificationController;
use App\Http\Controllers\Api\NewsletterController;
use App\Http\Controllers\Api\NewsletterSendController;
use App\Http\Controllers\Api\GameRoomController;

/*
|--------------------------------------------------------------------------
| Public routes (no auth)
|--------------------------------------------------------------------------
*/

Route::post('/contact', [ContactController::class, 'store'])->middleware('throttle:5,1');
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
    ->middleware('throttle:10,1')
    ->name('verification.verify');
Route::post('/newsletter/subscribe', [NewsletterController::class, 'subscribe'])->middleware('throttle:5,1');
Route::get('/newsletter/confirm/{token}', [NewsletterController::class, 'confirm']);
Route::get('/newsletter/unsubscribe/{token}', [NewsletterController::class, 'unsubscribe']);

/*
|--------------------------------------------------------------------------
| Protected routes (auth:sanctum)
|--------------------------------------------------------------------------
*/

Route::middleware('auth:sanctum')->group(function () {

    // Auth
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/logout-all', [AuthController::class, 'logoutAll']);
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'resend'])
        ->middleware('throttle:5,1')
        ->name('verification.send');

    // Reading progress
    Route::get('/reading-progress', [ReadingProgressController::class, 'index']);
    Route::post('/reading-progress/read', [ReadingProgressController::class, 'markAsRead']);
    Route::patch('/reading-progress', [ReadingProgressController::class, 'update']);

    // Resources game: rooms with friends
    Route::post('/game/rooms', [GameRoomController::class, 'store'])->middleware('throttle:10,1');
    Route::post('/game/rooms/{code}/join', [GameRoomController::class, 'join'])->middleware('throttle:20,1');
    Route::post('/game/rooms/{code}/chat', [GameRoomController::class, 'chat'])->middleware('throttle:30,1');

    // Newsletter
    Route::post('/newsletter/send-new-resource', [NewsletterSendController::class, 'sendNewResource'])->middleware('throttle:5,1');
});
