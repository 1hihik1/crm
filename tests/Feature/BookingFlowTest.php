<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Car;
use App\Models\CarModel;
use App\Models\Order;
use App\Models\Part;
use App\Models\Room;
use App\Models\Service;
use App\Models\User;
use App\Models\Workplace;
use App\Services\BookingScheduler;
use Carbon\Carbon;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Volt\Volt;
use Tests\TestCase;

class BookingFlowTest extends TestCase
{
    use RefreshDatabase;

    protected Branch $branch;
    protected Service $service;
    protected User $mechanic;
    protected User $client;
    protected User $admin;
    protected Car $car;
    protected Workplace $workplace;
    protected Part $part;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);

        $this->branch = Branch::create([
            'name' => 'Центральный', 'address' => 'ул. Центральная, 6', 'city' => 'Саратов',
            'opens_at' => '09:00', 'closes_at' => '20:00', 'is_active' => true,
        ]);

        $room = Room::create(['branch_id' => $this->branch->id, 'name' => 'Основной цех']);
        $this->workplace = Workplace::create(['room_id' => $room->id, 'name' => 'Бокс №1']);

        $this->service = Service::create([
            'name' => 'Замена масла', 'price' => 2000, 'category' => 'oil',
            'duration_minutes' => 60, 'buffer_minutes' => 20,
        ]);

        $part = Part::create(['name' => 'Масляный фильтр', 'retail_price' => 500, 'category' => 'Фильтры']);
        $this->part = $part;
        $this->service->parts()->attach($part->id, ['quantity' => 1, 'is_required' => true]);

        $carModel = CarModel::create(['brand' => 'Toyota', 'model' => 'Camry', 'year' => 2020]);
        $part->compatibleModels()->attach($carModel->id);

        $this->mechanic = User::factory()->create(['name' => 'Механик', 'surname' => 'Петров']);
        $this->mechanic->assignRole('employee');
        $this->mechanic->update(['branch_id' => $this->branch->id, 'staff_role' => 'mechanic', 'position' => 'механик']);
        $this->mechanic->mechanicServices()->attach($this->service->id);

        $this->client = User::factory()->create(['name' => 'Клиент', 'surname' => 'Иванов']);
        $this->client->assignRole('client');

        $this->admin = User::factory()->create(['name' => 'Админ', 'surname' => 'Гослинг']);
        $this->admin->assignRole('admin');

        $this->car = Car::create([
            'user_id' => $this->client->id, 'brand' => 'Toyota', 'model' => 'Camry',
            'year' => 2020, 'vin' => 'TESTVIN0000000001', 'license_plate' => 'А001АА 64',
        ]);
    }

    public function test_client_can_book_a_free_slot(): void
    {
        $date = Carbon::today()->addDay();
        $slots = app(BookingScheduler::class)->slotsFor($this->mechanic, $date, 60, 20);
        $this->assertNotEmpty($slots);
        $slot = $slots[0];

        $this->actingAs($this->client);

        Volt::test('booking-wizard')
            ->call('selectService', $this->service->id)
            ->call('selectBranch', $this->branch->id)
            ->call('selectMechanic', $this->mechanic->id)
            ->call('selectDate', $date->toDateString())
            ->call('selectSlot', $slot['start'], $slot['workplace_id'])
            ->set('car_id', $this->car->id)
            ->set('payment_method', 'cash')
            ->call('createBooking')
            ->assertHasNoErrors()
            ->assertSet('step', 5);

        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseHas('orders', ['employee_id' => $this->mechanic->id, 'user_id' => $this->client->id]);
        $this->assertSame(2500.0, (float) Order::first()->total_amount);
        $this->assertSame(1, $this->admin->notifications()->count());
        $this->assertSame(1, $this->mechanic->notifications()->count());
    }

    public function test_own_part_is_not_charged(): void
    {
        $date = Carbon::today()->addDay();
        $slot = app(BookingScheduler::class)->slotsFor($this->mechanic, $date, 60, 20)[0];

        $this->actingAs($this->client);

        Volt::test('booking-wizard')
            ->call('selectService', $this->service->id)
            ->call('selectBranch', $this->branch->id)
            ->call('selectMechanic', $this->mechanic->id)
            ->call('selectDate', $date->toDateString())
            ->call('selectSlot', $slot['start'], $slot['workplace_id'])
            ->set('car_id', $this->car->id)
            ->call('toggleOwnPart', $this->part->id)
            ->call('createBooking')
            ->assertHasNoErrors();

        $order = Order::first();
        $this->assertSame(2000.0, (float) $order->total_amount);
        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'part_id' => $this->part->id,
            'is_client_supplied' => true,
            'price' => 0,
        ]);
    }

    public function test_slots_are_rendered_after_choosing_master(): void
    {
        $this->actingAs($this->client);

        $component = Volt::test('booking-wizard')
            ->call('selectService', $this->service->id)
            ->call('nextStep')
            ->call('selectBranch', $this->branch->id)
            ->call('selectMechanic', $this->mechanic->id)
            ->call('nextStep');

        $date = $component->get('date');
        $this->assertNotNull($date);

        $slot = app(BookingScheduler::class)->slotsFor($this->mechanic, Carbon::parse($date), 60, 20)[0];
        $component->assertSee($slot['time']);
    }

    public function test_missing_car_shows_russian_validation_message(): void
    {
        $date = Carbon::today()->addDay();
        $slot = app(BookingScheduler::class)->slotsFor($this->mechanic, $date, 60, 20)[0];

        $this->actingAs($this->client);

        Volt::test('booking-wizard')
            ->call('selectService', $this->service->id)
            ->call('selectBranch', $this->branch->id)
            ->call('selectMechanic', $this->mechanic->id)
            ->call('selectDate', $date->toDateString())
            ->call('selectSlot', $slot['start'], $slot['workplace_id'])
            ->set('car_id', null)
            ->call('createBooking')
            ->assertHasErrors(['car_id' => 'Выберите машину, на которую оформляется заказ.']);
    }

    public function test_same_master_and_time_cannot_be_booked_twice(): void
    {
        $date = Carbon::today()->addDay();
        $slot = app(BookingScheduler::class)->slotsFor($this->mechanic, $date, 60, 20)[0];

        $secondClient = User::factory()->create(['name' => 'Второй', 'surname' => 'Клиент']);
        $secondClient->assignRole('client');
        $secondCar = Car::create([
            'user_id' => $secondClient->id, 'brand' => 'Toyota', 'model' => 'Camry',
            'year' => 2021, 'vin' => 'TESTVIN0000000002', 'license_plate' => 'А002АА 64',
        ]);

        $this->actingAs($this->client);
        Volt::test('booking-wizard')
            ->call('selectService', $this->service->id)
            ->call('selectBranch', $this->branch->id)
            ->call('selectMechanic', $this->mechanic->id)
            ->call('selectDate', $date->toDateString())
            ->call('selectSlot', $slot['start'], $slot['workplace_id'])
            ->set('car_id', $this->car->id)
            ->call('createBooking')
            ->assertHasNoErrors();

        $this->actingAs($secondClient);
        Volt::test('booking-wizard')
            ->call('selectService', $this->service->id)
            ->call('selectBranch', $this->branch->id)
            ->call('selectMechanic', $this->mechanic->id)
            ->call('selectDate', $date->toDateString())
            ->call('selectSlot', $slot['start'], $slot['workplace_id'])
            ->set('car_id', $secondCar->id)
            ->call('createBooking')
            ->assertHasErrors(['slot']);

        $this->assertDatabaseCount('orders', 1);
    }

    public function test_buffer_between_bookings_is_respected(): void
    {
        $date = Carbon::today()->addDay();
        $start = Carbon::parse($date->toDateString().' 10:00');

        \App\Models\Order::create([
            'user_id' => $this->client->id,
            'car_id' => $this->car->id,
            'workplace_id' => $this->workplace->id,
            'employee_id' => $this->mechanic->id,
            'branch_id' => $this->branch->id,
            'ordered_at' => $start,
            'deadline' => $start->copy()->addHour(),
            'status' => 'new',
            'buffer_minutes' => 20,
            'total_amount' => 0,
        ]);

        $times = array_column(app(BookingScheduler::class)->slotsFor($this->mechanic, $date, 60, 20), 'time');

        $this->assertNotContains('10:00', $times);
        $this->assertNotContains('11:00', $times);
        $this->assertContains('11:30', $times);
    }
}
