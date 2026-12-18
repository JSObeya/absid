<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('membership_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('slug', 100)->unique();
            $table->string('code', 10)->unique();
            $table->text('description')->nullable();
            $table->text('eligibility_summary')->nullable();
            $table->boolean('allows_self_application')->default(true);
            $table->boolean('requires_general_body_conferral')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('membership_fee_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('membership_category_id')->constrained('membership_categories')->cascadeOnDelete();
            $table->unsignedBigInteger('application_fee_kobo');
            $table->unsignedBigInteger('registration_fee_kobo');
            $table->char('currency', 3)->default('NGN');
            $table->timestamp('effective_from')->useCurrent();
            $table->timestamp('effective_to')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('approval_reference', 120)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['membership_category_id', 'is_active'], 'fee_schedule_cat_active_idx');
        });

        Schema::create('applications', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 40)->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('membership_category_id')->constrained('membership_categories');
            $table->foreignId('fee_schedule_id')->constrained('membership_fee_schedules');
            $table->string('applicant_type', 20)->default('individual');
            $table->string('status', 50)->index();
            $table->unsignedInteger('current_revision')->default(1);
            $table->timestamp('form_issued_at')->nullable();
            $table->foreignId('form_issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('rejected_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->boolean('declaration_accepted')->default(false);
            $table->boolean('good_character_declared')->default(false);
            $table->boolean('rules_accepted')->default(false);
            $table->boolean('privacy_acknowledged')->default(false);
            $table->string('declaration_signed_name', 150)->nullable();
            $table->timestamp('declaration_signed_at')->nullable();
            $table->string('declaration_ip', 45)->nullable();
            $table->boolean('is_demo')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['user_id', 'status']);
        });

        Schema::create('applicant_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->unique()->constrained('applications')->cascadeOnDelete();
            $table->string('full_name', 150)->nullable();
            $table->string('business_name', 180)->nullable();
            $table->string('contact_person', 150)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('state', 80)->nullable();
            $table->string('lga', 100)->nullable();
            $table->text('address')->nullable();
            $table->string('occupation', 120)->nullable();
            $table->string('specialization_summary', 255)->nullable();
            $table->text('qualifications')->nullable();
            $table->text('industry_involvement')->nullable();
            $table->text('technical_training')->nullable();
            $table->text('certifications')->nullable();
            $table->unsignedTinyInteger('experience_years')->nullable();
            $table->text('experience_summary')->nullable();
            $table->text('practice_evidence_notes')->nullable();
            $table->string('cac_registration_number', 80)->nullable();
            $table->string('photo_path', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('application_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained('applications')->cascadeOnDelete();
            $table->unsignedInteger('revision_number');
            $table->json('snapshot');
            $table->boolean('material_change')->default(false);
            $table->string('change_summary', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['application_id', 'revision_number'], 'app_rev_unique');
        });

        Schema::create('application_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained('applications')->cascadeOnDelete();
            $table->string('document_type', 80);
            $table->string('original_filename', 255);
            $table->string('storage_disk', 30)->default('private');
            $table->string('storage_path', 255);
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('size_bytes');
            $table->char('sha256_hash', 64)->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('application_endorsements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained('applications')->cascadeOnDelete();
            $table->unsignedInteger('application_revision');
            $table->foreignId('executive_user_id')->constrained('users');
            $table->foreignId('executive_appointment_id')->constrained('executive_appointments');
            $table->string('executive_role_snapshot', 120);
            $table->string('decision', 20)->default('endorsed');
            $table->string('endorsement_method', 30)->default('electronic');
            $table->string('signed_document_path', 255)->nullable();
            $table->text('comments')->nullable();
            $table->boolean('is_valid')->default(true);
            $table->timestamp('invalidated_at')->nullable();
            $table->string('invalidation_reason', 255)->nullable();
            $table->timestamp('endorsed_at')->useCurrent();
            $table->timestamps();

            $table->unique(
                ['application_id', 'executive_user_id', 'application_revision'],
                'app_exec_rev_unique'
            );
            $table->index(['application_id', 'application_revision', 'is_valid'], 'app_endorse_valid_idx');
        });

        Schema::create('application_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained('applications')->cascadeOnDelete();
            $table->foreignId('reviewer_id')->constrained('users');
            $table->string('review_stage', 50);
            $table->string('outcome', 50);
            $table->text('internal_notes')->nullable();
            $table->text('applicant_feedback')->nullable();
            $table->timestamp('reviewed_at')->useCurrent();
            $table->timestamps();
        });

        Schema::create('council_decisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained('applications')->cascadeOnDelete();
            $table->string('decision', 30);
            $table->string('meeting_reference', 120)->nullable();
            $table->date('meeting_date')->nullable();
            $table->text('summary')->nullable();
            $table->foreignId('recorded_by')->constrained('users');
            $table->timestamp('decided_at')->useCurrent();
            $table->timestamps();
        });

        Schema::create('honorary_nominations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->unique()->constrained('applications')->cascadeOnDelete();
            $table->foreignId('nominated_by')->constrained('users');
            $table->string('nominee_name', 150);
            $table->string('nominee_email', 150)->nullable();
            $table->text('citation');
            $table->text('service_justification');
            $table->timestamp('nominated_at')->useCurrent();
            $table->timestamps();
        });

        Schema::create('honorary_conferrals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->unique()->constrained('applications')->cascadeOnDelete();
            $table->string('decision', 30);
            $table->string('general_body_meeting_reference', 120);
            $table->date('conferral_date');
            $table->text('resolution_summary')->nullable();
            $table->foreignId('recorded_by')->constrained('users');
            $table->timestamps();
        });

        Schema::create('application_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained('applications')->cascadeOnDelete();
            $table->string('from_status', 50)->nullable();
            $table->string('to_status', 50);
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('reason')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['application_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('application_status_histories');
        Schema::dropIfExists('honorary_conferrals');
        Schema::dropIfExists('honorary_nominations');
        Schema::dropIfExists('council_decisions');
        Schema::dropIfExists('application_reviews');
        Schema::dropIfExists('application_endorsements');
        Schema::dropIfExists('application_documents');
        Schema::dropIfExists('application_revisions');
        Schema::dropIfExists('applicant_profiles');
        Schema::dropIfExists('applications');
        Schema::dropIfExists('membership_fee_schedules');
        Schema::dropIfExists('membership_categories');
    }
};
