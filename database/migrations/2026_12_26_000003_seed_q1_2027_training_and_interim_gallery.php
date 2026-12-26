<?php

use App\Support\StarterTrainingAndGallery;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        StarterTrainingAndGallery::seedAll();
    }

    public function down(): void
    {
        // Additive provisional Q1 2027 training and interim gallery items; preserve records on rollback.
    }
};
