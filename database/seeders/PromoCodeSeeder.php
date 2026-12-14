<?php

namespace Database\Seeders;

use App\Models\PromoCode;
use App\Models\User;
use Illuminate\Database\Seeder;

class PromoCodeSeeder extends Seeder
{
    public function run(): void
    {
        $codes = [
            [
                'code' => 'TIRE20', 'title' => '−20% на шиномонтаж',
                'description' => 'Скидка 20% на услуги шиномонтажа и балансировки.',
                'type' => 'percent', 'value' => 20, 'service_category' => 'tires',
                'max_discount' => 2000, 'usage_limit' => 100, 'expires_at' => now()->addDays(90),
            ],
            [
                'code' => 'OIL10', 'title' => '−10% на замену масла',
                'description' => 'Скидка 10% на замену масла и фильтров.',
                'type' => 'percent', 'value' => 10, 'service_category' => 'oil',
                'usage_limit' => 100, 'expires_at' => now()->addDays(60),
            ],
            [
                'code' => 'DETAIL15', 'title' => '−15% на детейлинг',
                'description' => 'Скидка 15% на мойку, полировку и химчистку.',
                'type' => 'percent', 'value' => 15, 'service_category' => 'detailing',
                'max_discount' => 3000, 'usage_limit' => 50, 'expires_at' => now()->addDays(120),
            ],
            [
                'code' => 'WELCOME500', 'title' => '−500 ₽ на первый заказ',
                'description' => 'Фиксированная скидка 500 ₽ при сумме заказа от 1000 ₽.',
                'type' => 'fixed', 'value' => 500, 'min_amount' => 1000,
                'usage_limit' => null, 'expires_at' => now()->addDays(180),
            ],
            [
                'code' => 'BRAKE1000', 'title' => '−1000 ₽ на тормоза',
                'description' => 'Скидка 1000 ₽ на услуги по тормозной системе от 5000 ₽.',
                'type' => 'fixed', 'value' => 1000, 'service_category' => 'brakes',
                'min_amount' => 5000, 'usage_limit' => 50, 'expires_at' => now()->addDays(45),
            ],
        ];

        foreach ($codes as $row) {
            PromoCode::updateOrCreate(['code' => $row['code']], $row);
        }

        $assignments = [
            'client1@mail.ru' => ['TIRE20', 'WELCOME500'],
            'client2@mail.ru' => ['OIL10', 'DETAIL15'],
            'client3@mail.ru' => ['WELCOME500', 'BRAKE1000'],
            'smirnova@mail.ru' => ['TIRE20'],
            'pavel@mail.ru' => ['OIL10'],
            'maria@mail.ru' => ['DETAIL15'],
            'nikita@mail.ru' => ['WELCOME500'],
        ];

        foreach ($assignments as $email => $codesForUser) {
            $user = User::where('email', $email)->first();
            if (! $user) {
                continue;
            }

            $ids = PromoCode::whereIn('code', $codesForUser)->pluck('id')->all();
            $user->promoCodeAssignments()->syncWithoutDetaching($ids);
        }
    }
}
