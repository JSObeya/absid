<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('applicant_profiles', function (Blueprint $table) {
            if (! Schema::hasColumn('applicant_profiles', 'last_step')) {
                $table->unsignedTinyInteger('last_step')->default(1)->after('photo_path');
                $table->string('last_focused_field', 80)->nullable()->after('last_step');
                $table->timestamp('last_saved_at')->nullable()->after('last_focused_field');
            }
        });
    }

    public function down(): void
    {
        // Additive schema extension: preserve saved applicant progress on rollback.
    }
};
