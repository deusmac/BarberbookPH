<?php

// Customer routes. Registered inside middleware ['auth', 'role:customer']. Route names start with "customer.".
use App\Http\Controllers\Customer\BookingsController;
use App\Http\Controllers\Customer\HomeController;
use App\Http\Controllers\Customer\ProfileController;
use App\Http\Controllers\Customer\WizardController;
use Illuminate\Support\Facades\Route;

Route::name('customer.')->group(function () {
    Route::get('/home', [HomeController::class, 'home'])->name('home');
    Route::post('/book/quick', [WizardController::class, 'quick'])->name('book.quick');

    Route::get('/bookings', [BookingsController::class, 'index'])->name('bookings');
    Route::get('/bookings/{booking}/ics', [BookingsController::class, 'ics'])->name('bookings.ics');
    Route::get('/bookings/{booking}/reschedule', [BookingsController::class, 'rescheduleForm'])->name('bookings.reschedule');
    Route::post('/bookings/{booking}/reschedule', [BookingsController::class, 'reschedule'])->middleware('throttle:10,1')->name('bookings.reschedule.save');
    Route::post('/bookings/{booking}/cancel', [BookingsController::class, 'cancel'])->middleware('throttle:10,1')->name('bookings.cancel');
    Route::post('/bookings/{booking}/rate', [BookingsController::class, 'rate'])->name('bookings.rate');

    Route::get('/profile', [ProfileController::class, 'show'])->name('profile');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/preferences', [ProfileController::class, 'preferences'])->name('profile.prefs');
});
