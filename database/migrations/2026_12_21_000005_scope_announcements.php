<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('announcements', function (Blueprint $table) {
            $table->timestamp('expires_at')->nullable();
            $table->string('category', 40)->default('general');
            $table->unsignedTinyInteger('priority')->default(0);
            $table->index(['audience', 'is_published', 'published_at']);
        });
    }

    public function down(): void
    {
        Schema::table('announcements', function (Blueprint $table) {
            $table->dropIndex(['audience', 'is_published', 'published_at']);
            $table->dropColumn(['expires_at', 'category', 'priority']);
        });
    }
};
