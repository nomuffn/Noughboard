<?php

use App\Http\Controllers\Api\DataSyncController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum'])->group(function () {
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    Route::get('/data', [DataSyncController::class, 'fetch']);
    Route::post('/data', [DataSyncController::class, 'save']);
});
