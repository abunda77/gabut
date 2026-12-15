<?php

use App\Http\Controllers\Mobile\ProfileController;
use App\Http\Controllers\Mobile\RekeningController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'can:rekening.manage'])->group(function () {
    Route::get('rekening/create', [RekeningController::class, 'create'])->name('mobile.rekening.create');
    Route::post('rekening', [RekeningController::class, 'store'])->name('mobile.rekening.store');
    Route::get('rekening/{rekening}/edit', [RekeningController::class, 'edit'])->name('mobile.rekening.edit');
    Route::get('rekening/{rekening}', [RekeningController::class, 'show'])->name('mobile.rekening.show');
    Route::put('rekening/{rekening}', [RekeningController::class, 'update'])->name('mobile.rekening.update');
    Route::delete('rekening/{rekening}', [RekeningController::class, 'destroy'])->name('mobile.rekening.destroy');
    Route::delete('rekening/{rekening}/images/{image}', [RekeningController::class, 'destroyImage'])->name('mobile.rekening.images.destroy');
});

Route::middleware(['auth'])->group(function () {
    Route::put('settings/profile', [ProfileController::class, 'update'])->name('mobile.profile.update');
    Route::post('settings/profile/verification', [ProfileController::class, 'resendVerification'])->name('mobile.profile.verification');
});
