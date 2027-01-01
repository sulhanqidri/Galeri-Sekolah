<?php

use App\Http\Controllers\Account\ActivationController;
use App\Http\Controllers\Account\ProfileController;
use App\Http\Controllers\Admin\StorageUsageController;
use App\Http\Controllers\Admin\AccountAdminController;
use App\Http\Controllers\AlbumController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\MediaChunkUploadController;
use App\Http\Controllers\Live\LiveController;
use App\Http\Controllers\Live\LivePublishTokenController;
use App\Http\Controllers\PublicGalleryController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicGalleryController::class, 'index'])
    ->name('home');

// Public live viewer: no account or PIN is required.
Route::get('/live', [LiveController::class, 'show'])
    ->name('live.show');

// Token issuance is restricted to active operators with live.manage.
Route::post('/live/publish-token', [LivePublishTokenController::class, 'issue'])
    ->middleware(['auth', 'account.active', 'can:live.manage', 'throttle:6,1'])
    ->name('live.publish-token');

// Called by Nginx auth_request for the initial WHIP offer. The encrypted
// bearer token is the authorization proof; the route does not expose secrets.
Route::get('/live/authorize-publish', [LivePublishTokenController::class, 'authorizePublish'])
    ->middleware('throttle:120,1')
    ->name('live.publish-authorize');

// Live publishing UI is restricted to active accounts with live.manage.
Route::get('/live/operator', [LiveController::class, 'operator'])
    ->middleware(['auth', 'account.active', 'can:live.manage'])
    ->name('live.operator');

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

        Route::get('/import', [AccountAdminController::class, 'import'])
            ->name('import');

        Route::get('/import/template', [AccountAdminController::class, 'downloadImportTemplate'])
            ->name('import.template');

        Route::post('/import', [AccountAdminController::class, 'importCsv'])
            ->middleware('throttle:5,1')
            ->name('import.store');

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

Route::middleware(['auth', 'account.active', 'can:storage.usage.view'])
    ->prefix('admin/storage')
    ->name('admin.storage.')
    ->group(function () {
        Route::get('/', [StorageUsageController::class, 'index'])
            ->name('index');

        Route::put('/quota', [StorageUsageController::class, 'update'])
            ->middleware('can:storage.quota.manage')
            ->name('update');
    });

