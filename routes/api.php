<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\EquipmentController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\TicketController;
use Illuminate\Support\Facades\Route;

// API do aplicativo (iPhone e Android). Autenticação por token.
Route::post('login', [AuthController::class, 'login'])->middleware('throttle:api');

Route::middleware(['auth:sanctum', 'account.api', 'throttle:api'])->group(function () {
    Route::get('me', [AuthController::class, 'me']);
    Route::post('logout', [AuthController::class, 'logout']);
    Route::put('password', [AuthController::class, 'password']);

    Route::get('tickets', [TicketController::class, 'index']);
    Route::post('tickets', [TicketController::class, 'store']);
    Route::get('tickets/{ticket}', [TicketController::class, 'show']);
    Route::patch('tickets/{ticket}', [TicketController::class, 'update']);
    Route::post('tickets/{ticket}/assume', [TicketController::class, 'assume']);
    Route::post('tickets/{ticket}/comments', [TicketController::class, 'comment']);
    Route::post('tickets/{ticket}/confirm', [TicketController::class, 'confirm']);
    Route::get('tickets/{ticket}/photos/{attachment}', [TicketController::class, 'photo']);

    Route::get('notifications', [NotificationController::class, 'index']);
    Route::post('notifications/read', [NotificationController::class, 'read']);

    Route::get('equipment', [EquipmentController::class, 'index']);
    Route::post('equipment', [EquipmentController::class, 'store']);
    Route::patch('equipment/{equipment}', [EquipmentController::class, 'update']);
});
