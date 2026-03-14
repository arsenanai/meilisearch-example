<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\UserProfileController;
use Illuminate\Support\Facades\Route;

// Home = Profiles page; unauthenticated users are redirected to /login by auth middleware.
Route::middleware('auth')->group(function () {
    Route::get('/', [ProfileController::class, 'index'])->name('home');

    // /dashboard kept for backward-compat (Breeze auth controllers redirect here after login).
    Route::get('/dashboard', fn () => redirect()->route('home'))->name('dashboard');

    Route::get('/profiles', [ProfileController::class, 'index'])->name('profiles.index');
    Route::get('/profiles/benchmark', [ProfileController::class, 'benchmark'])->name('profiles.benchmark');
    Route::post('/profiles', [ProfileController::class, 'store'])->name('profiles.store');

    Route::get('/profile', [UserProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [UserProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [UserProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
