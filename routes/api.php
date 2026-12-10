<?php

use App\Http\Controllers\Api\V1\ApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('/health', fn () => response()->json(['status' => 'ok', 'service' => 'TicketInvite API v1']));
    Route::get('/events', [ApiController::class, 'events']);
    Route::get('/events/{event}/stats', [ApiController::class, 'eventStats']);
    Route::get('/ticket/{code}', [ApiController::class, 'ticket']);
    Route::post('/checkin', [ApiController::class, 'checkin']);
});
