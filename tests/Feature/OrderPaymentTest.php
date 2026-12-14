<?php

namespace Tests\Feature;

use App\Models\Car;
use App\Models\Order;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Volt\Volt;
use Tests\TestCase;

class OrderPaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_can_accept_cash_payment_with_custom_modal(): void
    {
        $this->seed(RoleSeeder::class);

        $manager = User::factory()->create(['name' => 'Иван', 'surname' => 'Менеджеров']);
        $manager->assignRole('employee');
        $manager->update(['staff_role' => 'manager', 'position' => 'менеджер']);

        $client = User::factory()->create();
        $client->assignRole('client');

        $car = Car::create([
            'user_id' => $client->id, 'brand' => 'Toyota', 'model' => 'Camry',
            'year' => 2020, 'vin' => 'TESTVIN0000000010', 'license_plate' => 'А010АА 64',
        ]);

        $order = Order::create([
            'user_id' => $client->id,
            'car_id' => $car->id,
            'employee_id' => $manager->id,
            'ordered_at' => now(),
            'deadline' => now()->addHour(),
            'status' => Order::STATUS_READY,
            'subtotal_amount' => 1000,
            'total_amount' => 1000,
        ]);

        $this->actingAs($manager);

        Volt::test('order-detail', ['id' => $order->id])
            ->call('askPayment', 'cash')
            ->assertSet('showPaymentModal', true)
            ->call('confirmPaymentModal')
            ->assertSet('showPaymentModal', false)
            ->assertSee('Заказ полностью оплачен')
            ->assertDontSee('Принять наличные')
            ->call('askPayment', 'cash')
            ->assertSet('showPaymentModal', false);

        $this->assertDatabaseHas('payments', [
            'order_id' => $order->id,
            'amount' => 1000,
            'method' => 'cash',
        ]);

        $order->refresh();
        $this->assertSame(Order::STATUS_COMPLETED, $order->status);
        $this->assertNotNull($order->paid_at);
    }

    public function test_cancelled_order_cannot_be_paid(): void
    {
        $this->seed(RoleSeeder::class);

        $manager = User::factory()->create();
        $manager->assignRole('employee');
        $manager->update(['staff_role' => 'manager', 'position' => 'менеджер']);

        $client = User::factory()->create();
        $client->assignRole('client');

        $car = Car::create([
            'user_id' => $client->id, 'brand' => 'Lada', 'model' => 'Vesta',
            'year' => 2023, 'vin' => 'TESTVIN0000000011', 'license_plate' => 'В011ВВ 64',
        ]);

        $order = Order::create([
            'user_id' => $client->id,
            'car_id' => $car->id,
            'employee_id' => $manager->id,
            'ordered_at' => now()->subDay(),
            'deadline' => now()->subDay()->addHour(),
            'status' => Order::STATUS_CANCELLED,
            'subtotal_amount' => 800,
            'total_amount' => 800,
        ]);

        $this->actingAs($manager);

        Volt::test('order-detail', ['id' => $order->id])
            ->call('askPayment', 'cash')
            ->assertSet('showPaymentModal', false);

        $this->assertDatabaseCount('payments', 0);
    }
}
