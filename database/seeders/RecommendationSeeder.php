<?php

namespace Database\Seeders;

use App\Models\Car;
use App\Models\Recommendation;
use App\Models\User;
use App\Notifications\RecommendationAdded;
use Illuminate\Database\Seeder;

class RecommendationSeeder extends Seeder
{
    public function run(): void
    {
        $author = User::where('staff_role', User::STAFF_MECHANIC)->orderBy('id')->first();
        if (! $author) {
            return;
        }

        $items = [
            [
                'email' => 'client1@mail.ru', 'brand' => 'Toyota', 'category' => 'oil',
                'title' => 'Замена масла через 10 000 км',
                'body' => "Масло и фильтр заменены. Следующую замену рекомендуем сделать через 10 000 км или 12 месяцев.\nПроверяйте уровень масла раз в месяц на холодном двигателе.",
            ],
            [
                'email' => 'smirnova@mail.ru', 'brand' => 'Kia', 'category' => 'tires',
                'title' => 'Проверить давление в шинах',
                'body' => "Давление в передних шинах было ниже нормы. Доведите до 2.2 бар и проверяйте раз в две недели.\nПеред сезонной сменой шин запишитесь на балансировку.",
            ],
            [
                'email' => 'pavel@mail.ru', 'brand' => 'Lada', 'category' => 'brakes',
                'title' => 'Тормозные колодки изношены на 70%',
                'body' => "Передние колодки близки к замене. Планируйте визит в течение 2–3 тысяч километров.\nПри появлении скрипа или вибрации приезжайте раньше.",
            ],
            [
                'email' => 'maria@mail.ru', 'brand' => 'Hyundai', 'category' => 'check',
                'title' => 'Контроль сход-развала',
                'body' => "После замены покрышки рекомендуем проверить углы установки колёс, чтобы избежать неравномерного износа шин.",
            ],
        ];

        foreach ($items as $item) {
            $car = Car::where('brand', $item['brand'])
                ->whereHas('owner', fn ($q) => $q->where('email', $item['email']))
                ->first();

            if (! $car) {
                continue;
            }

            $recommendation = Recommendation::firstOrCreate(
                ['car_id' => $car->id, 'title' => $item['title']],
                [
                    'user_id' => $author->id,
                    'category' => $item['category'],
                    'body' => $item['body'],
                ]
            );

            if ($recommendation->wasRecentlyCreated && $car->owner) {
                $car->owner->notify(new RecommendationAdded($recommendation));
            }
        }
    }
}
