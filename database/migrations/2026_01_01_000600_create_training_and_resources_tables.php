<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('training_programmes', function (Blueprint $table) {
            $table->id();
            $table->string('title', 180);
            $table->string('slug', 180)->unique();
            $table->string('type', 50)->index();
            $table->text('summary')->nullable();
            $table->longText('description')->nullable();
            $table->string('instructor_name', 150)->nullable();
            $table->string('venue', 255)->nullable();
            $table->boolean('is_online')->default(false);
            $table->timestamp('starts_at');
            $table->timestamp('ends_at')->nullable();
            $table->unsignedInteger('capacity')->nullable();
            $table->boolean('is_paid')->default(false);
            $table->unsignedBigInteger('fee_kobo')->default(0);
            $table->string('status', 30)->default('draft')->index();
            $table->boolean('members_only')->default(false);
            $table->string('learning_resource_path', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('event_registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('training_programme_id')->constrained('training_programmes')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('member_id')->nullable()->constrained('members')->nullOnDelete();
            $table->string('participant_name', 150);
            $table->string('participant_email', 150);
            $table->string('participant_phone', 40)->nullable();
            $table->string('status', 30)->default('registered')->index();
            $table->timestamp('attendance_marked_at')->nullable();
            $table->foreignId('attendance_marked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('certificate_number', 60)->nullable()->unique();
            $table->timestamp('certificate_issued_at')->nullable();
            $table->text('feedback_notes')->nullable();
            $table->timestamps();

            $table->unique(['training_programme_id', 'participant_email'], 'event_reg_unique_email');
        });

        Schema::create('resource_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('slug', 120)->unique();
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('technical_resources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('resource_category_id')->constrained('resource_categories')->cascadeOnDelete();
            $table->string('title', 200);
            $table->string('slug', 200)->unique();
            $table->string('resource_type', 30)->default('article');
            $table->text('summary')->nullable();
            $table->longText('body')->nullable();
            $table->string('file_path', 255)->nullable();
            $table->string('external_url', 500)->nullable();
            $table->string('access_level', 20)->default('public')->index();
            $table->string('source_attribution', 200)->nullable();
            $table->string('author_name', 150)->nullable();
            $table->boolean('is_safety_critical')->default(false);
            $table->string('review_status', 30)->default('draft')->index();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('technical_resources');
        Schema::dropIfExists('resource_categories');
        Schema::dropIfExists('event_registrations');
        Schema::dropIfExists('training_programmes');
    }
};
