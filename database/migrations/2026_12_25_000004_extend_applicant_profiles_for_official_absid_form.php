<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('applicant_profiles', function (Blueprint $table) {
            if (! Schema::hasColumn('applicant_profiles', 'age_range')) {
                $table->string('age_range', 30)->nullable()->after('contact_person');
                $table->string('gender', 30)->nullable()->after('age_range');
                $table->string('nationality', 80)->nullable()->after('gender');
                $table->string('town', 100)->nullable()->after('lga');
                $table->string('alt_phone', 30)->nullable()->after('phone');
                $table->text('business_address')->nullable()->after('address');
                $table->json('nature_of_work')->nullable()->after('occupation');
                $table->string('nature_of_work_other', 180)->nullable()->after('nature_of_work');
                $table->text('main_products_services')->nullable()->after('nature_of_work_other');
                $table->string('areas_of_operation', 255)->nullable()->after('main_products_services');
                $table->json('membership_reasons')->nullable()->after('practice_evidence_notes');
                $table->string('membership_reasons_other', 255)->nullable()->after('membership_reasons');
                $table->json('contribution_areas')->nullable()->after('membership_reasons_other');
                $table->string('contribution_areas_other', 255)->nullable()->after('contribution_areas');
                $table->text('trade_associations')->nullable()->after('contribution_areas_other');
                $table->string('referee_1_name', 150)->nullable()->after('trade_associations');
                $table->string('referee_1_org_position', 180)->nullable()->after('referee_1_name');
                $table->string('referee_1_phone', 40)->nullable()->after('referee_1_org_position');
                $table->string('referee_2_name', 150)->nullable()->after('referee_1_phone');
                $table->string('referee_2_org_position', 180)->nullable()->after('referee_2_name');
                $table->string('referee_2_phone', 40)->nullable()->after('referee_2_org_position');
            }
        });
    }

    public function down(): void
    {
        // Additive schema extension: preserve applicant records on rollback.
    }
};
