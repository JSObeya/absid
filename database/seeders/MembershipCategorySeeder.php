<?php

namespace Database\Seeders;

use App\Models\MembershipCategory;
use App\Models\MembershipFeeSchedule;
use Illuminate\Database\Seeder;

class MembershipCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'name' => 'Professional Member',
                'slug' => 'professional',
                'code' => 'PRO',
                'description' => 'Persons actively engaged in the solar energy industry with recognized competence, including Solar Engineers, Dealers, Installers, Technicians, and Consultants.',
                'eligibility_summary' => 'An applicant seeking Professional Membership shall demonstrate relevant engagement in the solar or renewable-energy sector and provide such evidence of business, professional practice, training or sector involvement as the Association may reasonably require.',
                'allows_self_application' => true,
                'requires_general_body_conferral' => false,
                'sort_order' => 1,
                'application_fee_kobo' => 200000,   // ₦2,000
                'registration_fee_kobo' => 1000000, // ₦10,000
            ],
            [
                'name' => 'Associate Member',
                'slug' => 'associate',
                'code' => 'ASS',
                'description' => 'Individuals, institutions, students, researchers, investors, manufacturers, and suppliers relevant to the sector who do not qualify as Professional Members.',
                'eligibility_summary' => 'Open to individuals and entities professionally connected with or demonstrably interested in solar and renewable-energy products and services in Nigeria.',
                'allows_self_application' => true,
                'requires_general_body_conferral' => false,
                'sort_order' => 2,
                'application_fee_kobo' => 300000,   // ₦3,000
                'registration_fee_kobo' => 1000000, // ₦10,000
            ],
            [
                'name' => 'Honorary Member',
                'slug' => 'honorary',
                'code' => 'HON',
                'description' => 'Distinguished individuals who have rendered exceptional service to the solar sector or the Association, conferred by the General Body.',
                'eligibility_summary' => 'Conferred by the General Body following formal nomination, two Executive Council endorsements, Executive Council review, and General Body resolution.',
                'allows_self_application' => false,
                'requires_general_body_conferral' => true,
                'sort_order' => 3,
                'application_fee_kobo' => 500000,   // ₦5,000
                'registration_fee_kobo' => 1000000, // ₦10,000
            ],
        ];

        foreach ($categories as $item) {
            $category = MembershipCategory::updateOrCreate(
                ['code' => $item['code']],
                [
                    'name' => $item['name'],
                    'slug' => $item['slug'],
                    'description' => $item['description'],
                    'eligibility_summary' => $item['eligibility_summary'],
                    'allows_self_application' => $item['allows_self_application'],
                    'requires_general_body_conferral' => $item['requires_general_body_conferral'],
                    'is_active' => true,
                    'sort_order' => $item['sort_order'],
                ]
            );

            if (! $category->feeSchedules()->where('is_active', true)->exists()) {
                MembershipFeeSchedule::create([
                    'membership_category_id' => $category->id,
                    'application_fee_kobo' => $item['application_fee_kobo'],
                    'registration_fee_kobo' => $item['registration_fee_kobo'],
                    'currency' => 'NGN',
                    'effective_from' => now(),
                    'approval_reference' => 'OFFICIAL-INITIAL-SCHEDULE',
                    'is_active' => true,
                ]);
            }
        }
    }
}
