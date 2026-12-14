<?php

namespace Tests\Feature;

use App\Models\Car;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Volt\Volt;
use Tests\TestCase;

class RecommendationTest extends TestCase
{
    use RefreshDatabase;

    public function test_mechanic_recommendation_notifies_car_owner(): void
    {
        $this->seed(RoleSeeder::class);

        $owner = User::factory()->create();
        $owner->assignRole('client');

        $mechanic = User::factory()->create(['name' => 'Иван', 'surname' => 'Механиков']);
        $mechanic->assignRole('employee');
        $mechanic->update(['staff_role' => 'mechanic', 'position' => 'механик']);

        $car = Car::create([
            'user_id' => $owner->id, 'brand' => 'Lada', 'model' => 'Granta',
            'year' => 2019, 'vin' => 'TESTVIN0000000003', 'license_plate' => 'В001ВВ 64',
        ]);

        $this->actingAs($mechanic);

        Volt::test('car-detail', ['id' => $car->id])
            ->set('category', 'oil')
            ->set('title', 'Заменить масло через 10 000 км')
            ->set('body', 'Контролируйте уровень масла и приезжайте на замену.')
            ->call('addRecommendation')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('recommendations', ['car_id' => $car->id, 'category' => 'oil']);
        $this->assertSame(1, $owner->notifications()->count());
        $this->assertSame(1, $owner->unreadNotifications()->count());
    }

    public function test_client_cannot_add_recommendation(): void
    {
        $this->seed(RoleSeeder::class);

        $owner = User::factory()->create();
        $owner->assignRole('client');

        $car = Car::create([
            'user_id' => $owner->id, 'brand' => 'Lada', 'model' => 'Vesta',
            'year' => 2023, 'vin' => 'TESTVIN0000000004', 'license_plate' => 'Е001ЕЕ 64',
        ]);

        $this->actingAs($owner);

        Volt::test('car-detail', ['id' => $car->id])
            ->set('title', 'Попытка')
            ->set('body', 'Нельзя')
            ->call('addRecommendation')
            ->assertForbidden();

        $this->assertDatabaseCount('recommendations', 0);
    }
}
