<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Models\Branch;
use App\Models\Service;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;

Route::get('/', function () {
    return view('welcome', [
        'services' => Service::orderBy('price')->get(),
        'branches' => Branch::where('is_active', true)->orderBy('name')->get(),
        'mechanicsCount' => User::query()
            ->where(fn ($q) => $q->where('staff_role', User::STAFF_MECHANIC)->orWhere('position', 'like', '%механ%'))
            ->count(),
    ]);
});

Route::get('/dashboard', DashboardController::class)
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware(['auth', 'role:admin'])->group(function () {
    Volt::route('/users', 'user-manager')->name('users.index');
    Volt::route('/branches', 'branch-manager')->name('branches.index');
    Volt::route('/promo-codes', 'promo-manager')->name('promo.index');
    Volt::route('/rooms', 'room-manager')->name('rooms.index');
});

Route::middleware(['auth', 'role:admin|employee'])->group(function () {
    Volt::route('/parts', 'parts-manager')->name('parts.index');
    Volt::route('/parts/{id}', 'part-detail')->name('parts.detail');
    Volt::route('/services', 'service-manager')->name('services.index');
});

Route::middleware(['auth', 'role:admin|employee'])->group(function () {
    Volt::route('/purchases', 'purchase-manager')->name('purchases.index');
});

Route::middleware(['auth', 'verified', 'role:client'])->group(function () {
    Volt::route('/booking', 'booking-wizard')->name('booking.index');
    Volt::route('/wallet', 'wallet')->name('wallet.index');
    Route::redirect('/wallet/topup', '/wallet')->name('wallet.topup');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Volt::route('/cars', 'car-manager')->name('cars.index');
    Volt::route('/cars/{id}', 'car-detail')->name('cars.detail');
    Volt::route('/orders', 'order-list')->name('orders.index');
    Volt::route('/orders/{id}', 'order-detail')->name('orders.detail');
});

require __DIR__.'/auth.php';
