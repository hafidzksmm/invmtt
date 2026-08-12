<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UserController;
use App\Http\Controllers\UserManagementController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\inventoriController;
use App\Http\Controllers\asetController;
use App\Http\Controllers\proyekController;
use App\Http\Controllers\dashboardController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\DoController;
use App\Http\Controllers\TrainingCertificationController;
use App\Http\Controllers\BotInventoryController;
use App\Http\Controllers\HeartbeatController;
use App\Http\Controllers\DeleteRequestController;
use App\Http\Middleware\AutoLogoutOnTabClose;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/


Route::get('/signin', function () {
    return view('account-pages.signin');
})->name('signin');

Route::get('/sign-in', [LoginController::class, 'create'])
    ->middleware('guest')
    ->name('sign-in');

Route::post('/sign-in', [LoginController::class, 'store'])
    ->middleware('guest');

Route::post('/logout', [LoginController::class, 'destroy'])

    ->name('logout');

Route::get('/forgot-password', [ForgotPasswordController::class, 'create'])
    ->middleware('guest')
    ->name('password.request');

Route::post('/forgot-password', [ForgotPasswordController::class, 'store'])
    ->middleware('guest')
    ->name('password.email');

Route::get('/reset-password/{token}', [ResetPasswordController::class, 'create'])
    ->middleware('guest')
    ->name('password.reset');

Route::post('/reset-password', [ResetPasswordController::class, 'store'])
    ->middleware('guest');

Route::get('/laravel-examples/user-profile', [ProfileController::class, 'index'])->name('users.profile');
Route::put('/laravel-examples/user-profile/update', [ProfileController::class, 'update'])->name('users.update');
Route::get('/laravel-examples/users-management', [UserController::class, 'index'])->name('users-management');



