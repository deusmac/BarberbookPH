<?php

// Public booking flow: no account needed. Names start with "customer." for the wizard and "guest." for private links.
use App\Http\Controllers\Customer\GuestBookingController;
use App\Http\Controllers\Customer\WizardController;
use Illuminate\Support\Facades\Route;

Route::name('customer.')->group(function () {
    Route::get('/book', [WizardController::class, 'shops'])->name('book.shops');
    Route::post('/book/start', [WizardController::class, 'start'])->middleware('throttle:30,1,bstart')->name('book.start');
    Route::get('/book/details', [WizardController::class, 'details'])->name('book.details');
    Route::post('/book/details', [WizardController::class, 'saveDetails'])->name('book.details.save');
    Route::get('/book/style', [WizardController::class, 'style'])->name('book.style');
    Route::post('/book/style', [WizardController::class, 'saveStyle'])->middleware('throttle:30,1,bstyle')->name('book.style.save');
    Route::get('/book/barber', [WizardController::class, 'barber'])->name('book.barber');
    Route::post('/book/barber', [WizardController::class, 'saveBarber'])->name('book.barber.save');
    Route::get('/book/schedule', [WizardController::class, 'schedule'])->name('book.schedule');
    Route::post('/book/schedule', [WizardController::class, 'saveSchedule'])->name('book.schedule.save');
    Route::get('/book/review', [WizardController::class, 'review'])->name('book.review');
    Route::post('/book/confirm', [WizardController::class, 'confirm'])->middleware('throttle:10,1,bconfirm')->name('book.confirm');
    Route::get('/api/slots', [WizardController::class, 'slots'])->middleware('throttle:60,1,bslots')->name('slots');
});

Route::name('guest.')->group(function () {
    Route::get('/find-booking', [GuestBookingController::class, 'findForm'])->name('find');
    Route::post('/find-booking', [GuestBookingController::class, 'lookup'])->middleware('throttle:8,1,bfind')->name('find.lookup');
    Route::get('/b/{token}', [GuestBookingController::class, 'show'])->middleware('throttle:60,1,bview')->name('booking');
    Route::get('/b/{token}/ics', [GuestBookingController::class, 'ics'])->name('booking.ics');
    Route::get('/b/{token}/reschedule', [GuestBookingController::class, 'rescheduleForm'])->name('booking.reschedule');
    Route::post('/b/{token}/reschedule', [GuestBookingController::class, 'reschedule'])->middleware('throttle:10,1,bresch')->name('booking.reschedule.save');
    Route::post('/b/{token}/cancel', [GuestBookingController::class, 'cancel'])->middleware('throttle:10,1,bcancel')->name('booking.cancel');
});
