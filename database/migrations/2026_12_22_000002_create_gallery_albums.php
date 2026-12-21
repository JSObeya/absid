<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('gallery_albums',function (Blueprint $table) {
            $table->id();
            $table->string('name',100)->unique();
            $table->foreignId('cover_id')->nullable()->constrained('media_items')->restrictOnDelete();
            $table->boolean('published')->default(false);
            $table->timestamps();
        });
        Schema::table('media_items',function (Blueprint $table) {
            $table->foreignId('gallery_album_id')->nullable()->constrained('gallery_albums')->restrictOnDelete();
            $table->string('clearance')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('media_items',function (Blueprint $table) {
            $table->dropConstrainedForeignId('gallery_album_id');
            $table->dropColumn('clearance');
        });
        Schema::dropIfExists('gallery_albums');
    }
};
