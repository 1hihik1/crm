<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Car;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Room;
use App\Models\Service;
use App\Models\User;
use App\Models\Workplace;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Volt\Volt;
use Tests\TestCase;

class OrderExtensionTest extends TestCase
{
    use RefreshDatabase;

    protected Order $order;
    protected Service $secondService;
    protected User $manager;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);

        $this->manager = User::factory()->create();
        $this->manager->assignRole('employee');
        $this->manager->update(['staff_role' => 'manager', 'position' => 'менеджер']);

        $master = User::factory()->create(['name' => 'Мастер']);
        $master->assignRole('employee');
        $master->update(['staff_role' => 'mechanic', 'position' => 'механик']);

        $client = User::factory()->create();
        $client->assignRole('client');

        $branch = Branch::create(['name' => 'Ленинский', 'address' => 'ул. Центральная, 6', 'city' => 'Саратов']);
        $room = Room::create(['branch_id' => $branch->id, 'name' => 'Цех']);
        $workplace = Workplace::create(['room_id' => $room->id, 'name' => 'Бокс №1']);

        $car = Car::create([
            'user_id' => $client->id, 'brand' => 'Toyota', 'model' => 'Camry',
            'year' => 2020, 'vin' => 'TESTVIN0000000020', 'license_plate' => 'А020АА 64',
        ]);

        $firstService = Service::create([
            'name' => 'Первая услуга', 'price' => 1000, 'duration_minutes' => 60, 'buffer_minutes' => 20,
        ]);
        $this->secondService = Service::create([
            'name' => 'Вторая услуга', 'price' => 500, 'duration_minutes' => 30, 'buffer_minutes' => 20,
        ]);

        $this->order = Order::create([
            'user_id' => $client->id,
            'car_id' => $car->id,
            'workplace_id' => $workplace->id,
            'employee_id' => $master->id,
            'branch_id' => $branch->id,
            'ordered_at' => now()->addDay()->setTime(10, 0),
            'deadline' => now()->addDay()->setTime(11, 0),
            'status' => Order::STATUS_NEW,
            'buffer_minutes' => 20,
            'total_amount' => 1000,
            'subtotal_amount' => 1000,
        ]);

        OrderItem::create([
            'order_id' => $this->order->id,
            'type' => 'service',
            'service_id' => $firstService->id,
            'quantity' => 1,
            'price' => 1000,
        ]);
    }

    public function test_adding_service_extends_deadline(): void
    {
        $this->actingAs($this->manager);

        Volt::test('order-detail', ['id' => $this->order->id])
            ->set('newItemType', 'service')
            ->set('newItemId', $this->secondService->id)
            ->set('newItemQty', 1)
            ->call('addItem')
            ->assertHasNoErrors();

        $this->order->refresh();
        $this->assertSame('11:30', $this->order->deadline->format('H:i'));
        $this->assertSame(1500.0, (float) $this->order->total_amount);
    }

    public function test_adding_service_is_blocked_when_next_booking_would_overlap(): void
    {
        $nextClient = User::factory()->create();
        $nextClient->assignRole('client');

        $nextCar = Car::create([
            'user_id' => $nextClient->id, 'brand' => 'Kia', 'model' => 'Rio',
            'year' => 2019, 'vin' => 'TESTVIN0000000021', 'license_plate' => 'А021АА 64',
        ]);

        Order::create([
            'user_id' => $nextClient->id,
            'car_id' => $nextCar->id,
            'employee_id' => $this->order->employee_id,
            'branch_id' => $this->order->branch_id,
            'ordered_at' => $this->order->ordered_at->copy()->addMinutes(90),
            'deadline' => $this->order->ordered_at->copy()->addMinutes(150),
            'status' => Order::STATUS_NEW,
            'buffer_minutes' => 20,
            'total_amount' => 0,
        ]);

        $this->actingAs($this->manager);

        Volt::test('order-detail', ['id' => $this->order->id])
            ->set('newItemType', 'service')
            ->set('newItemId', $this->secondService->id)
            ->set('newItemQty', 1)
            ->call('addItem')
            ->assertHasErrors(['newItemId']);

        $this->assertSame(1, $this->order->items()->count());
    }
}
