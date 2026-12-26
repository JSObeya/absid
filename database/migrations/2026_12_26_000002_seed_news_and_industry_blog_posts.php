<?php

use App\Support\StarterNewsPosts;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        StarterNewsPosts::seedAll();
    }

    public function down(): void
    {
        // Additive starter news & blog posts; preserve admin edits on rollback.
    }
};
