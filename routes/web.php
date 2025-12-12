<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\HeadController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\VehicleController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
| Routes accessible without license verification
*/

Route::get('/', function () {
    return view('welcome');
});

Route::get('/', function () {
    return view('home'); // Public home page
});

/*
|--------------------------------------------------------------------------
| License Protected Routes
|--------------------------------------------------------------------------
| These routes require a valid license to access
*/

Route::middleware(['verify.signature'])->group(function () {

    /*
    |--------------------------------------------------------------------------
    | Dashboard Route
    |--------------------------------------------------------------------------
    */
    Route::get('/dashboard', function () {
        return view('dashboard');
    })->middleware(['auth', 'verified'])->name('dashboard');

    /*
    |--------------------------------------------------------------------------
    | Profile Routes (Auth Required)
    |--------------------------------------------------------------------------
    */
    Route::middleware('auth')->group(function () {
        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    });

    /*
    |--------------------------------------------------------------------------
    | Customer and Product CRUD
    |--------------------------------------------------------------------------
    */
    Route::resource('customers', CustomerController::class);
    Route::resource('products', ProductController::class);

    /*
    |--------------------------------------------------------------------------
    | Sales Routes
    |--------------------------------------------------------------------------
    */
    Route::resource('sales', SaleController::class)->except(['show']);
    Route::get('/sales/report', [SaleController::class, 'report'])->name('sales.report');
    Route::get('/head-products/{headId}', [SaleController::class, 'headProducts']);
    Route::get('/sales/form', [SaleController::class, 'form'])->name('sales.form');
    Route::get('/sales/view', [SaleController::class, 'view'])->name('sales.view');
    Route::get('/saved-bills', [SaleController::class, 'savedBills'])->name('saved.bills');
    Route::get('/vehicle-bills', [SaleController::class, 'vehicleBills'])->name('vehicle.bills');

    /*
    |--------------------------------------------------------------------------
    | Vehicle Routes
    |--------------------------------------------------------------------------
    */
    Route::get('/get-vehicles/{customer_name}', [VehicleController::class, 'getVehiclesByCustomer']);
    Route::resource('vehicles', VehicleController::class);

    /*
    |--------------------------------------------------------------------------
    | Head Routes
    |--------------------------------------------------------------------------
    */
    Route::get('heads/report', [HeadController::class, 'report'])->name('heads.report');
    Route::get('heads/create', [HeadController::class, 'create'])->name('heads.create');
    Route::post('heads/store', [HeadController::class, 'store'])->name('heads.store');
    Route::get('heads/{customerName}/edit', [HeadController::class, 'edit'])->name('heads.edit');
    Route::put('heads/{customerName}/update', [HeadController::class, 'updateByCustomer'])->name('heads.updateByCustomer');
    Route::put('heads/{head}', [HeadController::class, 'update'])->name('heads.update');
    Route::delete('heads/{head}', [HeadController::class, 'destroy'])->name('heads.destroy');
});

// Auth routes (login, register, forgot password, etc.)
require __DIR__ . '/auth.php';
