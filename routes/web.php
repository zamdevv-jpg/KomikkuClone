<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookmarkController;
use App\Http\Controllers\ChapterController;
use App\Http\Controllers\ComicController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\GoogleAuthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ImageProxyController;
use App\Http\Controllers\LibraryController;
use App\Http\Controllers\LikeController;
use App\Http\Controllers\ProgressController;
use App\Http\Controllers\SettingsController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::get('/jelajah', [ComicController::class, 'index'])->name('comics.index');
Route::get('/cari', fn () => redirect()->route('comics.index', ['q' => request('q')]))->name('search');

Route::get('/komik/{comic}', [ComicController::class, 'show'])->name('comics.show');
Route::get('/komik/{comic}/{number}', [ChapterController::class, 'show'])
    ->where('number', '[0-9]+(?:\.[0-9]+)?')
    ->name('chapters.show');

Route::get('/gambar', ImageProxyController::class)->name('image.proxy');

Route::middleware('guest')->group(function () {
    Route::get('/masuk', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/masuk', [AuthController::class, 'login'])->name('login.store');
    Route::get('/daftar', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/daftar', [AuthController::class, 'register'])->name('register.store');

    Route::get('/auth/google', [GoogleAuthController::class, 'redirect'])->name('auth.google');
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->name('auth.google.callback');
});

Route::middleware('auth')->group(function () {
    Route::post('/keluar', [AuthController::class, 'logout'])->name('logout');

    Route::get('/library', LibraryController::class)->name('library');
    Route::get('/pengaturan', [SettingsController::class, 'edit'])->name('settings.edit');
    Route::put('/pengaturan', [SettingsController::class, 'update'])->name('settings.update');

    Route::post('/komik/{comic}/bookmark', [BookmarkController::class, 'toggle'])->name('bookmarks.toggle');
    Route::post('/komik/{comic}/like', [LikeController::class, 'toggle'])->name('comics.like');
    Route::post('/komik/{comic}/komentar', [CommentController::class, 'store'])->name('comments.store');
    Route::delete('/komentar/{comment}', [CommentController::class, 'destroy'])->name('comments.destroy');
    Route::post('/progres', [ProgressController::class, 'store'])->name('progress.store');
});
