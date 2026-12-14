<?php

namespace Database\Seeders;

use App\Models\CarModel;
use App\Models\Part;
use App\Models\StorageLocation;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;

class PartSeeder extends Seeder
{
    public function run(): void
    {
        $locations = StorageLocation::query()->orderBy('id')->get();
        if ($locations->isEmpty()) {
            return;
        }

        foreach ($this->parts() as $row) {
            $qty = $row['qty'];
            $compat = $row['compat'];
            unset($row['qty'], $row['compat']);

            $part = Part::updateOrCreate(['name' => $row['name']], $row);

            $count = $locations->count();
            $base = intdiv((int) $qty, $count);
            $remainder = (int) $qty % $count;

            foreach ($locations as $index => $location) {
                $warehouse = Warehouse::firstOrNew([
                    'part_id' => $part->id,
                    'storage_location_id' => $location->id,
                ]);

                if (! $warehouse->exists) {
                    $warehouse->quantity = $base + ($index < $remainder ? 1 : 0);
                    $warehouse->save();
                }
            }

            $this->attachCompatibility($part, $compat);
        }
    }

    protected function attachCompatibility(Part $part, array $keys): void
    {
        if ($keys === ['*']) {
            return; // универсальная деталь
        }

        $ids = CarModel::query()
            ->where(function ($query) use ($keys) {
                foreach ($keys as $key) {
                    [$brand, $model] = array_pad(explode('|', $key, 2), 2, '');
                    $query->orWhere(fn ($q) => $q->where('brand', $brand)->where('model', $model));
                }
            })
            ->pluck('id');

        $part->compatibleModels()->sync($ids);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function parts(): array
    {
        return [
            [
                'name' => 'Масляный фильтр Mann W712/95',
                'manufacturer' => 'Mann', 'brand' => 'Mann', 'category' => 'Фильтры', 'type' => 'Масляный фильтр',
                'description' => 'Оригинальный масляный фильтр с обратным клапаном. Подходит для большинства двигателей концерна VAG и Toyota.',
                'retail_price' => 890, 'qty' => 24,
                'characteristics' => ['Резьба' => 'M20x1.5', 'Высота' => '96 мм', 'Клапан' => 'Есть'],
                'compat' => ['Toyota|Camry', 'Volkswagen|Polo', 'Skoda|Octavia', 'Audi|A4', 'Lada|Vesta'],
            ],
            [
                'name' => 'Колодки тормозные передние ATE',
                'manufacturer' => 'ATE', 'brand' => 'ATE', 'category' => 'Тормоза', 'type' => 'Тормозные колодки',
                'description' => 'Комплект передних тормозных колодок с датчиком износа. Тихая работа и стабильное торможение.',
                'retail_price' => 4200, 'qty' => 8,
                'characteristics' => ['Ось' => 'Передняя', 'Датчик износа' => 'Есть', 'Количество в комплекте' => '4 шт.'],
                'compat' => ['BMW|X5', 'Mercedes-Benz|E-Class', 'Audi|A6', 'Toyota|Camry'],
            ],
            [
                'name' => 'Свеча зажигания NGK BKR6E',
                'manufacturer' => 'NGK', 'brand' => 'NGK', 'category' => 'Зажигание', 'type' => 'Свеча зажигания',
                'description' => 'Никелевая свеча зажигания с медным сердечником. Стабильная искра и уверенный запуск.',
                'retail_price' => 450, 'qty' => 40,
                'characteristics' => ['Зазор' => '1.0 мм', 'Ключ' => '16 мм', 'Калильное число' => '6'],
                'compat' => ['Toyota|Corolla', 'Hyundai|Solaris', 'Kia|Rio', 'Lada|Granta', 'Ford|Focus'],
            ],
            [
                'name' => 'Ремень ГРМ Gates',
                'manufacturer' => 'Gates', 'brand' => 'Gates', 'category' => 'Двигатель', 'type' => 'Ремень ГРМ',
                'description' => 'Усиленный ремень газораспределительного механизма. Рекомендуется менять вместе с роликами.',
                'retail_price' => 3100, 'qty' => 5,
                'characteristics' => ['Количество зубьев' => '137', 'Ширина' => '25 мм'],
                'compat' => ['Ford|Focus', 'Volkswagen|Polo', 'Skoda|Octavia', 'Renault|Logan'],
            ],
            [
                'name' => 'Антифриз G12 5л',
                'manufacturer' => 'Febi', 'brand' => 'Febi', 'category' => 'Жидкости', 'type' => 'Антифриз',
                'description' => 'Готовый к применению охлаждающая жидкость G12 красного цвета, 5 литров.',
                'retail_price' => 1200, 'qty' => 2,
                'characteristics' => ['Объём' => '5 л', 'Класс' => 'G12', 'Цвет' => 'Красный'],
                'compat' => ['*'],
            ],
            [
                'name' => 'Тормозная жидкость DOT-4 1л Bosch',
                'manufacturer' => 'Bosch', 'brand' => 'Bosch', 'category' => 'Жидкости', 'type' => 'Тормозная жидкость',
                'description' => 'Синтетическая тормозная жидкость DOT-4 для гидравлических тормозных систем и сцепления.',
                'retail_price' => 650, 'qty' => 10,
                'characteristics' => ['Класс' => 'DOT-4', 'Объём' => '1 л', 'Температура кипения' => '230 °C'],
                'compat' => ['*'],
            ],
            [
                'name' => 'Диск тормозной передний Zimmermann',
                'manufacturer' => 'Zimmermann', 'brand' => 'Zimmermann', 'category' => 'Тормоза', 'type' => 'Тормозной диск',
                'description' => 'Перфорированный вентилируемый тормозной диск. Устойчив к перегреву.',
                'retail_price' => 5800, 'qty' => 4,
                'characteristics' => ['Диаметр' => '312 мм', 'Тип' => 'Вентилируемый', 'Перфорация' => 'Есть'],
                'compat' => ['BMW|X5', 'Audi|A6', 'Mercedes-Benz|E-Class'],
            ],
            [
                'name' => 'Воздушный фильтр Bosch',
                'manufacturer' => 'Bosch', 'brand' => 'Bosch', 'category' => 'Фильтры', 'type' => 'Воздушный фильтр',
                'description' => 'Фильтрующий элемент двигателя с высокой степенью очистки воздуха.',
                'retail_price' => 750, 'qty' => 15,
                'characteristics' => ['Ширина' => '190 мм', 'Высота' => '48 мм'],
                'compat' => ['Toyota|Camry', 'Kia|Rio', 'Hyundai|Solaris', 'Lada|Vesta', 'Lada|Granta', 'Renault|Logan'],
            ],
            [
                'name' => 'Щётки стеклоочистителя 650/400',
                'manufacturer' => 'Bosch', 'brand' => 'Bosch', 'category' => 'Кузов', 'type' => 'Щётки стеклоочистителя',
                'description' => 'Комплект бескаркасных щёток для лобового стекла, 650 и 400 мм.',
                'retail_price' => 1100, 'qty' => 12,
                'characteristics' => ['Длина' => '650 / 400 мм', 'Крепление' => 'Крючок'],
                'compat' => ['*'],
            ],
            [
                'name' => 'Моторное масло 5W-40 4л Shell Helix',
                'manufacturer' => 'Shell', 'brand' => 'Shell', 'category' => 'Жидкости', 'type' => 'Моторное масло',
                'description' => 'Синтетическое моторное масло для бензиновых и дизельных двигателей, 4 литра.',
                'retail_price' => 3200, 'qty' => 18,
                'characteristics' => ['Вязкость' => '5W-40', 'Объём' => '4 л', 'Тип' => 'Синтетика'],
                'compat' => ['*'],
            ],
            [
                'name' => 'Салонный фильтр угольный Bosch',
                'manufacturer' => 'Bosch', 'brand' => 'Bosch', 'category' => 'Фильтры', 'type' => 'Салонный фильтр',
                'description' => 'Угольный фильтр салона задерживает пыль, пыльцу и неприятные запахи.',
                'retail_price' => 950, 'qty' => 20,
                'characteristics' => ['Тип' => 'Угольный', 'Длина' => '215 мм'],
                'compat' => ['Toyota|Camry', 'Kia|Rio', 'Hyundai|Solaris', 'Volkswagen|Polo', 'Skoda|Octavia'],
            ],
            [
                'name' => 'Шина зимняя 205/55 R16 Michelin',
                'manufacturer' => 'Michelin', 'brand' => 'Michelin', 'category' => 'Шины', 'type' => 'Зимняя шина',
                'description' => 'Зимняя нешипованная шина с отличным сцеплением на мокром асфальте и снегу.',
                'retail_price' => 7800, 'qty' => 16,
                'characteristics' => ['Размер' => '205/55 R16', 'Сезон' => 'Зима'],
                'compat' => ['*'],
            ],
            [
                'name' => 'Полироль кузова Sonax',
                'manufacturer' => 'Sonax', 'brand' => 'Sonax', 'category' => 'Детейлинг', 'type' => 'Полироль',
                'description' => 'Абразивная полироль для восстановления блеска лакокрасочного покрытия.',
                'retail_price' => 1400, 'qty' => 6,
                'characteristics' => ['Объём' => '500 мл', 'Абразивность' => 'Средняя'],
                'compat' => ['*'],
            ],
            [
                'name' => 'Микрофибра 3 шт',
                'manufacturer' => 'Grass', 'brand' => 'Grass', 'category' => 'Детейлинг', 'type' => 'Салфетки',
                'description' => 'Набор мягких микрофибровых салфеток для сушки и полировки кузова.',
                'retail_price' => 450, 'qty' => 30,
                'characteristics' => ['Количество' => '3 шт.', 'Размер' => '40×40 см'],
                'compat' => ['*'],
            ],
            [
                'name' => 'Фильтр топливный Bosch',
                'manufacturer' => 'Bosch', 'brand' => 'Bosch', 'category' => 'Фильтры', 'type' => 'Топливный фильтр',
                'description' => 'Топливный фильтр тонкой очистки. Защищает форсунки и топливный насос.',
                'retail_price' => 1200, 'qty' => 7,
                'characteristics' => ['Давление' => '4 бар', 'Тип' => 'Линейный'],
                'compat' => ['Ford|Focus', 'Renault|Logan', 'Lada|Granta'],
            ],
            [
                'name' => 'Лампа H7 Osram',
                'manufacturer' => 'Osram', 'brand' => 'Osram', 'category' => 'Электрика', 'type' => 'Лампа',
                'description' => 'Галогенная лампа головного света H7, 55 Вт.',
                'retail_price' => 850, 'qty' => 25,
                'characteristics' => ['Цоколь' => 'H7', 'Мощность' => '55 Вт'],
                'compat' => ['*'],
            ],
            [
                'name' => 'Колодки задние Brembo',
                'manufacturer' => 'Brembo', 'brand' => 'Brembo', 'category' => 'Тормоза', 'type' => 'Тормозные колодки',
                'description' => 'Задние тормозные колодки с низким уровнем пылеобразования.',
                'retail_price' => 3600, 'qty' => 5,
                'characteristics' => ['Ось' => 'Задняя', 'Количество в комплекте' => '4 шт.'],
                'compat' => ['Toyota|Camry', 'BMW|3 Series', 'Mercedes-Benz|C-Class', 'Kia|Sportage'],
            ],
            [
                'name' => 'Комплект сцепления LUK',
                'manufacturer' => 'LUK', 'brand' => 'LUK', 'category' => 'Трансмиссия', 'type' => 'Сцепление',
                'description' => 'Комплект сцепления: диск, корзина и выжимной подшипник.',
                'retail_price' => 12500, 'qty' => 2,
                'characteristics' => ['Диаметр' => '220 мм', 'Состав' => '3 элемента'],
                'compat' => ['Volkswagen|Polo', 'Skoda|Octavia', 'Ford|Focus'],
            ],
        ];
    }
}
