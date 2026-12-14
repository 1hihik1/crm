<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Room;
use App\Models\StorageLocation;
use App\Models\Supplier;
use App\Models\Workplace;
use Illuminate\Database\Seeder;

class InfrastructureSeeder extends Seeder
{
    public function run(): void
    {
        $branches = Branch::orderBy('id')->get();

        foreach ($branches as $index => $branch) {
            $warehouse = $this->roomFor($branch, 'Склад запчастей', 'Зона хранения');
            $workshop = $this->roomFor($branch, 'Основной цех', 'Ремонтная зона');
            $this->roomFor($branch, 'Офис', 'Приём клиентов');

            StorageLocation::firstOrCreate(
                ['room_id' => $warehouse->id, 'name' => 'Основная зона'],
                ['rack' => 'A', 'shelf' => '1', 'cell' => '1']
            );

            $boxes = $index === 2 ? ['Бокс №1', 'Бокс №2'] : ['Бокс №1', 'Бокс №2', 'Бокс №3'];
            foreach ($boxes as $box) {
                Workplace::firstOrCreate(['room_id' => $workshop->id, 'name' => $box]);
            }
        }

        $suppliers = [
            ['name' => 'ООО «АвтоДеталь»', 'address' => 'г. Саратов, ул. Московская, 88', 'phone' => '+7 (8452) 000-00-01'],
            ['name' => 'ИП Иванов', 'address' => 'г. Энгельс, ул. Тельмана, 12', 'phone' => '+7 (8453) 000-00-02'],
            ['name' => 'ООО «Запчасти Поволжья»', 'address' => 'г. Саратов, пр-т 50 лет Октября, 110', 'phone' => '+7 (8452) 111-22-33'],
            ['name' => 'ООО «Титан-Авто»', 'address' => 'г. Саратов, ул. Астраханская, 43', 'phone' => '+7 (8452) 444-55-66'],
            ['name' => 'ООО «ЕвроКомплект»', 'address' => 'г. Саратов, ул. Большая Горная, 27', 'phone' => '+7 (8452) 777-88-99'],
        ];

        foreach ($suppliers as $supplier) {
            Supplier::updateOrCreate(['name' => $supplier['name']], $supplier);
        }
    }

    protected function roomFor(Branch $branch, string $name, string $purpose): Room
    {
        $room = Room::where('name', $name)->where('branch_id', $branch->id)->first();

        if ($room) {
            return $room;
        }

        $orphan = Room::where('name', $name)->whereNull('branch_id')->first();
        if ($orphan) {
            $orphan->update(['branch_id' => $branch->id]);
            return $orphan;
        }

        return Room::create([
            'branch_id' => $branch->id,
            'name' => $name,
            'address' => $branch->address,
            'purpose' => $purpose,
        ]);
    }
}
