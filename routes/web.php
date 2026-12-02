<?php

use App\Http\Middleware\RoleMiddleware;
use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AttedanceCodeController;
use App\Http\Controllers\AttedanceScanController;
use Illuminate\Support\Facades\Auth;

Route::redirect('/','/login/index');

Route::middleware('guest')->group(function(){
    Route::get('/login/index',[AuthController::class, 'showLogin']) ->name('login');
    Route::post('/login/index',[AuthController::class, 'login'])->name('login.store');
});
Route::middleware('auth')->group(function(){
     Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});

Route::middleware('auth')->group(function(){
    Route::get('/dashboardAdmin/dashboard',fn()=>view('dashboardAdmin.dashboard'))->name('dashboardAdmin');
});
//adminne lor
Route::middleware('role:admin')->group(function(){
    Route::post('/attedance-codes',[AttedanceCodeController::class, 'store']);
     Route::get('/attedance-codes/active',[AttedanceCodeController::class, 'active']);
    Route::get('/attedance-codes/{id}/close',[AttedanceCodeController::class,'close']);
});
Route::middleware('role:user')->group(function(){
        Route::get('/user/home', fn() => view('user.home'))
        ->middleware('auth')
        ->name('user.home');
        Route::post('/attedance-codes-scan',[AttedanceScanController::class, 'store']);
});