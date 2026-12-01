<?php

use App\Http\Controllers\Admin\AboutController;
use App\Http\Controllers\Admin\AnalyticsController;
use App\Http\Controllers\Admin\BookingController;
use App\Http\Controllers\Admin\GigController;
use App\Http\Controllers\Admin\InstagramController;
use App\Http\Controllers\Admin\LineupController;
use App\Http\Controllers\Admin\LoginController;
use App\Http\Controllers\Admin\MainVideoController;
use App\Http\Controllers\Admin\MessageController;
use App\Http\Controllers\Admin\SongController;
use App\Http\Controllers\Admin\SoundCloudLinkController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\YouTubeLinkController;
use App\Http\Controllers\SongPdfController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/songs.pdf', SongPdfController::class)->name('songs.pdf');

Route::redirect('/admin', '/admin/songs');

Route::middleware('guest')->group(function () {
    Route::get('/admin/login', [LoginController::class, 'create'])->name('admin.login');
    Route::post('/admin/login', [LoginController::class, 'store'])
        ->middleware('throttle:20,1')
        ->name('admin.login.store');
});

Route::middleware(['auth'])->prefix('admin')->name('admin.')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/songs', [SongController::class, 'index'])->name('songs.index');
    Route::post('/songs', [SongController::class, 'store'])->name('songs.store');
    Route::get('/messages', [MessageController::class, 'index'])->name('messages.index');
    Route::post('/messages', [MessageController::class, 'update'])->name('messages.update');
    Route::get('/messages/{message}', [MessageController::class, 'show'])->name('messages.show');
    Route::get('/lineup', [LineupController::class, 'index'])->name('lineup.index');
    Route::get('/lineup/{lineup}/edit', [LineupController::class, 'edit'])->name('lineup.edit');
    Route::match(['put', 'patch'], '/lineup/{lineup}', [LineupController::class, 'update'])->name('lineup.update');

    Route::middleware('admin')->group(function () {
        Route::get('/analytics', [AnalyticsController::class, 'index'])->name('analytics');
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
        Route::resource('songs', SongController::class)->only(['create', 'edit', 'update', 'destroy']);
        Route::get('/about', [AboutController::class, 'edit'])->name('about.edit');
        Route::put('/about', [AboutController::class, 'update'])->name('about.update');
        Route::resource('soundcloud', SoundCloudLinkController::class)->except(['show']);
        Route::resource('lineup', LineupController::class)->only(['create', 'store', 'destroy']);
        Route::get('/booking', [BookingController::class, 'edit'])->name('booking.edit');
        Route::put('/booking', [BookingController::class, 'update'])->name('booking.update');
        Route::resource('youtube', YouTubeLinkController::class)->except(['show']);
        Route::resource('gigs', GigController::class)->except(['show']);
        Route::get('/instagram', [InstagramController::class, 'edit'])->name('instagram.edit');
        Route::put('/instagram', [InstagramController::class, 'update'])->name('instagram.update');
        Route::post('/instagram/connect', [InstagramController::class, 'connect'])->name('instagram.connect');
        Route::get('/instagram/callback', [InstagramController::class, 'callback'])->name('instagram.callback');
        Route::post('/instagram/choose', [InstagramController::class, 'choose'])->name('instagram.choose');
        Route::delete('/instagram', [InstagramController::class, 'destroy'])->name('instagram.destroy');
        Route::get('/video', [MainVideoController::class, 'edit'])->name('video.edit');
        Route::post('/video', [MainVideoController::class, 'update'])->name('video.update');
        Route::delete('/video', [MainVideoController::class, 'destroy'])->name('video.destroy');
    });
});
