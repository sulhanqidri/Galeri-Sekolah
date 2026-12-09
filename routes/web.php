<?php

use App\Http\Controllers\Account\ActivationController;
use App\Http\Controllers\Account\ProfileController;
use App\Http\Controllers\Admin\AccountAdminController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function (Request $request) {
    return $request->user()
        ? redirect()->route('dashboard')
        : view('welcome');
});

Route::get('/dashboard', function (Request $request) {
    return view('dashboard', ['user' => $request->user()]);
})
    ->middleware(['auth', 'account.active'])
    ->name('dashboard');

Route::get('/activate', [ActivationController::class, 'create'])
    ->name('activation.create');

Route::post('/activate', [ActivationController::class, 'store'])
    ->middleware('throttle:activation')
    ->name('activation.store');

Route::middleware(['auth', 'account.active'])
    ->prefix('admin/accounts')
    ->name('admin.accounts.')
    ->group(function () {
        Route::get('/', [AccountAdminController::class, 'index'])
            ->name('index');

        Route::post('/', [AccountAdminController::class, 'store'])
            ->name('store');

        Route::get('/{user}', [AccountAdminController::class, 'show'])
            ->where('user', '[0-9A-HJKMNP-TV-Z]{26}')
            ->name('show');

        Route::post('/{user}/activation-token', [
            AccountAdminController::class,
            'issueActivationToken',
        ])->where('user', '[0-9A-HJKMNP-TV-Z]{26}')->name('activation-token');

        Route::post('/{user}/identity-submissions', [
            AccountAdminController::class,
            'submitIdentity',
        ])->where('user', '[0-9A-HJKMNP-TV-Z]{26}')->name('identity.submit');

        Route::post('/{user}/identity-decisions', [
            AccountAdminController::class,
            'reviewIdentity',
        ])->where('user', '[0-9A-HJKMNP-TV-Z]{26}')->name('identity.review');
    });

Route::middleware(['auth', 'account.active'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])
        ->name('profile.edit');

    Route::put('/profile', [ProfileController::class, 'update'])
        ->name('profile.update');
});
