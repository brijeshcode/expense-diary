<?php

use App\Http\Controllers\HouseholdController;
use App\Http\Controllers\ProfileController;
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

require __DIR__.'/auth.php';

Route::middleware('auth')->prefix('family')->name('household.')->controller(HouseholdController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::post('/', 'store')->name('store');
    Route::post('/join', 'join')->name('join');
    Route::get('/{household}', 'show')->name('show');
    Route::post('/{household}/regenerate-code', 'regenerateCode')->name('regenerate-code');
    Route::delete('/{household}/members/{user}', 'removeMember')->name('members.remove');
    Route::post('/{household}/leave', 'leave')->name('leave');
    Route::delete('/{household}', 'destroy')->name('destroy');
});
