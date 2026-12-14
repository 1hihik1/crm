<?php

namespace Database\Seeders;

use App\Models\CarModel;
use Illuminate\Database\Seeder;

class CarModelSeeder extends Seeder
{
    public function run(): void
    {
        $models = [
            ['brand' => 'Toyota', 'model' => 'Camry', 'year' => 2020],
            ['brand' => 'Toyota', 'model' => 'Corolla', 'year' => 2019],
            ['brand' => 'BMW', 'model' => 'X5', 'year' => 2022],
            ['brand' => 'BMW', 'model' => '3 Series', 'year' => 2021],
            ['brand' => 'Audi', 'model' => 'A6', 'year' => 2021],
            ['brand' => 'Audi', 'model' => 'A4', 'year' => 2019],
            ['brand' => 'Mercedes-Benz', 'model' => 'E-Class', 'year' => 2023],
            ['brand' => 'Mercedes-Benz', 'model' => 'C-Class', 'year' => 2020],
            ['brand' => 'Kia', 'model' => 'Rio', 'year' => 2019],
            ['brand' => 'Kia', 'model' => 'Sportage', 'year' => 2021],
            ['brand' => 'Hyundai', 'model' => 'Solaris', 'year' => 2020],
            ['brand' => 'Hyundai', 'model' => 'Creta', 'year' => 2022],
            ['brand' => 'Volkswagen', 'model' => 'Polo', 'year' => 2018],
            ['brand' => 'Volkswagen', 'model' => 'Tiguan', 'year' => 2021],
            ['brand' => 'Skoda', 'model' => 'Octavia', 'year' => 2021],
            ['brand' => 'Lada', 'model' => 'Vesta', 'year' => 2023],
            ['brand' => 'Lada', 'model' => 'Granta', 'year' => 2019],
            ['brand' => 'Ford', 'model' => 'Focus', 'year' => 2017],
            ['brand' => 'Renault', 'model' => 'Logan', 'year' => 2015],
            ['brand' => 'Renault', 'model' => 'Duster', 'year' => 2018],
        ];

        foreach ($models as $row) {
            CarModel::updateOrCreate(
                ['brand' => $row['brand'], 'model' => $row['model'], 'year' => $row['year']],
                $row
            );
        }
    }
}
