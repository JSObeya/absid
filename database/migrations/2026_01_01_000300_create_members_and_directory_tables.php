<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('registration_sequences', function (Blueprint $table) {
            $table->id();
            $table->string('category_code', 10);
            $table->unsignedSmallInteger('year');
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();

            $table->unique(['category_code', 'year'], 'reg_seq_code_year_unique');
        });

        Schema::create('members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->foreignId('application_id')->unique()->constrained('applications');
            $table->foreignId('membership_category_id')->constrained('membership_categories');
            $table->string('registration_number', 60)->unique();
            $table->string('applicant_type', 20)->default('individual');
            $table->string('display_name', 180);
            $table->string('state', 80)->nullable()->index();
            $table->string('lga', 100)->nullable();
            $table->string('status', 30)->default('active')->index();
            $table->timestamp('registered_at')->useCurrent();
            $table->timestamp('status_changed_at')->nullable();
            $table->boolean('is_demo')->default(false);
            $table->timestamps();
        });

        Schema::create('membership_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained('members')->cascadeOnDelete();
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30);
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('reason');
            $table->string('resolution_reference', 120)->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('professional_specializations', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('slug', 100)->unique();
            $table->string('category_hint', 40)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('member_specializations', function (Blueprint $table) {
            $table->foreignId('member_id')->constrained('members')->cascadeOnDelete();
            $table->foreignId('professional_specialization_id')->constrained('professional_specializations')->cascadeOnDelete();
            $table->primary(['member_id', 'professional_specialization_id'], 'member_spec_pk');
        });

        Schema::create('directory_listings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->unique()->constrained('members')->cascadeOnDelete();
            $table->boolean('consent_given')->default(false);
            $table->timestamp('consent_given_at')->nullable();
            $table->string('approval_status', 30)->default('draft')->index();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->string('business_name', 180)->nullable();
            $table->text('bio')->nullable();
            $table->text('services_offered')->nullable();
            $table->string('service_locations', 255)->nullable();
            $table->string('state', 80)->nullable()->index();
            $table->string('lga', 100)->nullable();
            $table->string('business_phone', 40)->nullable();
            $table->string('business_email', 150)->nullable();
            $table->string('website_url', 255)->nullable();
            $table->string('avatar_path', 255)->nullable();
            $table->boolean('is_featured')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('directory_listings');
        Schema::dropIfExists('member_specializations');
        Schema::dropIfExists('professional_specializations');
        Schema::dropIfExists('membership_status_histories');
        Schema::dropIfExists('members');
        Schema::dropIfExists('registration_sequences');
    }
};
