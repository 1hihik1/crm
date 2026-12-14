<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Volt\Volt;
use Tests\TestCase;

class BranchManagerTest extends TestCase
{
    use RefreshDatabase;

    public function test_edit_fills_branch_form_and_update_saves(): void
    {
        $this->seed(RoleSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $branch = Branch::create([
            'name' => 'Волжский',
            'address' => 'ул. Чернышевского, 100',
            'city' => 'Саратов',
            'phone' => '+7 (987) 234-56-78',
            'email' => 'volga@automaster.local',
            'opens_at' => '09:00',
            'closes_at' => '19:00',
            'is_active' => true,
        ]);

        $this->actingAs($admin);

        Volt::test('branch-manager')
            ->call('edit', $branch->id)
            ->assertSet('name', 'Волжский')
            ->assertSet('address', 'ул. Чернышевского, 100')
            ->assertSet('phone', '+7 (987) 234-56-78')
            ->assertSet('opens_at', '09:00')
            ->assertSet('closes_at', '19:00')
            ->set('name', 'Волжский-2')
            ->call('store')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('branches', ['id' => $branch->id, 'name' => 'Волжский-2']);

        Volt::test('branch-manager')
            ->call('askDelete', $branch->id, 'филиал «Волжский-2»')
            ->assertSet('showDeleteModal', true)
            ->call('performDelete')
            ->assertSet('showDeleteModal', false);

        $this->assertDatabaseMissing('branches', ['id' => $branch->id]);
    }
}
