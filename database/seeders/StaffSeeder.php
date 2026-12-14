<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Seeder;

class StaffSeeder extends Seeder
{
    public function run(): void
    {
        $branches = Branch::all()->keyBy('name');
        $services = Service::all()->keyBy('name');

        $admin = $this->upsertUser([
            'email' => 'admin@mail.ru',
            'surname' => 'Гослинг',
            'name' => 'Админ',
            'patronymic' => 'Админович',
            'phone' => '+7 (987) 000-00-01',
            'position' => 'администратор',
            'branch_id' => $branches->get('Ленинский')?->id,
        ]);
        $admin->syncRoles(['admin']);

        $managers = [
            ['email' => 'manager@mail.ru', 'surname' => 'Иванов', 'name' => 'Иван', 'patronymic' => 'Петрович', 'branch' => 'Ленинский'],
            ['email' => 'manager.volga@mail.ru', 'surname' => 'Семёнова', 'name' => 'Ольга', 'patronymic' => 'Игоревна', 'branch' => 'Волжский'],
            ['email' => 'manager.kirov@mail.ru', 'surname' => 'Григорьев', 'name' => 'Максим', 'patronymic' => 'Олегович', 'branch' => 'Кировский'],
        ];

        foreach ($managers as $index => $data) {
            $manager = $this->upsertUser([
                'email' => $data['email'],
                'surname' => $data['surname'],
                'name' => $data['name'],
                'patronymic' => $data['patronymic'],
                'phone' => '+7 (987) 050-00-'.str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT),
                'position' => 'менеджер',
                'staff_role' => User::STAFF_MANAGER,
                'branch_id' => $branches->get($data['branch'])?->id,
            ]);
            $manager->syncRoles(['employee']);
        }

        $mechanics = [
            // Ленинский
            ['email' => 'petr@mail.ru', 'surname' => 'Петров', 'name' => 'Пётр', 'patronymic' => 'Ильич', 'branch' => 'Ленинский', 'services' => ['Шиномонтаж (4 колеса)', 'Балансировка колёс', 'Развал-схождение']],
            ['email' => 'sidor@mail.ru', 'surname' => 'Сидоров', 'name' => 'Сидор', 'patronymic' => 'Артёмович', 'branch' => 'Ленинский', 'services' => ['Замена масла и фильтра', 'Замена салонного фильтра', 'Замена воздушного фильтра', 'Замена ремня ГРМ']],
            ['email' => 'fedor@mail.ru', 'surname' => 'Фёдоров', 'name' => 'Фёдор', 'patronymic' => 'Сергеевич', 'branch' => 'Ленинский', 'services' => ['Детейлинг-мойка кузова', 'Полировка кузова', 'Химчистка салона', 'Замена тормозных колодок (перед)']],
            ['email' => 'lebedev@mail.ru', 'surname' => 'Лебедев', 'name' => 'Арсений', 'patronymic' => 'Павлович', 'branch' => 'Ленинский', 'services' => ['Компьютерная диагностика', 'Замена свечей зажигания', 'Замена топливного фильтра']],
            ['email' => 'mikhailov@mail.ru', 'surname' => 'Михайлов', 'name' => 'Егор', 'patronymic' => 'Денисович', 'branch' => 'Ленинский', 'services' => ['Замена тормозной жидкости', 'Замена сцепления', 'Замена лампочки']],

            // Волжский
            ['email' => 'artem@mail.ru', 'surname' => 'Кузнецов', 'name' => 'Артём', 'patronymic' => 'Викторович', 'branch' => 'Волжский', 'services' => ['Шиномонтаж (4 колеса)', 'Балансировка колёс', 'Замена тормозных колодок (перед)', 'Замена тормозной жидкости']],
            ['email' => 'oleg@mail.ru', 'surname' => 'Смирнов', 'name' => 'Олег', 'patronymic' => 'Дмитриевич', 'branch' => 'Волжский', 'services' => ['Компьютерная диагностика', 'Замена свечей зажигания', 'Замена ремня ГРМ', 'Развал-схождение']],
            ['email' => 'pavlov@mail.ru', 'surname' => 'Павлов', 'name' => 'Кирилл', 'patronymic' => 'Андреевич', 'branch' => 'Волжский', 'services' => ['Замена масла и фильтра', 'Замена салонного фильтра', 'Замена воздушного фильтра']],
            ['email' => 'romanov@mail.ru', 'surname' => 'Романов', 'name' => 'Илья', 'patronymic' => 'Сергеевич', 'branch' => 'Волжский', 'services' => ['Детейлинг-мойка кузова', 'Полировка кузова', 'Химчистка салона']],
            ['email' => 'belova@mail.ru', 'surname' => 'Белова', 'name' => 'Дарья', 'patronymic' => 'Максимовна', 'branch' => 'Волжский', 'services' => ['Замена топливного фильтра', 'Замена лампочки', 'Замена сцепления']],

            // Кировский
            ['email' => 'denis@mail.ru', 'surname' => 'Морозов', 'name' => 'Денис', 'patronymic' => 'Андреевич', 'branch' => 'Кировский', 'services' => ['Детейлинг-мойка кузова', 'Полировка кузова', 'Химчистка салона', 'Замена масла и фильтра']],
            ['email' => 'igor@mail.ru', 'surname' => 'Волков', 'name' => 'Игорь', 'patronymic' => 'Николаевич', 'branch' => 'Кировский', 'services' => ['Шиномонтаж (4 колеса)', 'Балансировка колёс', 'Компьютерная диагностика', 'Замена топливного фильтра']],
            ['email' => 'zakharov@mail.ru', 'surname' => 'Захаров', 'name' => 'Никита', 'patronymic' => 'Юрьевич', 'branch' => 'Кировский', 'services' => ['Замена тормозных колодок (перед)', 'Замена тормозной жидкости', 'Развал-схождение']],
            ['email' => 'kiseleva@mail.ru', 'surname' => 'Киселёва', 'name' => 'Полина', 'patronymic' => 'Викторовна', 'branch' => 'Кировский', 'services' => ['Замена салонного фильтра', 'Замена воздушного фильтра', 'Замена свечей зажигания']],
            ['email' => 'orlov@mail.ru', 'surname' => 'Орлов', 'name' => 'Степан', 'patronymic' => 'Алексеевич', 'branch' => 'Кировский', 'services' => ['Замена ремня ГРМ', 'Замена сцепления', 'Замена лампочки']],
        ];

