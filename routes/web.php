<?php

use App\Http\Middleware\ServeMobilePage;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')
    ->middleware(ServeMobilePage::class)
    ->name('home');

Route::middleware(['auth', 'verified', ServeMobilePage::class])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');
});

Route::middleware(['auth', 'verified', 'can:admin.access'])->group(function () {
    Route::livewire('admin/users', 'pages::admin.users')->name('admin.users');
    Route::livewire('admin/roles', 'pages::admin.roles')->name('admin.roles');
    Route::livewire('admin/permissions', 'pages::admin.permissions')->name('admin.permissions');
});

Route::middleware(['auth', 'verified', 'can:rekening.manage', ServeMobilePage::class])->group(function () {
    Route::livewire('rekening', 'pages::rekening')->name('rekening.index');
});

Route::view('offline', 'mobile.offline')->name('mobile.offline');

require __DIR__.'/settings.php';
require __DIR__.'/mobile.php';
