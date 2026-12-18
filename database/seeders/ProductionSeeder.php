<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class ProductionSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleAndPermissionSeeder::class,
            MembershipCategorySeeder::class,
            ReferenceDataSeeder::class,
        ]);
    }
}
