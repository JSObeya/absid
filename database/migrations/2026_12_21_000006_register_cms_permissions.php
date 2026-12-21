<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['cms.dashboard.view', 'cms.layout.manage', 'cms.media.manage', 'cms.media.delete', 'cms.revisions.view', 'cms.revisions.restore', 'cms.seo.manage', 'resources.manage_categories'] as $permission) {
            DB::table('permissions')->insertOrIgnore(['name' => $permission, 'guard_name' => 'web', 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        // Never discard an existing grant during rollback.
    }
};
