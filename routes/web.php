<?php

use App\Http\Controllers\DatabaseEntryController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SessionController;
use App\Http\Controllers\SessionExportController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/approval', fn () => Inertia::render('ApprovalNotice'))
    ->middleware(['auth'])
    ->name('approval.pending');

Route::middleware(['auth', 'approved'])->group(function () {
    Route::get('/', [SessionController::class, 'index'])->name('dashboard');
    Route::get('/design-system', \App\Http\Controllers\DesignSystemController::class)->name('design-system');
    Route::post('/sessions', [SessionController::class, 'store'])->name('sessions.store');
    Route::post('/sessions/{session}/end', [SessionController::class, 'end'])->name('sessions.end');
    Route::get('/sessions/{session}', [SessionController::class, 'show'])->name('sessions.show');
    Route::get('/sessions/{session}/export', [SessionExportController::class, 'csv'])->name('sessions.export');
    Route::get('/sessions/{session}/print', [SessionExportController::class, 'print'])->name('sessions.print');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/database', [DatabaseEntryController::class, 'index'])->name('database.index');
    Route::middleware('admin')->group(function () {
        Route::post('/database', [DatabaseEntryController::class, 'store'])->name('database.store');
        Route::patch('/database/{entry}', [DatabaseEntryController::class, 'update'])->name('database.update');
        Route::delete('/database/{entry}', [DatabaseEntryController::class, 'destroy'])->name('database.destroy');
    });
});

Route::middleware(['auth', 'approved', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/users', [\App\Http\Controllers\Admin\UserAdminController::class, 'index'])->name('users.index');
    Route::post('/users/{user}/approve', [\App\Http\Controllers\Admin\UserAdminController::class, 'approve'])->name('users.approve');
    Route::post('/users/{user}/reject', [\App\Http\Controllers\Admin\UserAdminController::class, 'reject'])->name('users.reject');
    Route::patch('/users/{user}/role', [\App\Http\Controllers\Admin\UserAdminController::class, 'updateRole'])->name('users.role');
});

require __DIR__.'/auth.php';
