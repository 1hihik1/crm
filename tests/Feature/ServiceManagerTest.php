<?php

namespace Tests\Feature;

use App\Models\Part;
use App\Models\Service;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Volt\Volt;
use Tests\TestCase;

class ServiceManagerTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_can_create_service_with_duration_and_parts(): void
    {
        $this->seed(RoleSeeder::class);

        $manager = User::factory()->create();
        $manager->assignRole('employee');
        $manager->update(['staff_role' => 'manager', 'position' => 'менеджер']);

        $part = Part::create(['name' => 'Масляный фильтр', 'retail_price' => 500]);

        $this->actingAs($manager);

        Volt::test('service-manager')
            ->set('name', 'Замена масла премиум')
            ->set('price', '2500')
            ->set('category', 'oil')
            ->set('duration_minutes', '75')
            ->set('buffer_minutes', '25')
            ->set('partLines', [
                ['part_id' => $part->id, 'quantity' => 2, 'is_required' => true],
            ])
            ->call('store')
            ->assertHasNoErrors();

        $service = Service::where('name', 'Замена масла премиум')->firstOrFail();
        $this->assertSame(75, $service->duration_minutes);
        $this->assertSame(25, $service->buffer_minutes);
        $this->assertDatabaseHas('service_part', [
            'service_id' => $service->id,
            'part_id' => $part->id,
            'quantity' => 2,
        ]);
    }
}
