<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\PairController;
use Illuminate\Support\Facades\Route;

Route::middleware('office')->group(function () {
    Route::view('/', 'miniapp')->name('miniapp');

    Route::get('/pair', [PairController::class, 'show'])->name('pair');
    Route::post('/pair', [PairController::class, 'store'])->middleware('throttle:10,1');

    Route::get('/admin', [AdminController::class, 'index'])->name('admin');
    Route::get('/admin/export', [AdminController::class, 'export'])->name('admin.export');
});
