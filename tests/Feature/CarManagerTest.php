<?php

namespace Tests\Feature;

use App\Models\Car;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Volt\Volt;
use Tests\TestCase;

class CarManagerTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_can_update_car_with_valid_plate(): void
    {
        $this->seed(RoleSeeder::class);

        $client = User::factory()->create();
        $client->assignRole('client');

        $car = Car::create([
            'user_id' => $client->id, 'brand' => 'Toyota', 'model' => 'Camry',
            'year' => 2020, 'vin' => 'TESTVIN0000000030', 'license_plate' => 'А326АА 64',
        ]);

        $this->actingAs($client);

        Volt::test('car-manager')
            ->call('edit', $car->id)
            ->set('license_plate', 'А326АА')
            ->call('store')
            ->assertHasNoErrors();

        $this->assertSame('А326АА 64', $car->fresh()->license_plate);
    }

    public function test_manager_cannot_manage_cars(): void
    {
        $this->seed(RoleSeeder::class);

        $manager = User::factory()->create();
        $manager->assignRole('employee');
        $manager->update(['staff_role' => 'manager', 'position' => 'менеджер']);

        $this->actingAs($manager);

        Volt::test('car-manager')
            ->set('user_id', $manager->id)
            ->set('brand', 'Lada')
            ->set('model', 'Vesta')
            ->set('year', '2023')
            ->set('vin', 'TESTVIN0000000031')
            ->call('store')
            ->assertForbidden();
    }
}
