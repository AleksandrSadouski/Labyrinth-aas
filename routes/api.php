<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BoardController;
use App\Http\Controllers\GameController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\ProfileController;

Route::post('/auth/login', [AuthController::class, 'loginProfile']);
Route::post('/auth/register', [AuthController::class, 'registerProfile']);

Route::middleware('auth:sanctum')->group(function () {
    Route::delete('/menu/logout', [ProfileController::class, 'exitProfile'])->middleware('throttle:30,1');
    Route::delete('/menu/delete', [ProfileController::class, 'deleteProfile'])->middleware('throttle:1,1');
    Route::get('/menu/stats', [ProfileController::class, 'showStatsProfile'])->middleware('throttle:60,1');
    Route::get('/menu/stats/other', [ProfileController::class, 'showStatsOtherProfile'])->middleware('throttle:60,1');
    Route::patch('/menu/name', [ProfileController::class, 'renameProfile'])->middleware('throttle:5,1');
    Route::patch('/menu/password', [ProfileController::class, 'changePassword'])->middleware('throttle:1,1');
    Route::put('/menu/reset', [ProfileController::class, 'resetProfile'])->middleware('throttle:1,1');

    Route::post('/menu/create', [RoomController::class, 'createRoom'])->middleware('throttle:10,1');
    Route::post('/menu/join', [RoomController::class, 'joinRoom'])->middleware('throttle:30,1');

    Route::get('/menu/leaderboard', [BoardController::class, 'showLeaderboard'])->middleware('throttle:60,1');
    Route::get('/menu/codeboard', [BoardController::class, 'showCodeboard'])->middleware('throttle:60,1');

    Route::patch('/game/codeboard', [GameController::class, 'toggleCodeboard'])->middleware('throttle:60,1');
    Route::post('/game/moves', [GameController::class, 'makeMove'])->middleware('throttle:80,1');
    Route::post('/game/message', [GameController::class, 'writeMessage'])->middleware('throttle:30,1');
    Route::post('/game/exit', [GameController::class, 'exitRoom'])->middleware('throttle:30,1');
    Route::delete('/game/cancel', [GameController::class, 'cancelRoom'])->middleware('throttle:30,1');
    
    Route::get('/poll', [GameController::class, 'checkRoom'])->middleware('throttle:30,1');
});