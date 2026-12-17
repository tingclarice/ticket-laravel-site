<?php

use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\InterestRegistrationAdminController;
use App\Http\Controllers\InterestRegistrationController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::post('/interest-registrations', [InterestRegistrationController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('interest-registrations.store');

Route::middleware('guest')->group(function (): void {
    Route::get('/admin/login', [AdminAuthController::class, 'create'])->name('admin.login');
    Route::post('/admin/login', [AdminAuthController::class, 'store'])->name('admin.login.store');
});

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function (): void {
    Route::post('/logout', [AdminAuthController::class, 'destroy'])->name('logout');
    Route::get('/', [InterestRegistrationAdminController::class, 'index'])->name('registrations.index');
    Route::get('/registrations/create', [InterestRegistrationAdminController::class, 'create'])->name('registrations.create');
    Route::post('/registrations', [InterestRegistrationAdminController::class, 'store'])->name('registrations.store');
    Route::get('/registrations/{id}/edit', [InterestRegistrationAdminController::class, 'edit'])->name('registrations.edit');
    Route::put('/registrations/{id}', [InterestRegistrationAdminController::class, 'update'])->name('registrations.update');
    Route::delete('/registrations/{id}', [InterestRegistrationAdminController::class, 'destroy'])->name('registrations.destroy');
});
