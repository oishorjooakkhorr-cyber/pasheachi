
<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RunnerErrandController;
use App\Http\Controllers\RunnerRegistrationController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

/*
| Role route groups.
*/

// Client pages
Route::middleware(['auth', 'role:client'])->group(function () {
    //
});

// Runner pages: F11, F12, F13, F14, F15, F18
Route::middleware(['auth', 'role:runner'])->prefix('runner')->name('runner.')->group(function () {

    // F12: Runner errand feed
    Route::get('/errands', [RunnerErrandController::class, 'index'])
        ->name('errands.index');

    // F12: Accept an errand
    Route::post('/errands/{errand}/accept', [RunnerErrandController::class, 'accept'])
        ->name('errands.accept');

    // F11: Runner approval status
    Route::get('/pending', [RunnerRegistrationController::class, 'pending'])
        ->name('pending');
});

// Admin pages
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    //
});

// F11: Runner registration
Route::middleware('guest')->prefix('runner')->name('runner.')->group(function () {
    Route::get('/register', [RunnerRegistrationController::class, 'create'])
        ->name('register');

    Route::post('/register', [RunnerRegistrationController::class, 'store'])
        ->name('register.store');
});

require __DIR__.'/auth.php';
