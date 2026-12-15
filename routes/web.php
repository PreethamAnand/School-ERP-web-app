<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\Principal\CorrectionDecisionController;
use App\Http\Controllers\Principal\CorrectionQueueController;
use App\Http\Controllers\Teacher\AttendanceController;
use App\Http\Controllers\Teacher\CorrectionRequestController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (! Auth::check()) {
        return redirect()->route('login');
    }

    return Auth::user()->isPrincipal()
        ? redirect()->route('principal.requests.index')
        : redirect()->route('teacher.attendance.index');
})->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');

    Route::prefix('teacher')->name('teacher.')->group(function (): void {
        Route::get('/attendance', [AttendanceController::class, 'index'])->name('attendance.index');
        Route::get('/attendance/{attendanceEntry}/correction', [CorrectionRequestController::class, 'create'])
            ->whereNumber('attendanceEntry')
            ->name('corrections.create');
        Route::post('/attendance/{attendanceEntry}/correction', [CorrectionRequestController::class, 'store'])
            ->whereNumber('attendanceEntry')
            ->name('corrections.store');
        Route::get('/requests', [CorrectionRequestController::class, 'index'])->name('requests.index');
    });

    Route::prefix('principal')->name('principal.')->group(function (): void {
        Route::get('/requests', [CorrectionQueueController::class, 'index'])->name('requests.index');
        Route::get('/requests/history', [CorrectionQueueController::class, 'history'])->name('requests.history');
        Route::get('/requests/{correctionRequest}/confirm/{decision}', [CorrectionDecisionController::class, 'confirm'])
            ->whereNumber('correctionRequest')
            ->whereIn('decision', ['approve', 'reject'])
            ->name('requests.confirm');
        Route::post('/requests/{correctionRequest}/approve', [CorrectionDecisionController::class, 'approve'])
            ->whereNumber('correctionRequest')
            ->name('requests.approve');
        Route::post('/requests/{correctionRequest}/reject', [CorrectionDecisionController::class, 'reject'])
            ->whereNumber('correctionRequest')
            ->name('requests.reject');
    });
});
