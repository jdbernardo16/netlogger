<?php

use App\Http\Controllers\Api\QuickAddController;
use App\Http\Controllers\Api\SessionCheckinController;
use App\Http\Controllers\Api\StationSearchController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'approved'])->group(function () {
    Route::get('/stations/search', StationSearchController::class)->name('api.stations.search');
    Route::post('/sessions/{session}/checkins', [SessionCheckinController::class, 'store'])->name('api.checkins.store');
    Route::post('/sessions/{session}/quick-checkins', [SessionCheckinController::class, 'quickStore'])->name('api.checkins.quick');
    Route::patch('/checkins/{checkin}/acknowledge', [SessionCheckinController::class, 'acknowledge'])->name('api.checkins.acknowledge');
    Route::post('/database/quick', QuickAddController::class)->name('api.database.quick');
});
