<?php

namespace Database\Seeders;

use App\Models\Car;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PromoCode;
use App\Models\Service;
use App\Models\User;
use App\Services\BookingScheduler;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class BookingDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (Order::where('status', Order::STATUS_NEW)->where('ordered_at', '>', now())->exists()) {
            return;
        }

        $scheduler = app(BookingScheduler::class);

        $demos = [
            [
                'client' => 'smirnova@mail.ru', 'service' => 'Шиномонтаж (4 колеса)', 'mechanic' => 'artem@mail.ru',
                'days' => 1, 'hour' => 10, 'complaint' => 'Замена зимних шин на летние, проверить давление.',
                'payment' => 'cash', 'own_parts' => false, 'promo' => 'TIRE20',
            ],
            [
                'client' => 'pavel@mail.ru', 'service' => 'Замена масла и фильтра', 'mechanic' => 'sidor@mail.ru',
                'days' => 1, 'hour' => 15, 'complaint' => 'Плановое ТО, масло своё.',
                'payment' => 'online', 'own_parts' => true, 'promo' => 'OIL10',
            ],
            [
                'client' => 'maria@mail.ru', 'service' => 'Детейлинг-мойка кузова', 'mechanic' => 'denis@mail.ru',
                'days' => 2, 'hour' => 12, 'complaint' => 'Мойка и обработка кузова перед поездкой.',
                'payment' => 'cash', 'own_parts' => false, 'promo' => 'DETAIL15',
            ],
            [
                'client' => 'client3@mail.ru', 'service' => 'Замена тормозных колодок (перед)', 'mechanic' => 'artem@mail.ru',
                'days' => 3, 'hour' => 11, 'complaint' => 'Скрип при торможении, вибрация руля.',
                'payment' => 'cash', 'own_parts' => false, 'promo' => 'BRAKE1000',
            ],
        ];

        foreach ($demos as $demo) {
            $client = User::where('email', $demo['client'])->first();
            $mechanic = User::where('email', $demo['mechanic'])->first();
            $service = Service::where('name', $demo['service'])->first();
            $car = $client?->cars()->first();

            if (! $client || ! $mechanic || ! $service || ! $car) {
                continue;
            }

            $slot = $this->findSlot($scheduler, $mechanic, $service, Carbon::today()->addDays($demo['days']), $demo['hour']);

            if (! $slot) {
                continue;
            }

            $start = Carbon::parse($slot['start']);
            $end = $start->copy()->addMinutes((int) $service->duration_minutes);

            $promo = PromoCode::where('code', $demo['promo'])
                ->whereHas('users', fn ($q) => $q->whereKey($client->id))
                ->first();
            if ($promo && ! $promo->appliesToCategory($service->category)) {
                $promo = null;
            }

            $order = Order::create([
                'user_id' => $client->id,
                'car_id' => $car->id,
                'workplace_id' => $slot['workplace_id'],
                'employee_id' => $mechanic->id,
                'branch_id' => $mechanic->branch_id,
                'ordered_at' => $start,
                'deadline' => $end,
                'status' => Order::STATUS_NEW,
                'complaint' => $demo['complaint'],
                'payment_method' => $demo['payment'],
                'promo_code_id' => $promo?->id,
                'buffer_minutes' => (int) $service->buffer_minutes,
            ]);

            OrderItem::create([
                'order_id' => $order->id,
                'type' => 'service',
                'service_id' => $service->id,
                'employee_id' => $mechanic->id,
                'quantity' => 1,
                'price' => $service->price,
            ]);

            foreach ($service->parts as $part) {
                if (! $part->isCompatibleWith($car)) {
                    continue;
                }

                $own = (bool) $demo['own_parts'];

                OrderItem::create([
                    'order_id' => $order->id,
                    'type' => 'part',
                    'part_id' => $part->id,
                    'quantity' => (int) $part->pivot->quantity,
                    'price' => $own ? 0 : $part->retail_price,
                    'is_client_supplied' => $own,
                ]);
            }

            $order->load('items', 'client');
            $order->recalculateTotals();
        }
    }

    protected function findSlot(BookingScheduler $scheduler, User $mechanic, Service $service, Carbon $date, int $hour): ?array
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $slots = $scheduler->slotsFor($mechanic, $date, (int) $service->duration_minutes, (int) $service->buffer_minutes);
            $slot = collect($slots)->first(fn ($s) => (int) substr($s['time'], 0, 2) >= $hour);

            if ($slot) {
                return $slot;
            }

            $date = $date->copy()->addDay();
        }

        return null;
    }
}
