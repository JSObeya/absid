<?php

use App\Models\MembershipCategory;
use App\Models\Page;
use App\Models\SystemSetting;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        SystemSetting::setValue(
            'org_vision',
            'To be a credible, professional, and technically competent body, promoting sustainable renewable-energy access, professional standards, economic development, and environmental sustainability.',
            'organization',
            'string',
            true
        );

        SystemSetting::setValue(
            'org_mission',
            'Uniting solar-energy professionals, practitioners, and businesses for capacity building, technical standards advancement, and professional development for responsible industry growth.',
            'organization',
            'string',
            true
        );

        SystemSetting::setValue(
            'org_objectives',
            [
                'To promote professionalism, competence, and ethical conduct among members without bias to tribal or religious affiliations.',
                'To encourage compliance with applicable technical, safety, environmental, and quality assurance standards.',
                'To facilitate professional development, mentorship, training, conferences, workshops, and knowledge exchange.',
                'To promote collaboration between industry, regulators, professional bodies, financial institutions, Government, and academia.',
                'To provide financial assistance, social welfare support, and relief to members.',
                'To organise routine installer training and refresher courses to minimize hazards and promote professionalism.',
                'Foster better relationships among all players in the Solar industry and the general public.',
            ],
            'organization',
            'json',
            true
        );

        $categoryUpdates = [
            'PRO' => [
                'description' => 'Persons actively engaged in the solar energy industry with recognized competence, including Solar Engineers, Dealers, Installers, Technicians, and Consultants.',
                'eligibility_summary' => 'An applicant seeking Professional Membership shall demonstrate relevant engagement in the solar or renewable-energy sector and provide such evidence of business, professional practice, training or sector involvement as the Association may reasonably require.',
            ],
            'ASS' => [
                'description' => 'Individuals, institutions, students, researchers, investors, manufacturers, and suppliers relevant to the sector who do not qualify as Professional Members.',
                'eligibility_summary' => 'Open to individuals and business entities professionally connected with or demonstrably interested in solar and renewable-energy products and services in Nigeria.',
            ],
            'HON' => [
                'description' => 'Distinguished individuals who have rendered exceptional service to the solar sector or the Association, conferred by the General Body.',
                'eligibility_summary' => 'Conferred by the General Body following formal nomination, two Executive Council endorsements, Executive Council review, and General Body resolution.',
            ],
        ];

        foreach ($categoryUpdates as $code => $attrs) {
            MembershipCategory::where('code', $code)->update($attrs);
        }

        $definitions = collect(Page::sitePageDefinitions())->keyBy('slug');
        foreach (['about', 'membership'] as $slug) {
            $def = $definitions->get($slug);
            if (! $def) {
                continue;
            }
            $page = Page::where('slug', $slug)->first();
            if ($page) {
                $page->update([
                    'title' => $def['title'],
                    'excerpt' => $def['excerpt'],
                    'body' => $def['body'],
                    'meta_title' => $def['meta_title'],
                    'meta_description' => $def['meta_description'],
                ]);
            }
        }
    }

    public function down(): void
    {
        // Additive authoritative content update; do not destroy records on rollback.
    }
};
