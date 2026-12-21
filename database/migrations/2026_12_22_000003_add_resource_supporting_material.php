<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('technical_resources', function (Blueprint $table) {
            $table->json('attachments')->nullable();
            $table->string('tags',500)->nullable();
            $table->foreignId('successor_id')->nullable()->constrained('technical_resources')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('technical_resources', function (Blueprint $table) {
            $table->dropConstrainedForeignId('successor_id');
            $table->dropColumn(['attachments','tags']);
        });
    }
};
