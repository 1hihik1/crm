<?php

namespace Tests\Feature;

use App\Models\CarModel;
use App\Models\Part;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Volt\Volt;
use Tests\TestCase;

class PartManagerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_part_with_json_characteristics_compatibility_and_photo(): void
    {
        Storage::fake('public');
        $this->seed(RoleSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $carModel = CarModel::create(['brand' => 'Toyota', 'model' => 'Camry', 'year' => 2020]);

        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');

        $this->actingAs($admin);

        Volt::test('parts-manager')
            ->set('name', 'Тестовая деталь')
            ->set('manufacturer', 'Test')
            ->set('retail_price', '1000')
            ->set('characteristicsJson', '{"Размер": "10", "Материал": "Металл"}')
            ->set('compatibleModelIds', [$carModel->id])
            ->set('photo', \Illuminate\Http\UploadedFile::fake()->createWithContent('part.png', $png))
            ->call('store')
            ->assertHasNoErrors();

        $part = Part::where('name', 'Тестовая деталь')->firstOrFail();
        $this->assertSame(['Размер' => '10', 'Материал' => 'Металл'], $part->characteristics);
        $this->assertTrue($part->compatibleModels()->whereKey($carModel->id)->exists());
        $this->assertNotNull($part->image_path);
        Storage::disk('public')->assertExists($part->image_path);
    }

    public function test_invalid_json_is_rejected(): void
    {
        $this->seed(RoleSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $this->actingAs($admin);

        Volt::test('parts-manager')
            ->set('name', 'Плохая деталь')
            ->set('retail_price', '100')
            ->set('characteristicsJson', '{bad json}')
            ->call('store')
            ->assertHasErrors(['characteristicsJson']);
    }
}
