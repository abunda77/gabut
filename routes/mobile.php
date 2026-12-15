<?php

use App\Http\Controllers\Mobile\RekeningController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'can:rekening.manage'])->group(function () {
    Route::get('rekening/create', [RekeningController::class, 'create'])->name('mobile.rekening.create');
    Route::get('rekening/{rekening}/edit', [RekeningController::class, 'edit'])->name('mobile.rekening.edit');
    Route::get('rekening/{rekening}', [RekeningController::class, 'show'])->name('mobile.rekening.show');
});