        foreach ($mechanics as $index => $data) {
            $user = $this->upsertUser([
                'email' => $data['email'],
                'surname' => $data['surname'],
                'name' => $data['name'],
                'patronymic' => $data['patronymic'],
                'phone' => '+7 (987) 100-00-'.str_pad((string) ($index + 10), 2, '0', STR_PAD_LEFT),
                'position' => 'механик',
                'staff_role' => User::STAFF_MECHANIC,
                'branch_id' => $branches->get($data['branch'])?->id,
            ]);
            $user->syncRoles(['employee']);

            $serviceIds = collect($data['services'])
                ->map(fn (string $name) => $services->get($name)?->id)
                ->filter()
                ->values()
                ->all();
            $user->mechanicServices()->sync($serviceIds);
        }

        // Гарантируем, что каждая услуга доступна хотя бы у одного мастера в каждом филиале.
        foreach ($branches as $branch) {
            $branchMechanics = User::query()
                ->where('branch_id', $branch->id)
                ->where(fn ($q) => $q->where('staff_role', User::STAFF_MECHANIC)->orWhere('position', 'like', '%механ%'))
                ->orderBy('id')
                ->get();

            if ($branchMechanics->isEmpty()) {
                continue;
            }

            $coverage = [];
            foreach ($branchMechanics as $mechanic) {
                $coverage[$mechanic->id] = $mechanic->mechanicServices()->pluck('services.id')->all();
            }

            $round = 0;
            foreach ($services as $service) {
                $covered = collect($coverage)->contains(fn (array $ids) => in_array($service->id, $ids, true));
                if ($covered) {
                    continue;
                }

                $mechanic = $branchMechanics[$round % $branchMechanics->count()];
                $mechanic->mechanicServices()->syncWithoutDetaching([$service->id]);
                $coverage[$mechanic->id][] = $service->id;
                $round++;
            }
        }
    }

    protected function upsertUser(array $data): User
    {
        $user = User::firstOrNew(['email' => $data['email']]);
        $user->fill($data);

        if (! $user->exists) {
            $user->password = 'password';
        }

        $user->save();

        return $user;
    }
}
