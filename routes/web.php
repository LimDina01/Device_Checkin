<?php

use App\Http\Controllers\AdminAuthController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\GuestMonitorController;
use App\Http\Controllers\PairController;
use Illuminate\Support\Facades\Route;

Route::middleware('office')->group(function () {
    Route::view('/', 'miniapp')->name('miniapp');

    Route::get('/pair', [PairController::class, 'show'])->name('pair');
    Route::post('/pair', [PairController::class, 'store'])->middleware('throttle:10,1');

    Route::get('/admin/login', [AdminAuthController::class, 'showLogin'])->name('login');
    Route::post('/admin/login', [AdminAuthController::class, 'login'])->name('admin.login.post')->middleware('throttle:10,1');
    Route::post('/admin/logout', [AdminAuthController::class, 'logout'])->name('admin.logout');

    Route::middleware('auth')->group(function () {
        Route::get('/admin', [AdminController::class, 'index'])->name('admin');
        Route::get('/admin/export', [AdminController::class, 'export'])->name('admin.export');
        Route::post('/admin/sync-mode', [AdminController::class, 'setSyncMode'])->name('admin.sync-mode');
        Route::post('/admin/sync-now', [AdminController::class, 'syncNow'])->name('admin.sync-now')->middleware('throttle:10,1');
        Route::patch('/admin/devices/{device}', [AdminController::class, 'updateDevice'])->name('admin.devices.update');
        Route::delete('/admin/devices/{device}', [AdminController::class, 'destroyDevice'])->name('admin.devices.destroy');
        Route::delete('/admin/people/{person}', [AdminController::class, 'resetPerson'])->name('admin.people.reset');
        Route::delete('/admin/clear-all', [AdminController::class, 'clearAll'])->name('admin.clear-all');

        Route::get('/admin/guest', [GuestMonitorController::class, 'index'])->name('admin.guest');
        Route::get('/admin/guest/export', [GuestMonitorController::class, 'export'])->name('admin.guest.export');
        Route::get('/admin/guest/report', [GuestMonitorController::class, 'weeklyReport'])->name('admin.guest.report');
        Route::get('/admin/guest/report/export', [GuestMonitorController::class, 'exportWeeklySummary'])->name('admin.guest.report.export');
        Route::get('/admin/guest/report/export-detail', [GuestMonitorController::class, 'exportWeeklyDetail'])->name('admin.guest.report.export-detail');
        Route::patch('/admin/guest/{mac}', [GuestMonitorController::class, 'update'])->name('admin.guest.update');
        Route::post('/admin/guest/{mac}/policy', [GuestMonitorController::class, 'setPolicy'])->name('admin.guest.policy');
    });
});
