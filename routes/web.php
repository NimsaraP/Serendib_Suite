<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\DashboardController;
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

    Route::prefix('photographer')->name('photographer.')->middleware('role:photographer')->group(function () {
        Route::resource('studios', StudioController::class)->except('destroy');
        Route::resource('packages', PackageController::class)->except('destroy');
        Route::patch('packages/{package}/status', [PackageController::class, 'status'])->name('packages.status');
    });
});
