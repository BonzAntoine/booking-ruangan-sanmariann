<?php

use App\Http\Controllers\ApprovalController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\KategorialController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\UserManagementController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::view('/panduan', 'guide')->name('guide');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:5,1')->name('login.attempt');

    Route::get('/register', [RegisterController::class, 'showRegisterForm'])->name('register');
    Route::post('/register', [RegisterController::class, 'register'])->middleware('throttle:5,1')->name('register.store');
    Route::post('/verify-email/resend', [RegisterController::class, 'resendVerification'])->middleware('throttle:5,1')->name('register.resend-verification');

    Route::get('/forgot-password', [PasswordResetController::class, 'showForgotForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])->middleware('throttle:5,1')->name('password.email');

    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'resetPassword'])->name('password.update');
});

Route::get('/verify-email/{id}/{hash}', [RegisterController::class, 'verifyEmail'])
    ->middleware(['signed', 'throttle:6,1'])
    ->name('register.verify');

Route::middleware(['auth', 'active.user'])->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/settings/booking-window', [DashboardController::class, 'updateBookingWindowMode'])
        ->middleware('role:admin')
        ->name('settings.booking-window');
    Route::post('/settings/secretariat-wa', [DashboardController::class, 'updateSecretariatWa'])
        ->middleware('role:admin')
        ->name('settings.secretariat-wa');
    Route::post('/settings/google-calendar', [DashboardController::class, 'updateGoogleCalendarId'])
        ->middleware('role:admin')
        ->name('settings.google-calendar');

    Route::get('/calendar', [CalendarController::class, 'index'])->name('calendar.index');

    Route::prefix('bookings')->name('bookings.')->group(function () {
        Route::get('/my', [BookingController::class, 'myBookings'])->name('my');
        Route::get('/create', [BookingController::class, 'create'])->name('create');
        Route::post('/', [BookingController::class, 'store'])->name('store');
        Route::get('/{booking}/edit', [BookingController::class, 'edit'])->name('edit');
        Route::put('/{booking}', [BookingController::class, 'update'])->name('update');
        Route::post('/{booking}/cancel', [BookingController::class, 'cancel'])->name('cancel');

        Route::middleware('role:admin,sekretariat')->group(function () {
            Route::get('/custom/create', [BookingController::class, 'createCustom'])->name('custom.create');
            Route::post('/custom', [BookingController::class, 'storeCustom'])->name('custom.store');
            Route::post('/batch/{batchId}/cancel', [BookingController::class, 'cancelBatch'])->name('cancel-batch');
        });
    });

    Route::middleware('role:admin,sekretariat')->prefix('approvals')->name('approvals.')->group(function () {
        Route::get('/', [ApprovalController::class, 'index'])->name('index');
        Route::get('/export', [ApprovalController::class, 'exportExcel'])->name('export');
        Route::post('/{booking}/approve', [ApprovalController::class, 'approve'])->name('approve');
        Route::post('/{booking}/adjust', [ApprovalController::class, 'adjustAndApprove'])->name('adjust');
        Route::post('/{booking}/reject', [ApprovalController::class, 'reject'])->name('reject');
    });

    Route::prefix('notifications')->name('notifications.')->group(function () {
        Route::get('/', [NotificationController::class, 'index'])->name('index');
        Route::post('/read-all', [NotificationController::class, 'markAllRead'])->name('read-all');
    });

    Route::prefix('profile')->name('profile.')->group(function () {
        Route::get('/', [ProfileController::class, 'edit'])->name('edit');
        Route::put('/', [ProfileController::class, 'update'])->name('update');
        Route::put('/password', [ProfileController::class, 'updatePassword'])->name('password');
    });

    Route::middleware('role:admin,sekretariat')->prefix('users')->name('users.')->group(function () {
        Route::get('/', [UserManagementController::class, 'index'])->name('index');
        Route::post('/{user}/approve', [UserManagementController::class, 'approve'])->name('approve');
        Route::post('/{user}/reject', [UserManagementController::class, 'reject'])->name('reject');
        Route::post('/{user}/reset-password', [UserManagementController::class, 'resetPassword'])->name('reset-password');
        Route::patch('/{user}/role', [UserManagementController::class, 'updateRole'])->middleware('role:admin')->name('update-role');
        Route::get('/{user}/edit', [UserManagementController::class, 'edit'])->middleware('role:admin')->name('edit');
        Route::put('/{user}', [UserManagementController::class, 'update'])->middleware('role:admin')->name('update');
        Route::delete('/{user}', [UserManagementController::class, 'destroy'])->middleware('role:admin')->name('destroy');
    });

    Route::middleware('role:admin,sekretariat')->prefix('rooms')->name('rooms.')->group(function () {
        Route::get('/', [RoomController::class, 'index'])->name('index');
        Route::get('/create', [RoomController::class, 'create'])->name('create');
        Route::post('/', [RoomController::class, 'store'])->name('store');
        Route::get('/{room}/edit', [RoomController::class, 'edit'])->name('edit');
        Route::put('/{room}', [RoomController::class, 'update'])->name('update');
        Route::delete('/{room}', [RoomController::class, 'destroy'])->name('destroy');
    });

    Route::middleware('role:admin,sekretariat')->prefix('kategorials')->name('kategorials.')->group(function () {
        Route::get('/', [KategorialController::class, 'index'])->name('index');
        Route::get('/create', [KategorialController::class, 'create'])->name('create');
        Route::post('/', [KategorialController::class, 'store'])->name('store');
        Route::get('/{kategorial}/edit', [KategorialController::class, 'edit'])->name('edit');
        Route::put('/{kategorial}', [KategorialController::class, 'update'])->name('update');
        Route::delete('/{kategorial}', [KategorialController::class, 'destroy'])->name('destroy');
    });
});
