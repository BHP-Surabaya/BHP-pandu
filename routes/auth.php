<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\ConfirmablePasswordController;
use App\Http\Controllers\Auth\EmailVerificationNotificationController;
use App\Http\Controllers\Auth\EmailVerificationPromptController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\TwoFactorChallengeController;
use App\Http\Controllers\Auth\TwoFactorProfileController;
use App\Http\Controllers\Auth\TwoFactorRecoveryController;
use App\Http\Controllers\Auth\TwoFactorSetupController;
use App\Http\Controllers\Auth\VerifyEmailController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('register', [RegisteredUserController::class, 'create'])
        ->name('register');

    Route::post('register', [RegisteredUserController::class, 'store']);

    Route::get('login', [AuthenticatedSessionController::class, 'create'])
        ->name('login');

    Route::post('login', [AuthenticatedSessionController::class, 'store']);

    Route::get('two-factor/challenge', [TwoFactorChallengeController::class, 'create'])
        ->name('two-factor.challenge');

    Route::post('two-factor/challenge', [TwoFactorChallengeController::class, 'store'])
        ->name('two-factor.challenge.store');

    Route::get('two-factor/setup', [TwoFactorSetupController::class, 'create'])
        ->name('two-factor.setup');

    Route::post('two-factor/setup', [TwoFactorSetupController::class, 'store'])
        ->name('two-factor.setup.store');

    Route::post('two-factor/cancel', [TwoFactorChallengeController::class, 'cancel'])
        ->name('two-factor.cancel');

    Route::post('two-factor/recovery/send', [TwoFactorRecoveryController::class, 'send'])
        ->middleware('throttle:6,1')
        ->name('two-factor.recovery.send');

    Route::get('forgot-password', [PasswordResetLinkController::class, 'create'])
        ->name('password.request');

    Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])
        ->name('password.email');

    Route::get('reset-password/{token}', [NewPasswordController::class, 'create'])
        ->name('password.reset');

    Route::post('reset-password', [NewPasswordController::class, 'store'])
        ->name('password.store');
});

Route::get('verify-email/{id}/{hash}', VerifyEmailController::class)
    ->middleware(['signed', 'throttle:6,1'])
    ->name('verification.verify');

Route::get('two-factor/recovery/{user}/{token}', [TwoFactorRecoveryController::class, 'show'])
    ->middleware(['signed', 'throttle:10,1'])
    ->name('two-factor.recovery.show');

Route::post('two-factor/recovery/{user}/{token}', [TwoFactorRecoveryController::class, 'confirm'])
    ->middleware(['signed', 'throttle:10,1'])
    ->name('two-factor.recovery.confirm');

Route::middleware('auth')->group(function () {
    Route::get('verify-email', EmailVerificationPromptController::class)
        ->name('verification.notice');

    Route::post('email/verification-notification', [EmailVerificationNotificationController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('verification.send');

    Route::get('confirm-password', [ConfirmablePasswordController::class, 'show'])
        ->name('password.confirm');

    Route::post('confirm-password', [ConfirmablePasswordController::class, 'store']);

    Route::put('password', [PasswordController::class, 'update'])->name('password.update');

    Route::post('profile/two-factor/enable', [TwoFactorProfileController::class, 'enable'])
        ->name('profile.two-factor.enable');

    Route::post('profile/two-factor/reset', [TwoFactorProfileController::class, 'reset'])
        ->name('profile.two-factor.reset');

    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])
        ->name('logout');
});
