<?php

use App\Http\Controllers\ActivationController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ContentAssetController;
use App\Http\Controllers\ContentController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MemberActivationController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\PointController;
use App\Http\Controllers\PointCorrectionController;
use App\Http\Controllers\PointRuleController;
use App\Http\Controllers\PointVerificationController;
use App\Http\Controllers\ReferenceController;
use App\Http\Controllers\TimelineBoardController;
use App\Http\Controllers\TimelineContentController;
use App\Http\Controllers\TimelineController;
use App\Http\Controllers\TimelineListController;
use App\Http\Middleware\EnsureActiveMember;
use App\Http\Middleware\ProtectActivationResponse;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->name('login.store');
});
Route::middleware(ProtectActivationResponse::class)->group(function () {
    Route::get('/activate/{token}', [ActivationController::class, 'show'])->where('token', '[A-Za-z0-9]{64}')->middleware('throttle:60,1')->name('activation.show');
    Route::post('/activate/{token}', [ActivationController::class, 'store'])->where('token', '[A-Za-z0-9]{64}')->middleware(['guest', 'throttle:10,1'])->name('activation.store');
});
Route::middleware(['auth', EnsureActiveMember::class])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard.index');
    Route::get('/modul/absensi', [AttendanceController::class, 'index'])->name('attendance.index');
    Route::post('/absensi/sesi', [AttendanceController::class, 'store'])->name('attendance.store');
    Route::patch('/absensi/sesi/{attendanceSession}', [AttendanceController::class, 'close'])->name('attendance.close');
    Route::post('/absensi/check-in', [AttendanceController::class, 'checkIn'])->middleware('throttle:10,1')->name('attendance.check-in');
    Route::get('/modul/poin-keaktifan', [PointController::class, 'index'])->name('points.index');
    Route::post('/poin-keaktifan/transaksi/{transaction}/koreksi', [PointCorrectionController::class, 'store'])->middleware('throttle:10,1')->name('points.corrections.store');
    Route::middleware('can:verify-points')->group(function () {
        Route::get('/poin-keaktifan/rekap', [PointController::class, 'summary'])->name('points.summary');
        Route::get('/poin-keaktifan/anggota/{member}', [PointController::class, 'member'])->withTrashed()->name('points.members.show');
        Route::get('/poin-keaktifan/verifikasi', [PointVerificationController::class, 'index'])->name('points.verification.index');
        Route::post('/poin-keaktifan/verifikasi', [PointVerificationController::class, 'store'])->name('points.verification.store');
    });
    Route::middleware('can:manage-points')->group(function () {
        Route::get('/poin-keaktifan/koreksi', [PointCorrectionController::class, 'index'])->name('points.corrections.index');
        Route::patch('/poin-keaktifan/koreksi/{correction}', [PointCorrectionController::class, 'update'])->name('points.corrections.update');
        Route::post('/poin-keaktifan/penyesuaian', [PointCorrectionController::class, 'adjust'])->name('points.adjustments.store');
        Route::get('/poin-keaktifan/aturan', [PointRuleController::class, 'index'])->name('points.rules.index');
        Route::post('/poin-keaktifan/aturan', [PointRuleController::class, 'store'])->name('points.rules.store');
        Route::put('/poin-keaktifan/aturan/{rule}', [PointRuleController::class, 'update'])->name('points.rules.update');
    });
    Route::get('/modul/{module}', [DashboardController::class, 'module'])->whereIn('module', array_keys(DashboardController::MODULES))->name('dashboard.module');
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');
    Route::get('/timeline', [TimelineController::class, 'index'])->name('timeline.index');
    Route::get('/timeline/list', TimelineListController::class)->name('timeline.list');
    Route::get('/timeline/board', TimelineBoardController::class)->name('timeline.board');
    Route::get('/integrations/timeline/contents', TimelineContentController::class)->name('timeline.contents');
    Route::resource('contents', ContentController::class)->except('destroy');
    Route::post('/contents/{content}/transition', [ContentController::class, 'transition'])->name('contents.transition');
    Route::get('/contents/{content}/media', [ContentController::class, 'media'])->name('contents.media');
    Route::get('/contents/{content}/download', [ContentController::class, 'download'])->name('contents.download');
    Route::get('/contents/{content}/assets/{asset}', [ContentAssetController::class, 'show'])->name('contents.assets.show');
    Route::get('/contents/{content}/assets/{asset}/download', [ContentAssetController::class, 'download'])->name('contents.assets.download');
    Route::post('/contents/{content}/references', [ReferenceController::class, 'store'])->name('references.store');
    Route::put('/contents/{content}/references/{reference}', [ReferenceController::class, 'update'])->name('references.update');
    Route::delete('/contents/{content}/references/{reference}', [ReferenceController::class, 'destroy'])->name('references.destroy');
    Route::middleware('can:manage-members')->group(function () {
        Route::post('/members/{member}/activation-link', [MemberActivationController::class, 'store'])->middleware([ProtectActivationResponse::class, 'throttle:10,1'])->name('members.activation.store');
        Route::delete('/members/{member}/activation-link', [MemberActivationController::class, 'destroy'])->name('members.activation.destroy');
        Route::resource('members', MemberController::class);
    });
});
