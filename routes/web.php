<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\QueueController;
use App\Http\Middleware\AdminAuth;
use Illuminate\Support\Facades\Route;

// ---- Customer accounts ----
Route::middleware('guest')->group(function () {
    Route::get('/register', [AuthController::class, 'registerForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
    Route::get('/login', [AuthController::class, 'loginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// ---- Customer side ----
Route::get('/', [QueueController::class, 'create'])->name('queue.create');
Route::post('/join', [QueueController::class, 'store'])->middleware(['auth', 'throttle:10,1'])->name('queue.store');
// The status link is private (long random token), so it also works from SMS/email without signing in
Route::get('/q/{token}', [QueueController::class, 'status'])->name('queue.status');
Route::post('/q/{token}/cancel', [QueueController::class, 'cancel'])->name('queue.cancel');

// JSON endpoints (polled by the status page / usable for a TV display)
Route::get('/api/q/{token}', [QueueController::class, 'statusJson'])->name('queue.status.json');
Route::get('/api/queue/summary', [QueueController::class, 'summary'])->name('queue.summary');

// ---- Admin side ----
Route::prefix('admin')->group(function () {
    Route::get('login', [AdminController::class, 'loginForm'])->name('admin.login');
    Route::post('login', [AdminController::class, 'login'])->middleware('throttle:5,1');

    Route::middleware(AdminAuth::class)->group(function () {
        Route::get('/', [AdminController::class, 'dashboard'])->name('admin.dashboard');
        Route::post('logout', [AdminController::class, 'logout'])->name('admin.logout');

        Route::get('api/entries', [AdminController::class, 'entries'])->name('admin.entries');
        Route::post('api/call-next', [AdminController::class, 'callNext'])->name('admin.callNext');
        Route::post('api/walk-in', [AdminController::class, 'walkIn'])->name('admin.walkIn');
        Route::post('api/entries/{entry}/{action}', [AdminController::class, 'finish'])
            ->whereIn('action', ['done', 'no-show', 'cancel'])
            ->name('admin.finish');
    });
});
