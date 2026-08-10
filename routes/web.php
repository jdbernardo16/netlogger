<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/approval', fn () => Inertia::render('ApprovalNotice'))
    ->middleware(['auth'])
    ->name('approval.pending');

Route::middleware(['auth', 'approved'])->group(function () {
    Route::get('/', [\App\Http\Controllers\SessionController::class, 'index'])->name('dashboard');
    Route::post('/sessions', [\App\Http\Controllers\SessionController::class, 'store'])->name('sessions.store');
    Route::post('/sessions/{session}/end', [\App\Http\Controllers\SessionController::class, 'end'])->name('sessions.end');
    Route::get('/sessions/{session}', [\App\Http\Controllers\SessionController::class, 'show'])->name('sessions.show');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/database', [\App\Http\Controllers\DatabaseEntryController::class, 'index'])->name('database.index');
    Route::middleware('admin')->group(function () {
        Route::post('/database', [\App\Http\Controllers\DatabaseEntryController::class, 'store'])->name('database.store');
        Route::patch('/database/{entry}', [\App\Http\Controllers\DatabaseEntryController::class, 'update'])->name('database.update');
        Route::delete('/database/{entry}', [\App\Http\Controllers\DatabaseEntryController::class, 'destroy'])->name('database.destroy');
    });
});

Route::middleware(['auth', 'approved', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/users', [\App\Http\Controllers\Admin\UserAdminController::class, 'index'])->name('users.index');
    Route::post('/users/{user}/approve', [\App\Http\Controllers\Admin\UserAdminController::class, 'approve'])->name('users.approve');
    Route::post('/users/{user}/reject', [\App\Http\Controllers\Admin\UserAdminController::class, 'reject'])->name('users.reject');
    Route::patch('/users/{user}/role', [\App\Http\Controllers\Admin\UserAdminController::class, 'updateRole'])->name('users.role');
});

require __DIR__.'/auth.php';
