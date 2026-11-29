<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Client\BookingController as ClientBookingController;
use App\Http\Controllers\Client\ExploreController;
use App\Http\Controllers\Client\ProfileController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\Photographer\BookingController as PhotographerBookingController;
use App\Http\Controllers\Photographer\InvoiceController as PhotographerInvoiceController;
use App\Http\Controllers\Photographer\PackageController;
use App\Http\Controllers\Photographer\StudioController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('home');

/*
|--------------------------------------------------------------------------
| Authentication Routes
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {
    // Login
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login']);

    // Client Registration
    Route::get('/register/client', [RegisterController::class, 'showClientRegistrationForm'])
        ->name('register.client');
    Route::post('/register/client', [RegisterController::class, 'registerClient']);

    // Photographer Registration
    Route::get('/register/photographer', [RegisterController::class, 'showPhotographerRegistrationForm'])
        ->name('register.photographer');
    Route::post('/register/photographer', [RegisterController::class, 'registerPhotographer']);
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', function (Request $request) {
        return to_route($request->user()->dashboardRouteName());
    })->middleware('role:client,photographer')->name('dashboard');

    Route::get('/client/dashboard', [DashboardController::class, 'client'])
        ->middleware('role:client')->name('client.dashboard');

    Route::get('/photographer/dashboard', [DashboardController::class, 'photographer'])
        ->middleware('role:photographer')->name('photographer.dashboard');

    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    Route::prefix('client')->name('client.')->middleware('role:client')->group(function () {
        Route::get('profile', [ProfileController::class, 'show'])->name('profile.show');
        Route::patch('profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::get('studios', [ExploreController::class, 'studios'])->name('studios.index');
        Route::get('studios/{studio}', [ExploreController::class, 'studio'])->name('studios.show');
        Route::get('packages', [ExploreController::class, 'packages'])->name('packages.index');
        Route::get('packages/{package}', [ExploreController::class, 'package'])->name('packages.show');
        Route::get('packages/{package}/bookings/create', [ClientBookingController::class, 'create'])->name('bookings.create');
        Route::post('packages/{package}/bookings', [ClientBookingController::class, 'store'])->name('bookings.store');
        Route::get('bookings', [ClientBookingController::class, 'index'])->name('bookings.index');
        Route::get('bookings/{booking}', [ClientBookingController::class, 'show'])->name('bookings.show');
        Route::patch('bookings/{booking}/cancel', [ClientBookingController::class, 'cancel'])->name('bookings.cancel');
        Route::get('invoices', [InvoiceController::class, 'index'])->name('invoices.index');
        Route::get('invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
    });

    Route::prefix('photographer')->name('photographer.')->middleware('role:photographer')->group(function () {
        Route::resource('studios', StudioController::class)->except('destroy');
        Route::resource('packages', PackageController::class)->except('destroy');
        Route::patch('packages/{package}/status', [PackageController::class, 'status'])->name('packages.status');
        Route::get('bookings', [PhotographerBookingController::class, 'index'])->name('bookings.index');
        Route::get('bookings/{booking}', [PhotographerBookingController::class, 'show'])->name('bookings.show');
        Route::patch('bookings/{booking}', [PhotographerBookingController::class, 'update'])->name('bookings.update');
        Route::get('invoices', [InvoiceController::class, 'index'])->name('invoices.index');
        Route::get('invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
        Route::get('bookings/{booking}/invoice/create', [PhotographerInvoiceController::class, 'create'])->name('invoices.create');
        Route::post('bookings/{booking}/invoice', [PhotographerInvoiceController::class, 'store'])->name('invoices.store');
        Route::patch('invoices/{invoice}/payment', [PhotographerInvoiceController::class, 'payment'])->name('invoices.payment');
    });
});
