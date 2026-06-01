<?php

use App\Http\Controllers\ChatController;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json(['status' => 'ok']));
Route::get('/', [ChatController::class, 'index']);
Route::post('/messages', [ChatController::class, 'store']);
