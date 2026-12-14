<?php

namespace Database\Seeders;

use App\Models\Branch;
use Illuminate\Database\Seeder;

class BranchSeeder extends Seeder
{
    public function run(): void
    {
        // Переименование существующего филиала без создания дубля.
        if ($legacy = Branch::where('name', 'Центральный')->first()) {
            $legacy->update(['name' => 'Ленинский']);
        }

        $branches = [
            [
                'name' => 'Ленинский',
                'address' => 'ул. Центральная, 6',
                'city' => 'Саратов',
                'phone' => '+7 (987) 123-45-67',
                'email' => 'center@automaster.local',
                'description' => 'Главный филиал с полным складом запчастей и зоной детейлинга.',
                'latitude' => 51.5868507,
                'longitude' => 45.9699111,
                'opens_at' => '09:00',
                'closes_at' => '20:00',
            ],
            [
                'name' => 'Волжский',
                'address' => 'ул. Чернышевского, 100',
                'city' => 'Саратов',
                'phone' => '+7 (987) 234-56-78',
                'email' => 'volga@automaster.local',
                'description' => 'Филиал рядом с набережной: шиномонтаж, подвеска и диагностика.',
                'latitude' => 51.5185477,
                'longitude' => 46.0174835,
                'opens_at' => '09:00',
                'closes_at' => '19:00',
            ],
            [
                'name' => 'Кировский',
                'address' => 'ул. Рахова, 61',
                'city' => 'Саратов',
                'phone' => '+7 (987) 345-67-89',
                'email' => 'kirov@automaster.local',
                'description' => 'Филиал в центре города: замена масла, тормоза и детейлинг.',
                'latitude' => 51.5268939,
                'longitude' => 46.0105842,
                'opens_at' => '10:00',
                'closes_at' => '20:00',
            ],
        ];

        foreach ($branches as $branch) {
            Branch::updateOrCreate(['name' => $branch['name']], $branch);
        }
    }
}
