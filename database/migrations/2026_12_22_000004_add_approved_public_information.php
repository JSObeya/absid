<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('executive_appointments',function (Blueprint $t) {
            $t->text('public_bio')->nullable();
            $t->foreignId('portrait_id')->nullable()->constrained('media_items')->restrictOnDelete();
            $t->foreignId('profile_approved_by')->nullable()->constrained('users')->restrictOnDelete();
        });
        Schema::table('announcements',fn (Blueprint $t)=>$t->string('attachment')->nullable());
        Schema::create('announcement_history',function (Blueprint $t) {
            $t->id();
            $t->foreignId('announcement_id')->constrained()->restrictOnDelete();
            $t->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $t->json('snapshot');
            $t->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('announcement_history');
        Schema::table('announcements',fn (Blueprint $t)=>$t->dropColumn('attachment'));
        Schema::table('executive_appointments',function (Blueprint $t) {
            $t->dropConstrainedForeignId('portrait_id');
            $t->dropConstrainedForeignId('profile_approved_by');
            $t->dropColumn('public_bio');
        });
    }
};
