<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('media_items', function (Blueprint $table) {
            $table->string('source')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->timestamp('archived_at')->nullable();
            $table->unsignedInteger('bytes')->nullable();
            $table->string('mime', 64)->nullable();
            $table->index(['is_published', 'archived_at', 'position']);
        });
    }

    public function down(): void
    {
        Schema::table('media_items', function (Blueprint $table) {
            $table->dropIndex(['is_published', 'archived_at', 'position']);
            $table->dropColumn(['source', 'position', 'archived_at', 'bytes', 'mime']);
        });
    }
};
