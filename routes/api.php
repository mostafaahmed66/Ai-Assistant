<?php

use App\Http\Controllers\Api\ChatController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');
Route::post('/chat', [ChatController::class, 'handle']);
Route::get('/test-ai', function (\App\Services\AiIntentService $ai) {
    return $ai->extractFilters("عايز تيشيرت كاجوال بـ 800 جنيه");
});
