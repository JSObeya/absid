<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        foreach (['posts', 'pages'] as $name) {
            Schema::table($name, function (Blueprint $table) use ($name) {
                $table->foreignId('reviewer_id')->nullable()->constrained('users')->restrictOnDelete();
                $table->timestamp('expires_at')->nullable()->index();
                if ($name === 'posts') {
                    $table->string('tags', 500)->nullable();
                } else {
                    $table->string('template', 20)->default('standard');
                }
            });
        }
        Schema::table('faqs', fn (Blueprint $table) => $table->timestamp('archived_at')->nullable()->index());
    }

    public function down(): void
    {
        foreach (['posts','pages'] as $name) {
            Schema::table($name, function (Blueprint $table) use ($name) {
                $table->dropConstrainedForeignId('reviewer_id');
                $table->dropColumn(['expires_at', $name === 'posts' ? 'tags' : 'template']);
            });
        }
        Schema::table('faqs', fn (Blueprint $table) => $table->dropColumn('archived_at'));
    }
};
