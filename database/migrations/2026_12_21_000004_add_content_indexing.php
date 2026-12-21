<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['pages', 'posts'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->boolean('indexable')->default(true);
                $table->foreignId('social_image_id')->nullable()->constrained('media_items')->restrictOnDelete();
            });
        }
        Schema::create('page_aliases', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 180)->unique();
            $table->foreignId('page_id')->constrained()->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('page_aliases');
        foreach (['pages', 'posts'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropConstrainedForeignId('social_image_id');
                $table->dropColumn('indexable');
            });
        }
    }
};
