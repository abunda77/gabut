<?php

use App\Http\Controllers\Admin\DatabaseBackupController;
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

Route::middleware(['auth', 'verified', 'can:activities.manage'])->group(function () {
    Route::livewire('admin/activities', 'pages::activities')->name('admin.activities');
});

Route::middleware(['auth', 'verified', 'can:ip-blocking.manage'])->group(function () {
    Route::livewire('admin/blocked-ips', 'pages::blocked-ips')->name('admin.blocked-ips');
});

Route::middleware(['auth', 'verified', 'can:backup.manage'])->group(function () {
    Route::livewire('admin/backups', 'pages::backups')->name('admin.backups');
    Route::get('admin/backups/{backup}/download', [DatabaseBackupController::class, 'download'])
        ->name('admin.backups.download');
});

Route::middleware(['auth', 'verified', 'can:rekening.manage', ServeMobilePage::class])->group(function () {
    Route::livewire('rekening', 'pages::rekening')->name('rekening.index');
});

Route::view('offline', 'mobile.offline')->name('mobile.offline');

require __DIR__.'/settings.php';
require __DIR__.'/mobile.php';