//invetori mtt//
Route::middleware(['auth', AutoLogoutOnTabClose::class])->group(function () {


    Route::get('/', function () {
        return redirect('/dashboard');
    });
Route::post('/tanya-mtt/chat', [\App\Http\Controllers\TanyaMttController::class, 'chat'])
    ->middleware(['auth', 'throttle:20,1']) // max 20 request/menit per user
    ->name('tanya-mtt.chat');    Route::get('/dashboard', [App\Http\Controllers\dashboardController::class, 'index'])->name('dashboard');

    // ===============================
    // HEARTBEAT (untuk auto logout saat tab ditutup)
    // ===============================
    Route::post('/heartbeat/close', [HeartbeatController::class, 'close'])->name('heartbeat.close');
    Route::post('/heartbeat/cancel', [HeartbeatController::class, 'cancel'])->name('heartbeat.cancel');

    // ===============================
    // USER MANAGEMENT & REGISTER (hanya superadmin)
    // ===============================
    Route::middleware(['role:superadmin'])->group(function () {
        Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
        Route::get('/users/register', [UserManagementController::class, 'create'])->name('users.register');
        Route::post('/users/register', [UserManagementController::class, 'store'])->name('users.register.store');
        Route::put('/users/{user}', [UserManagementController::class, 'update'])->name('users.update');
        Route::delete('/users/{user}', [UserManagementController::class, 'destroy'])->name('users.destroy');
    });
    Route::put('/password/change', [UserManagementController::class, 'changePassword'])
    ->name('password.change');


    Route::get('/activity-log', [App\Http\Controllers\ActivityLogController::class, 'index'])
    ->name('activity-log')
    ->middleware('auth');

    // ===============================
    // GFORCE - WORKSHOP (dulu: /inventori)
    // ===============================
    route::get('/gforce', [inventoriController::class, 'ws'])->name('view-ws');
    route::post('/gforce/add', [inventoriController::class, 'store'])->middleware('role:admin,superadmin')->name('ws-store');
    route::put('/gforce/{id}', [inventoriController::class, 'update'])->middleware('role:admin,superadmin')->name('ws.update');
    route::delete('/gforce/{id}', [inventoriController::class, 'destroy'])->middleware('role:superadmin,admin')->name('ws.hapus');
    Route::post('/gforce/import', [inventoriController::class, 'import'])->middleware('role:admin,superadmin')->name('inventori.import');
    Route::get('/gforce/export', [inventoriController::class, 'export'])->name('inventori.export');
    Route::get('/gforce/filter', [inventoriController::class, 'filter'])->name('ws.filter');
    Route::get('/gforce/get-detail', [inventoriController::class, 'getDetail'])->name('ws.getDetail');

    //aset jual
    Route::get('/gforce-aset-jual/search', [asetController::class, 'search'])->name('asetjual.search');
    route::get('/gforce-aset-jual', [asetController::class, 'aset'])->name('view-aset');
    route::post('/gforce-aset-jual/add', [asetController::class, 'store'])->middleware('role:admin,superadmin')->name('aset-store');
    route::put('/gforce-aset-jual/{id}', [asetController::class, 'update'])->middleware('role:admin,superadmin')->name('aset.update');
    route::delete('/gforce-aset-jual/{id}', [asetController::class, 'destroy'])->middleware('role:admin,superadmin')->name('aset.hapus');
    Route::post('/gforce-aset-jual/import', [asetController::class, 'import'])->middleware('role:admin,superadmin')->name('asetjual.import');
    Route::get('/gforce-aset-jual/export', [asetController::class, 'export'])->name('asetjual.export');
    Route::get('/gforce-aset/filter', [asetController::class, 'filter'])->name('aset.filter');
    Route::post('/gforce-aset-jual/reorder', [asetController::class, 'reorder'])
    ->middleware('role:admin,superadmin')
    ->name('inventory-aset-jual.reorder');
    Route::get('/gforce-aset/get-detail', [AsetController::class, 'getDetail'])->name('aset.getDetail');
    Route::middleware(['auth', 'role:admin,superadmin'])->group(function () {
    Route::get('/aset-jual', [asetController::class, 'index'])->name('asetjual.index');
    // route workshop juga taruh di sini
});
    //project
    route::get('/gforce-projek', [proyekController::class, 'projek'])->name('view-projek');
    route::post('/gforce-projek/add', [proyekController::class, 'store'])->middleware('role:admin,superadmin')->name('projek-store');
    route::put('/gforce-projek/{id}', [proyekController::class, 'update'])->middleware('role:admin,superadmin')->name('projek.update');
    route::delete('/gforce-projek/{id}', [proyekController::class, 'destroy'])->middleware('role:superadmin,admin')->name('projek.hapus');
    Route::post('/gforce-projekt/import', [proyekController::class, 'import'])->middleware('role:admin,superadmin')->name('projeks.import');
    Route::get('/gforce-projek/export', [proyekController::class, 'export'])->name('projeks.export');
    route::get('/gforce-projek/filter', [proyekController::class, 'filter'])->name('projek.filter');
    Route::get('/gforce-projek/get-detail', [proyekController::class, 'getDetail'])->name('projek.getDetail');
    Route::post('/gforce-projek/reorder', [proyekController::class, 'reorder'])
    ->middleware('role:admin,superadmin')
    ->name('inventory-projek.reorder');

    // ===============================
// DO MANAGEMENT (YEAR BASED) - GFORCE (dulu: /inventory-do)
// ===============================

    Route::get('/gforce-do/{year}', [DoController::class, 'index'])
        ->name('view-do');

    Route::post('/gforce-do/{year}/add', [DoController::class, 'store'])
        ->middleware('role:admin,superadmin,user')
        ->name('do.store');

    Route::put('/gforce-do/{id}', [DoController::class, 'update'])
        ->middleware('role:admin,superadmin')
        ->name('do.update');

    Route::delete('/gforce-do/{id}', [DoController::class, 'destroy'])
        ->middleware('role:admin,superadmin')   // ✅ admin & superadmin boleh trigger
        ->name('do.destroy');

    Route::post('/gforce-do/{id}/upload', [DoController::class, 'uploadFile'])
        ->middleware('role:admin,superadmin,user')
        ->name('inventory-do.upload');

    Route::post('/gforce-do/upload/{id}', [DoController::class, 'uploadFile'])
        ->middleware('role:admin,superadmin,user')
        ->name('upload-do-file');

    Route::post('/gforce-do/reorder', [DoController::class, 'reorder'])
        ->middleware('role:admin,superadmin')
        ->name('inventory-do.reorder');

    Route::delete('/gforce-do/file/{id}', [DoController::class, 'deleteFile'])
        ->middleware('role:superadmin')
        ->name('inventory-do.file.delete');

    // ===============================
    // TRAINING CERTIFICATION
    // ===============================

    Route::get('/training-certification', [TrainingCertificationController::class, 'index'])
        ->name('view-training-certification');

    // Provider (vendor) CRUD
    Route::post('/training-certification/provider/add', [TrainingCertificationController::class, 'storeProvider'])
        ->middleware('role:admin,superadmin')
        ->name('training-provider.store');

    Route::post('/training-certification/provider/{id}', [TrainingCertificationController::class, 'updateProvider'])
        ->middleware('role:admin,superadmin')
        ->name('training-provider.update');

    Route::delete('/training-certification/provider/{id}', [TrainingCertificationController::class, 'destroyProvider'])
        ->middleware('role:superadmin,admin')
        ->name('training-provider.destroy');

    Route::post('/training-certification/provider/reorder', [TrainingCertificationController::class, 'reorderProvider'])
        ->middleware('role:admin,superadmin')
        ->name('training-provider.reorder');

    // Sertifikat per vendor (dipanggil via AJAX untuk isi popup)
    Route::get('/training-certification/provider/{id}/certificates', [TrainingCertificationController::class, 'getCertificates'])
        ->name('training-provider.certificates');

    Route::post('/training-certification/provider/{id}/certificates/add', [TrainingCertificationController::class, 'storeCertificate'])
        ->middleware('role:admin,superadmin,user')
        ->name('training-certificate.store');

    Route::post('/training-certification/certificate/{id}', [TrainingCertificationController::class, 'updateCertificate'])
        ->middleware('role:admin,superadmin')
        ->name('training-certificate.update');

    Route::delete('/training-certification/certificate/{id}', [TrainingCertificationController::class, 'destroyCertificate'])
        ->middleware('role:superadmin,admin')
        ->name('training-certificate.destroy');

    Route::get('/delete-requests', [DeleteRequestController::class, 'index'])->name('delete-requests.index');
    Route::post('/delete-requests/{deleteRequest}/approve', [DeleteRequestController::class, 'approve'])->name('delete-requests.approve');
    Route::post('/delete-requests/{deleteRequest}/reject', [DeleteRequestController::class, 'reject'])->name('delete-requests.reject');

    // routes/api.php
    Route::post('/bot/inventory', [BotInventoryController::class, 'handle'])
        ->middleware('bot.auth');
});