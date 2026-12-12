<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\RegistrationController;
use Illuminate\Support\Facades\Route;

// Public registration (open to anyone). Each event has its own link: /e/{slug}
Route::get('/', [RegistrationController::class, 'home'])->name('home');
Route::get('/e/{event}', [RegistrationController::class, 'show'])->name('event.show');
Route::post('/e/{event}/register', [RegistrationController::class, 'store'])->middleware('throttle:10,1')->name('event.register');
Route::get('/e/{event}/done', [RegistrationController::class, 'done'])->name('event.done');

// Admin sign in
Route::get('/login', [AuthController::class, 'showLogin'])->middleware('guest')->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('guest');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Admin dashboard
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');

    Route::get('/events', [Admin\EventController::class, 'index'])->name('events.index');
    Route::get('/events/create', [Admin\EventController::class, 'create'])->name('events.create');
    Route::post('/events', [Admin\EventController::class, 'store'])->name('events.store');
    Route::get('/events/{event:id}/edit', [Admin\EventController::class, 'edit'])->name('events.edit');
    Route::put('/events/{event:id}', [Admin\EventController::class, 'update'])->name('events.update');
    Route::post('/events/{event:id}/toggle', [Admin\EventController::class, 'toggle'])->name('events.toggle');
    Route::delete('/events/{event:id}', [Admin\EventController::class, 'destroy'])->name('events.destroy');

    Route::get('/registrants', [Admin\RegistrantController::class, 'index'])->name('registrants.index');
    Route::get('/registrants/export', [Admin\RegistrantController::class, 'export'])->name('registrants.export');
    Route::get('/registrants/{registrant}', [Admin\RegistrantController::class, 'show'])->name('registrants.show');
    Route::put('/registrants/{registrant}', [Admin\RegistrantController::class, 'update'])->name('registrants.update');
    Route::post('/registrants/{registrant}/check-in', [Admin\RegistrantController::class, 'checkIn'])->name('registrants.checkin');
    Route::post('/registrants/{registrant}/resend', [Admin\RegistrantController::class, 'resend'])->middleware('throttle:20,1')->name('registrants.resend');
    Route::delete('/registrants/{registrant}', [Admin\RegistrantController::class, 'destroy'])->name('registrants.destroy');

    Route::get('/settings', [Admin\SettingController::class, 'edit'])->name('settings');
    Route::put('/settings', [Admin\SettingController::class, 'update'])->name('settings.update');

    Route::get('/visitors', [Admin\VisitorController::class, 'index'])->name('visitors');
    Route::get('/emails', [Admin\EmailLogController::class, 'index'])->name('emails');
    Route::post('/emails/test', [Admin\EmailLogController::class, 'test'])->middleware('throttle:5,1')->name('emails.test');
    Route::post('/emails/resend-unsent', [Admin\EmailLogController::class, 'resendUnsent'])->middleware('throttle:3,1')->name('emails.resend');
    Route::get('/sms', [Admin\SmsController::class, 'index'])->name('sms');
    Route::post('/sms/test', [Admin\SmsController::class, 'test'])->middleware('throttle:5,1')->name('sms.test');

    Route::get('/account', [Admin\AccountController::class, 'edit'])->name('account');
    Route::put('/account/password', [Admin\AccountController::class, 'updatePassword'])->middleware('throttle:6,1')->name('account.password');

    Route::get('/users', [Admin\UserController::class, 'index'])->name('users');
    Route::post('/users', [Admin\UserController::class, 'store'])->name('users.store');
    Route::post('/users/{user}/toggle', [Admin\UserController::class, 'toggle'])->name('users.toggle');
});