if (config('events.enabled')) {
    Route::get('/galeri', [PublicGalleryController::class, 'index'])
        ->name('public.gallery.index');

    Route::get('/galeri/{event}', [PublicGalleryController::class, 'event'])
        ->where('event', '[0-9A-HJKMNP-TV-Z]{26}')
        ->name('public.gallery.event');

    Route::get('/galeri/{event}/album/{album}', [PublicGalleryController::class, 'album'])
        ->where('event', '[0-9A-HJKMNP-TV-Z]{26}')
        ->name('public.gallery.album');

    Route::get('/galeri/{event}/album/{album}/media/{media}/{variant}', [PublicGalleryController::class, 'file'])
        ->where('event', '[0-9A-HJKMNP-TV-Z]{26}')
        ->where('album', '[0-9A-HJKMNP-TV-Z]{26}')
        ->where('media', '[0-9A-HJKMNP-TV-Z]{26}')
        ->where('variant', 'web|thumbnail|poster')
        ->name('public.gallery.media.file');

    Route::middleware(['auth', 'account.active'])
        ->prefix('events')
        ->name('events.')
        ->group(function () {
            Route::get('/', [EventController::class, 'index'])
                ->name('index');

            Route::get('/create', [EventController::class, 'create'])
                ->name('create');

            Route::post('/', [EventController::class, 'store'])
                ->name('store');

            Route::get('/{event}', [EventController::class, 'show'])
                ->where('event', '[0-9A-HJKMNP-TV-Z]{26}')
                ->name('show');

            Route::patch('/{event}', [EventController::class, 'update'])
                ->where('event', '[0-9A-HJKMNP-TV-Z]{26}')
                ->name('update');

            Route::post('/{event}/members', [EventController::class, 'assignMember'])
                ->where('event', '[0-9A-HJKMNP-TV-Z]{26}')
                ->name('members.assign');

            Route::delete('/{event}/members/{user}', [EventController::class, 'revokeMember'])
                ->where('event', '[0-9A-HJKMNP-TV-Z]{26}')
                ->where('user', '[0-9A-HJKMNP-TV-Z]{26}')
                ->name('members.revoke');

            Route::get('/{event}/albums/{album}', [AlbumController::class, 'show'])
                ->where('event', '[0-9A-HJKMNP-TV-Z]{26}')
                ->where('album', '[0-9A-HJKMNP-TV-Z]{26}')
                ->name('albums.show');

            Route::post('/{event}/albums/{album}/media', [MediaController::class, 'store'])
                ->middleware('throttle:8,1')
                ->where('event', '[0-9A-HJKMNP-TV-Z]{26}')
                ->where('album', '[0-9A-HJKMNP-TV-Z]{26}')
                ->name('albums.media.store');

            // Resumable chunk uploads keep each request small and can resume
            // from the last acknowledged chunk after a connection drop.
            Route::post('/{event}/albums/{album}/media/uploads', [
                MediaChunkUploadController::class,
                'create',
            ])->middleware('throttle:30,1')
                ->where('event', '[0-9A-HJKMNP-TV-Z]{26}')
                ->where('album', '[0-9A-HJKMNP-TV-Z]{26}')
                ->name('albums.media.uploads.store');

            Route::get('/{event}/albums/{album}/media/uploads/{uploadSession}', [
                MediaChunkUploadController::class,
                'show',
            ])->middleware('throttle:120,1')
                ->where('event', '[0-9A-HJKMNP-TV-Z]{26}')
                ->where('album', '[0-9A-HJKMNP-TV-Z]{26}')
                ->name('albums.media.uploads.show');

            Route::put('/{event}/albums/{album}/media/uploads/{uploadSession}/chunks/{chunkIndex}', [
                MediaChunkUploadController::class,
                'storeChunk',
            ])->middleware('throttle:120,1')
                ->where('event', '[0-9A-HJKMNP-TV-Z]{26}')
                ->where('album', '[0-9A-HJKMNP-TV-Z]{26}')
                ->whereNumber('chunkIndex')
                ->name('albums.media.uploads.chunks.store');

            Route::post('/{event}/albums/{album}/media/uploads/{uploadSession}/complete', [
                MediaChunkUploadController::class,
                'complete',
            ])->middleware('throttle:10,1')
                ->where('event', '[0-9A-HJKMNP-TV-Z]{26}')
                ->where('album', '[0-9A-HJKMNP-TV-Z]{26}')
                ->name('albums.media.uploads.complete');

            Route::get('/{event}/albums/{album}/media/{media}/file/{variant}', [MediaController::class, 'file'])
                ->where('event', '[0-9A-HJKMNP-TV-Z]{26}')
                ->where('album', '[0-9A-HJKMNP-TV-Z]{26}')
                ->where('media', '[0-9A-HJKMNP-TV-Z]{26}')
                ->where('variant', 'web|thumbnail|poster')
                ->name('albums.media.file');

            Route::post('/{event}/albums/{album}/media/{media}/review', [MediaController::class, 'review'])
                ->middleware('throttle:20,1')
                ->where('event', '[0-9A-HJKMNP-TV-Z]{26}')
                ->where('album', '[0-9A-HJKMNP-TV-Z]{26}')
                ->where('media', '[0-9A-HJKMNP-TV-Z]{26}')
                ->name('albums.media.review');

            Route::delete('/{event}/albums/{album}/media/{media}', [MediaController::class, 'destroy'])
                ->middleware('throttle:20,1')
                ->where('event', '[0-9A-HJKMNP-TV-Z]{26}')
                ->where('album', '[0-9A-HJKMNP-TV-Z]{26}')
                ->where('media', '[0-9A-HJKMNP-TV-Z]{26}')
                ->name('albums.media.destroy');

            Route::post('/{event}/albums', [AlbumController::class, 'store'])
                ->where('event', '[0-9A-HJKMNP-TV-Z]{26}')
                ->name('albums.store');

            Route::patch('/{event}/albums/{album}', [AlbumController::class, 'update'])
                ->where('event', '[0-9A-HJKMNP-TV-Z]{26}')
                ->where('album', '[0-9A-HJKMNP-TV-Z]{26}')
                ->name('albums.update');
        });
}

Route::middleware(['auth', 'account.active'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])
        ->name('profile.edit');

    Route::put('/profile', [ProfileController::class, 'update'])
        ->name('profile.update');

    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])
        ->middleware('throttle:6,1')
        ->name('profile.password.update');
});
