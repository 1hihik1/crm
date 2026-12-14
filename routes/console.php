<?php

use App\Models\PromoCode;
use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('promo:grant {email?} {code?}', function () {
    $code = $this->argument('code')
        ? PromoCode::where('code', $this->argument('code'))->first()
        : PromoCode::where('is_active', true)->inRandomOrder()->first();

    if (! $code) {
        $this->error('Нет активных промокодов.');
        return;
    }

    $users = $this->argument('email')
        ? User::where('email', $this->argument('email'))->get()
        : User::role('client')->inRandomOrder()->limit(3)->get();

    foreach ($users as $user) {
        $user->promoCodeAssignments()->syncWithoutDetaching([
            $code->id => ['assigned_at' => now()],
        ]);
        $this->info("Промокод {$code->code} выдан {$user->email}");
    }
})->purpose('Выдать промокод клиенту (или случайным клиентам)');

Schedule::command('promo:grant')->dailyAt('10:00');
Schedule::command('orders:refresh-statuses')->everyTenMinutes();
