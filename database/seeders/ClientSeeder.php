<?php

namespace Database\Seeders;

use App\Models\Car;
use App\Models\User;
use Illuminate\Database\Seeder;

class ClientSeeder extends Seeder
{
    public function run(): void
    {
        $clients = [
            [
                'email' => 'client1@mail.ru', 'surname' => 'Васильев', 'name' => 'Василий', 'patronymic' => 'Иванович',
                'phone' => '+7 (987) 111-11-11', 'discount' => 5, 'balance' => 25000,
                'cars' => [
                    ['brand' => 'Toyota', 'model' => 'Camry', 'year' => 2020, 'license_plate' => 'А326АА 64'],
                    ['brand' => 'BMW', 'model' => 'X5', 'year' => 2022, 'license_plate' => 'В971ВВ 64'],
                ],
            ],
            [
                'email' => 'client2@mail.ru', 'surname' => 'Петров', 'name' => 'Пётр', 'patronymic' => 'Сергеевич',
                'phone' => '+7 (987) 222-22-22', 'discount' => 5, 'balance' => 25000,
                'cars' => [
                    ['brand' => 'Toyota', 'model' => 'Camry', 'year' => 2020, 'license_plate' => 'А544АА 64'],
                    ['brand' => 'BMW', 'model' => 'X5', 'year' => 2022, 'license_plate' => 'В482ВВ 64'],
                ],
            ],
            [
                'email' => 'client3@mail.ru', 'surname' => 'Дмитриев', 'name' => 'Дмитрий', 'patronymic' => 'Андреевич',
                'phone' => '+7 (987) 333-33-33', 'discount' => 5, 'balance' => 25000,
                'cars' => [
                    ['brand' => 'Toyota', 'model' => 'Camry', 'year' => 2020, 'license_plate' => 'А315АА 64'],
                    ['brand' => 'BMW', 'model' => 'X5', 'year' => 2022, 'license_plate' => 'В536ВВ 64'],
                ],
            ],
            [
                'email' => 'smirnova@mail.ru', 'surname' => 'Смирнова', 'name' => 'Анна', 'patronymic' => 'Олеговна',
                'phone' => '+7 (987) 444-44-44', 'discount' => 0, 'balance' => 8000,
                'cars' => [
                    ['brand' => 'Kia', 'model' => 'Rio', 'year' => 2018, 'license_plate' => 'А222АА 64'],
                ],
            ],
            [
                'email' => 'pavel@mail.ru', 'surname' => 'Кузнецов', 'name' => 'Павел', 'patronymic' => 'Андреевич',
                'phone' => '+7 (987) 555-55-55', 'discount' => 3, 'balance' => 12000,
                'cars' => [
                    ['brand' => 'Lada', 'model' => 'Granta', 'year' => 2019, 'license_plate' => 'В333ВВ 64'],
                    ['brand' => 'Renault', 'model' => 'Logan', 'year' => 2014, 'license_plate' => 'Е777ЕЕ 164'],
                ],
            ],
            [
                'email' => 'maria@mail.ru', 'surname' => 'Иванова', 'name' => 'Мария', 'patronymic' => 'Викторовна',
                'phone' => '+7 (987) 666-66-66', 'discount' => 2, 'balance' => 6000,
                'cars' => [
                    ['brand' => 'Hyundai', 'model' => 'Solaris', 'year' => 2017, 'license_plate' => 'К555КК 64'],
                ],
            ],
            [
                'email' => 'nikita@mail.ru', 'surname' => 'Соколов', 'name' => 'Никита', 'patronymic' => 'Павлович',
                'phone' => '+7 (987) 777-77-77', 'discount' => 0, 'balance' => 4000,
                'cars' => [
                    ['brand' => 'Volkswagen', 'model' => 'Polo', 'year' => 2016, 'license_plate' => 'М888ММ 64'],
                ],
            ],
        ];

        foreach ($clients as $data) {
            $cars = $data['cars'];
            $balance = $data['balance'];
            unset($data['cars'], $data['balance']);

            $client = User::firstOrNew(['email' => $data['email']]);
            $client->fill($data);
            if (! $client->exists) {
                $client->password = 'password';
            }
            $client->save();
            $client->syncRoles(['client']);

            if ($client->getBalance() <= 0 && $balance > 0) {
                $client->depositAmount((float) $balance);
            }

            foreach ($cars as $car) {
                Car::firstOrCreate(
                    [
                        'user_id' => $client->id,
                        'brand' => $car['brand'],
                        'model' => $car['model'],
                    ],
                    [
                        'year' => $car['year'],
                        'vin' => $this->vinFor($client->email, $car['brand'], $car['model']),
                        'license_plate' => $car['license_plate'],
                    ]
                );
            }
        }
    }

    protected function vinFor(string $email, string $brand, string $model): string
    {
        return 'XSEED'.strtoupper(substr(md5($email.$brand.$model), 0, 12));
    }
}
