<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('technical_resources', function (Blueprint $table) {
            $table->unsignedInteger('version')->default(1);
            $table->unsignedInteger('approved_version')->nullable();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->date('next_review')->nullable()->index();
            $table->date('reminded_at')->nullable();
            $table->string('publisher')->nullable();
            $table->string('equipment')->nullable();
        });
        DB::table('technical_resources')->where('review_status', 'approved')->update(['approved_version' => 1]);
        foreach (['resource_reviews', 'resource_bookmarks', 'resource_downloads'] as $name) {
            Schema::create($name, function (Blueprint $table) use ($name) {
                $table->id();
                $table->foreignId('resource_id')->constrained('technical_resources')->restrictOnDelete();
                if ($name === 'resource_bookmarks') {
                    $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                    $table->unique(['user_id', 'resource_id']);
                } else {
                    $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                    $table->unsignedInteger('version');
                }
                if ($name === 'resource_reviews') {
                    $table->string('decision', 30);
                    $table->text('comment')->nullable();
                    $table->json('checks')->nullable();
                    $table->json('snapshot');
                }
                $table->timestamp('created_at')->index();
            });
        }
    }

    public function down(): void
    {
        foreach (['resource_reviews', 'resource_bookmarks', 'resource_downloads'] as $name) {
            Schema::dropIfExists($name);
        }
        Schema::table('technical_resources', function (Blueprint $table) {
            $table->dropConstrainedForeignId('assigned_to');
            $table->dropColumn(['version', 'approved_version', 'next_review', 'reminded_at', 'publisher', 'equipment']);
        });
    }
};
