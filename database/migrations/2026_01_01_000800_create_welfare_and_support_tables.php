<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('welfare_cases', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 40)->unique();
            $table->foreignId('member_id')->constrained('members')->cascadeOnDelete();
            $table->string('assistance_category', 80);
            $table->string('summary', 200);
            $table->text('details');
            $table->unsignedBigInteger('requested_amount_kobo')->nullable();
            $table->unsignedBigInteger('approved_amount_kobo')->nullable();
            $table->string('status', 30)->default('submitted')->index();
            $table->string('supporting_document_path', 255)->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('disbursed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('disbursed_at')->nullable();
            $table->string('disbursement_reference', 120)->nullable();
            $table->text('internal_notes')->nullable();
            $table->timestamps();
        });

        Schema::create('welfare_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('welfare_case_id')->constrained('welfare_cases')->cascadeOnDelete();
            $table->foreignId('reviewer_id')->constrained('users');
            $table->string('action', 40);
            $table->text('comments')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('support_tickets', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 40)->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('subject', 200);
            $table->text('message');
            $table->string('status', 30)->default('open')->index();
            $table->text('admin_reply')->nullable();
            $table->foreignId('replied_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('replied_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('support_tickets');
        Schema::dropIfExists('welfare_reviews');
        Schema::dropIfExists('welfare_cases');
    }
};
