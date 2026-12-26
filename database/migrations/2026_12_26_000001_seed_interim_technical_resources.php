<?php

use App\Models\ResourceCategory;
use App\Support\InterimTechnicalResources;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        $categories = [
            'Solar PV Installation',
            'Electrical Safety',
            'Battery Energy Storage',
            'Inverters and Charge Controllers',
            'System Design and Sizing',
            'Testing and Commissioning',
            'Maintenance and Troubleshooting',
            'Environmental Sustainability',
            'Professional Ethics',
            'Technical Standards',
            'Business Development',
            'Industry Regulations',
        ];

        foreach ($categories as $idx => $name) {
            ResourceCategory::firstOrCreate(
                ['slug' => Str::slug($name)],
                [
                    'name' => $name,
                    'description' => "Technical guidance and educational materials covering {$name}.",
                    'sort_order' => $idx + 1,
                ]
            );
        }

        InterimTechnicalResources::seedAll();
    }

    public function down(): void
    {
        // Additive interim knowledge centre notes; preserve records on rollback.
    }
};
