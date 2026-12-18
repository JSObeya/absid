<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_templates', function (Blueprint $table) {
            $table->id();
            $table->string('type', 40)->index();
            $table->string('name', 120);
            $table->unsignedInteger('version')->default(1);
            $table->json('config')->nullable();
            $table->boolean('is_approved')->default(false);
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('authorized_signatories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('title', 150);
            $table->string('signature_path', 255)->nullable();
            $table->string('seal_path', 255)->nullable();
            $table->boolean('is_approved')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('membership_certificates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained('members')->cascadeOnDelete();
            $table->string('certificate_number', 60)->unique();
            $table->char('verification_token', 64)->unique();
            $table->unsignedInteger('version')->default(1);
            $table->foreignId('template_id')->constrained('document_templates');
            $table->string('status', 30)->default('active')->index();
            $table->timestamp('issued_at')->useCurrent();
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('revoked_at')->nullable();
            $table->foreignId('revoked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('revocation_reason')->nullable();
            $table->json('snapshot')->nullable();
            $table->timestamps();
        });

        Schema::create('membership_id_cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained('members')->cascadeOnDelete();
            $table->string('card_number', 60)->unique();
            $table->char('verification_token', 64)->unique();
            $table->unsignedInteger('version')->default(1);
            $table->foreignId('template_id')->constrained('document_templates');
            $table->string('status', 30)->default('active')->index();
            $table->timestamp('issued_at')->useCurrent();
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('revoked_at')->nullable();
            $table->text('revocation_reason')->nullable();
            $table->json('snapshot')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('membership_id_cards');
        Schema::dropIfExists('membership_certificates');
        Schema::dropIfExists('authorized_signatories');
        Schema::dropIfExists('document_templates');
    }
};
