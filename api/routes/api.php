<?php

use App\Http\Controllers\Api\ChatController;
use App\Http\Controllers\Api\DocumentController;
use Illuminate\Support\Facades\Route;

Route::get('/documents', [DocumentController::class, 'index']);
Route::post('/documents', [DocumentController::class, 'store'])->middleware('throttle:uploads');
Route::delete('/documents/{document}', [DocumentController::class, 'destroy']);

Route::post('/chat', ChatController::class)->middleware('throttle:questions');
