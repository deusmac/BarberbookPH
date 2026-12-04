<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\SettingsController as AdminSettingsController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\VerificationController;
use Illuminate\Support\Facades\Route;

Route::get('/', [AuthController::class, 'landing'])->name('landing');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');

    Route::get('/forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'email'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'form'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->middleware('throttle:10,1')->name('password.update');
});

Route::middleware(['auth', 'auth.session'])->group(function () {
    Route::get('/email/verify', [VerificationController::class, 'notice'])->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [VerificationController::class, 'verify'])->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
    Route::post('/email/verification-notification', [VerificationController::class, 'send'])->middleware('throttle:3,1')->name('verification.send');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Public booking flow (guests allowed) and private booking links.
Route::group([], base_path('routes/booking.php'));

// Customer area (routes/customer.php) and owner area (routes/owner.php).
Route::middleware(['auth', 'auth.session', 'role:customer'])->group(base_path('routes/customer.php'));
Route::middleware(['auth', 'auth.session', 'role:owner'])->prefix('owner')->name('owner.')->group(base_path('routes/owner.php'));

// Platform admin (the developer account): site look and shop details.
Route::middleware(['auth', 'auth.session', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/settings', [AdminSettingsController::class, 'show'])->name('settings');
    Route::put('/settings', [AdminSettingsController::class, 'update'])->name('settings.update');
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::get('/bookings', [AdminDashboardController::class, 'bookings'])->name('bookings');
    Route::get('/bookings/export', [AdminDashboardController::class, 'export'])->middleware('throttle:10,1')->name('bookings.export');
    Route::get('/customers', [AdminDashboardController::class, 'customers'])->name('customers');
});
