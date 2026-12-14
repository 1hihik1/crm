<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            CarModelSeeder::class,
            BranchSeeder::class,
            InfrastructureSeeder::class,
            PartSeeder::class,
            ServiceSeeder::class,
            SupplierPartPriceSeeder::class,
            StaffSeeder::class,
            ClientSeeder::class,
            PromoCodeSeeder::class,
            OrderSeeder::class,
            BookingDemoSeeder::class,
            RecommendationSeeder::class,
        ]);
    }
}
