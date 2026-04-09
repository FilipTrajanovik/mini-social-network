<?php

use App\Domain\IdentityAndAccess\Actions\ToggleFollowAction;
use App\Http\Controllers\ProfileController;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;

Route::get('/', fn() => redirect('/feed'));

Route::get('/dashboard', function () {
    return redirect()->route('feed');
})->middleware(['auth', 'verified'])->name('dashboard');

// ── Social features ──────────────────────────────────────────────────────────

// Auth-required social routes
Volt::route('/feed', 'feed.index')
    ->middleware(['auth', 'verified'])
    ->name('feed');

Volt::route('/posts/create', 'posts.create')
    ->middleware(['auth', 'verified'])
    ->name('posts.create');

Volt::route('/profile/edit', 'profile.edit')
    ->middleware(['auth', 'verified'])
    ->name('profile.edit');

// Toggle follow (POST — handled by plain closure, not a Volt component)
Route::post('/follow/{user}', function (Request $request, User $user) {
    app(ToggleFollowAction::class)->execute($request->user(), $user);

    return back();
})->middleware(['auth', 'verified'])->name('follow.toggle');

// Public social routes
Volt::route('/posts/{post}', 'posts.show')->name('posts.show');
Volt::route('/profile/{user}', 'profile.show')->name('profile.show');

// ── Breeze account settings ──────────────────────────────────────────────────

Route::middleware('auth')->group(function () {
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
