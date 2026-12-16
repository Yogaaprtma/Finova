<?php

use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\Settings\SecurityController;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::redirect('settings', '/settings/profile');

    Route::get('settings/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('settings/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('settings/whatsapp/send-otp', [ProfileController::class, 'sendWhatsAppOtp'])
        ->middleware('throttle:whatsapp-otp')
        ->name('profile.whatsapp.send-otp');
    Route::post('settings/whatsapp/verify-otp', [ProfileController::class, 'verifyWhatsAppOtp'])
        ->middleware('throttle:10,1')
        ->name('profile.whatsapp.verify-otp');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('settings/export-backup', [ProfileController::class, 'exportBackup'])->name('profile.export-backup');
    Route::delete('settings/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('settings/security', [SecurityController::class, 'edit'])
        ->middleware(RequirePassword::class)
        ->name('security.edit');

    Route::put('settings/password', [SecurityController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('user-password.update');

    Route::inertia('settings/appearance', 'settings/Appearance')->name('appearance.edit');
});

Route::get('.well-known/passkey-endpoints', function () {
    return response()->json([
        'enroll' => route('security.edit'),
        'manage' => route('security.edit'),
    ]);
})->name('well-known.passkeys');
