<?php

use App\Http\Controllers\AccountAuthController;
use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\InterestRegistrationAdminController;
use App\Http\Controllers\Admin\TicketOrderAdminController;
use App\Http\Controllers\InterestRegistrationController;
use App\Http\Controllers\TicketController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::post('/interest-registrations', [InterestRegistrationController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('interest-registrations.store');

Route::middleware('guest')->group(function (): void {
    Route::get('/register', [AccountAuthController::class, 'createRegister'])->name('register');
    Route::get('/login', [AccountAuthController::class, 'createLogin'])->name('login');
    Route::post('/register', [AccountAuthController::class, 'storeRegister'])
        ->middleware('throttle:5,1')
        ->name('register.store');
    Route::post('/login', [AccountAuthController::class, 'storeLogin'])
        ->middleware('throttle:5,1')
        ->name('login.store');
    Route::get('/auth/google/callback', [AccountAuthController::class, 'googleCallback'])
        ->name('google.callback');
    Route::post('/auth/google/session', [AccountAuthController::class, 'storeGoogleSession'])
        ->middleware('throttle:5,1')
        ->name('google.session');
    Route::get('/admin/login', [AdminAuthController::class, 'create'])->name('admin.login');
    Route::post('/admin/login', [AdminAuthController::class, 'store'])->name('admin.login.store');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/account/logout', [AccountAuthController::class, 'destroy'])->name('account.logout');
    Route::get('/tickets', [TicketController::class, 'index'])->name('tickets.index');
    Route::post('/tickets', [TicketController::class, 'store'])->name('tickets.store');
    Route::put('/tickets/{ticketOrder}', [TicketController::class, 'update'])->name('tickets.update');
    Route::delete('/tickets/{ticketOrder}', [TicketController::class, 'destroy'])->name('tickets.destroy');
});

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function (): void {
    Route::post('/logout', [AdminAuthController::class, 'destroy'])->name('logout');
    Route::get('/', [InterestRegistrationAdminController::class, 'index'])->name('registrations.index');
    Route::get('/registrations/create', [InterestRegistrationAdminController::class, 'create'])->name('registrations.create');
    Route::post('/registrations', [InterestRegistrationAdminController::class, 'store'])->name('registrations.store');
    Route::get('/registrations/{id}/edit', [InterestRegistrationAdminController::class, 'edit'])->name('registrations.edit');
    Route::put('/registrations/{id}', [InterestRegistrationAdminController::class, 'update'])->name('registrations.update');
    Route::delete('/registrations/{id}', [InterestRegistrationAdminController::class, 'destroy'])->name('registrations.destroy');
    Route::get('/ticket-orders/{ticketOrder}/edit', [TicketOrderAdminController::class, 'edit'])->name('ticket-orders.edit');
    Route::put('/ticket-orders/{ticketOrder}', [TicketOrderAdminController::class, 'update'])->name('ticket-orders.update');
    Route::delete('/ticket-orders/{ticketOrder}', [TicketOrderAdminController::class, 'destroy'])->name('ticket-orders.destroy');
});
