<?php

namespace Database\Seeders;

use App\Models\Part;
use App\Models\Service;
use Illuminate\Database\Seeder;

class ServiceSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->services() as $row) {
            $parts = $row['parts'] ?? [];
            unset($row['parts']);

            $service = Service::updateOrCreate(['name' => $row['name']], $row);

            $pivot = [];
            foreach ($parts as $partName => $meta) {
                $partId = Part::where('name', $partName)->value('id');
                if ($partId) {
                    $pivot[$partId] = ['quantity' => $meta[0], 'is_required' => $meta[1]];
                }
            }
            $service->parts()->sync($pivot);
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function services(): array
    {
        return [
            [
                'name' => 'Замена масла и фильтра',
                'description' => 'Слив старого масла, замена масляного фильтра, залив нового масла и проверка уровня.',
                'price' => 3500, 'category' => 'oil', 'duration_minutes' => 60, 'buffer_minutes' => 20,
                'parts' => [
                    'Масляный фильтр Mann W712/95' => [1, true],
                    'Моторное масло 5W-40 4л Shell Helix' => [1, true],
                    'Салонный фильтр угольный Bosch' => [1, false],
                ],
            ],
            [
                'name' => 'Компьютерная диагностика',
                'description' => 'Считывание ошибок ЭБУ, проверка датчиков и систем автомобиля.',
                'price' => 1500, 'category' => 'diagnostics', 'duration_minutes' => 45, 'buffer_minutes' => 15,
            ],
            [
                'name' => 'Замена тормозных колодок (перед)',
                'description' => 'Замена передних колодок, очистка и смазка суппортов.',
                'price' => 4500, 'category' => 'brakes', 'duration_minutes' => 90, 'buffer_minutes' => 20,
                'parts' => [
                    'Колодки тормозные передние ATE' => [1, true],
                    'Диск тормозной передний Zimmermann' => [1, false],
                ],
            ],
            [
                'name' => 'Развал-схождение',
                'description' => 'Регулировка углов установки колёс на стенде 3D.',
                'price' => 3000, 'category' => 'suspension', 'duration_minutes' => 60, 'buffer_minutes' => 15,
            ],
            [
                'name' => 'Замена свечей зажигания',
                'description' => 'Демонтаж старых свечей, проверка зазора и установка новых.',
                'price' => 2800, 'category' => 'engine', 'duration_minutes' => 45, 'buffer_minutes' => 15,
                'parts' => ['Свеча зажигания NGK BKR6E' => [4, true]],
            ],
            [
                'name' => 'Шиномонтаж (4 колеса)',
                'description' => 'Снятие, разбортировка, монтаж и балансировка четырёх колёс.',
                'price' => 2400, 'category' => 'tires', 'duration_minutes' => 60, 'buffer_minutes' => 20,
            ],
            [
                'name' => 'Балансировка колёс',
                'description' => 'Балансировка одного колеса на стенде.',
                'price' => 800, 'category' => 'tires', 'duration_minutes' => 30, 'buffer_minutes' => 10,
            ],
            [
                'name' => 'Детейлинг-мойка кузова',
                'description' => 'Двухфазная мойка, сушка микрофиброй и обработка кузова.',
                'price' => 2500, 'category' => 'detailing', 'duration_minutes' => 90, 'buffer_minutes' => 30,
                'parts' => ['Микрофибра 3 шт' => [1, true]],
            ],
            [
                'name' => 'Полировка кузова',
                'description' => 'Абразивная полировка и защитное покрытие лакокрасочного покрытия.',
                'price' => 6000, 'category' => 'detailing', 'duration_minutes' => 120, 'buffer_minutes' => 30,
                'parts' => [
                    'Полироль кузова Sonax' => [1, true],
                    'Микрофибра 3 шт' => [1, true],
                ],
            ],
            [
                'name' => 'Химчистка салона',
                'description' => 'Глубокая чистка сидений, панелей и ковриков с сушкой.',
                'price' => 8000, 'category' => 'detailing', 'duration_minutes' => 180, 'buffer_minutes' => 30,
            ],
            [
                'name' => 'Замена салонного фильтра',
                'description' => 'Быстрая замена фильтра салона.',
                'price' => 800, 'category' => 'oil', 'duration_minutes' => 30, 'buffer_minutes' => 10,
                'parts' => ['Салонный фильтр угольный Bosch' => [1, true]],
            ],
            [
                'name' => 'Замена воздушного фильтра',
                'description' => 'Замена воздушного фильтра двигателя.',
                'price' => 700, 'category' => 'engine', 'duration_minutes' => 20, 'buffer_minutes' => 10,
                'parts' => ['Воздушный фильтр Bosch' => [1, true]],
            ],
            [
                'name' => 'Замена тормозной жидкости',
                'description' => 'Полная замена тормозной жидкости с прокачкой системы.',
                'price' => 1600, 'category' => 'brakes', 'duration_minutes' => 45, 'buffer_minutes' => 20,
            ],
            [
                'name' => 'Замена ремня ГРМ',
                'description' => 'Замена ремня ГРМ и проверка натяжных роликов.',
                'price' => 9000, 'category' => 'engine', 'duration_minutes' => 180, 'buffer_minutes' => 30,
                'parts' => ['Ремень ГРМ Gates' => [1, true]],
            ],
            [
                'name' => 'Замена топливного фильтра',
                'description' => 'Замена топливного фильтра тонкой очистки.',
                'price' => 1200, 'category' => 'engine', 'duration_minutes' => 45, 'buffer_minutes' => 15,
                'parts' => ['Фильтр топливный Bosch' => [1, true]],
            ],
            [
                'name' => 'Замена лампочки',
                'description' => 'Замена лампочки в фаре.',
                'price' => 500, 'category' => 'other', 'duration_minutes' => 20, 'buffer_minutes' => 5,
                'parts' => ['Лампа H7 Osram' => [1, false]],
            ],
            [
                'name' => 'Замена сцепления',
                'description' => 'Снятие коробки передач, замена комплекта сцепления.',
                'price' => 15000, 'category' => 'engine', 'duration_minutes' => 240, 'buffer_minutes' => 30,
                'parts' => ['Комплект сцепления LUK' => [1, true]],
            ],
        ];
    }
}
