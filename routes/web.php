<?php

use App\Http\Controllers\BackupController;
use App\Http\Controllers\BillController;
use App\Http\Controllers\CompanySettingController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\CustomerKhataController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HeadController;
use App\Http\Controllers\OutstandingReportController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VehicleController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return view('home'); // Public home page
});

/*
|--------------------------------------------------------------------------
| Authenticated Routes
|--------------------------------------------------------------------------
| Every business screen requires login. Guests are redirected to the
| login page.
*/

Route::middleware('auth')->group(function () {

    /*
    |--------------------------------------------------------------------------
    | Dashboard Route
    |--------------------------------------------------------------------------
    */
    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->middleware('verified')->name('dashboard');

    /*
    |--------------------------------------------------------------------------
    | Profile Routes
    |--------------------------------------------------------------------------
    */
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::post('/profile/avatar', [ProfileController::class, 'updateAvatar'])->name('profile.avatar.update');
    Route::delete('/profile/avatar', [ProfileController::class, 'removeAvatar'])->name('profile.avatar.destroy');

    /*
    |--------------------------------------------------------------------------
    | Customers — operators may view + create; edit/delete is admin-only
    |--------------------------------------------------------------------------
    */
    Route::resource('customers', CustomerController::class)
        ->only(['index', 'show', 'create', 'store']);
    Route::resource('customers', CustomerController::class)
        ->only(['edit', 'update', 'destroy'])->middleware('admin');

    /*
    |--------------------------------------------------------------------------
    | Products — operators may view; create/edit/delete is admin-only
    |--------------------------------------------------------------------------
    */
    Route::resource('products', ProductController::class)
        ->only(['index', 'show']);
    Route::resource('products', ProductController::class)
        ->only(['create', 'store', 'edit', 'update', 'destroy'])->middleware('admin');

    /*
    |--------------------------------------------------------------------------
    | Payments + Customer Khata (baqaya ledger)
    | Operators may receive payments; edit/delete is admin-only
    |--------------------------------------------------------------------------
    */
    Route::resource('payments', PaymentController::class)
        ->only(['index', 'show', 'create', 'store']);
    Route::resource('payments', PaymentController::class)
        ->only(['edit', 'update', 'destroy'])->middleware('admin');
    Route::get('/customers/{customer}/khata', [CustomerKhataController::class, 'show'])->name('customers.khata');
    Route::get('/customers/{customer}/khata/print', [CustomerKhataController::class, 'print'])->name('customers.khata.print');

    /*
    |--------------------------------------------------------------------------
    | Sales Routes — operators create sales; edit/delete is admin-only
    |--------------------------------------------------------------------------
    */
    Route::get('/sales/report', [SaleController::class, 'report'])->name('sales.report');
    Route::get('/sales/report/export', [SaleController::class, 'reportExport'])->name('sales.report.export');
    Route::get('/head-products/{headId}', [SaleController::class, 'headProducts']);
    Route::get('/sales/form', [SaleController::class, 'form'])->name('sales.form');
    Route::get('/sales/view', [SaleController::class, 'view'])->name('sales.view');
    Route::resource('sales', SaleController::class)
        ->only(['index', 'show', 'create', 'store']);
    Route::resource('sales', SaleController::class)
        ->only(['edit', 'update', 'destroy'])->middleware('admin');

    /*
    |--------------------------------------------------------------------------
    | Bills Routes (server-side Saved Bills)
    |--------------------------------------------------------------------------
    */
    Route::get('/saved-bills', [BillController::class, 'index'])->name('saved.bills');
    Route::get('/saved-bills/export', [BillController::class, 'export'])->name('saved.bills.export');
    Route::get('/bills/{bill}', [BillController::class, 'show'])->name('bills.show');
    Route::get('/vehicle-bills', [SaleController::class, 'vehicleBills'])->name('vehicle.bills');

    /*
    |--------------------------------------------------------------------------
    | Vehicle Routes — operators may view + create; edit/delete admin-only
    |--------------------------------------------------------------------------
    */
    Route::get('/get-vehicles/{customer}', [VehicleController::class, 'getVehiclesByCustomer']);
    Route::resource('vehicles', VehicleController::class)
        ->only(['index', 'show', 'create', 'store']);
    Route::resource('vehicles', VehicleController::class)
        ->only(['edit', 'update', 'destroy'])->middleware('admin');

    /*
    |--------------------------------------------------------------------------
    | Head Routes — report for everyone; management is admin-only
    |--------------------------------------------------------------------------
    */
    Route::get('heads/report', [HeadController::class, 'report'])->name('heads.report');
    Route::middleware('admin')->group(function () {
        Route::get('heads/create', [HeadController::class, 'create'])->name('heads.create');
        Route::post('heads/store', [HeadController::class, 'store'])->name('heads.store');
        Route::get('heads/{head}/edit', [HeadController::class, 'edit'])->name('heads.edit');
        Route::put('heads/{head}', [HeadController::class, 'update'])->name('heads.update');
        Route::delete('heads/{head}', [HeadController::class, 'destroy'])->name('heads.destroy');
    });

    /*
    |--------------------------------------------------------------------------
    | Outstanding (Baqaya) Report — Phase B2
    |--------------------------------------------------------------------------
    */
    Route::get('/reports/outstanding', [OutstandingReportController::class, 'index'])->name('reports.outstanding');
    Route::get('/reports/outstanding/export', [OutstandingReportController::class, 'export'])->name('reports.outstanding.export');
    Route::get('/reports/outstanding/print', [OutstandingReportController::class, 'print'])->name('reports.outstanding.print');

    /*
    |--------------------------------------------------------------------------
    | Admin-only: user management + company settings
    |--------------------------------------------------------------------------
    */
    Route::middleware('admin')->group(function () {
        Route::resource('users', UserController::class)->except(['show']);
        Route::get('/settings', [CompanySettingController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [CompanySettingController::class, 'update'])->name('settings.update');

        // Backups (database + files + .env) — admin only
        Route::get('/backups', [BackupController::class, 'index'])->name('backups.index');
        Route::post('/backups', [BackupController::class, 'store'])->name('backups.store');
        Route::get('/backups/{filename}/download', [BackupController::class, 'download'])->name('backups.download');
        Route::delete('/backups/{filename}', [BackupController::class, 'destroy'])->name('backups.destroy');
    });
});

// Auth routes (login, forgot password, etc.). Public registration is
// closed: accounts are created by the admin seeder only.
require __DIR__ . '/auth.php';
