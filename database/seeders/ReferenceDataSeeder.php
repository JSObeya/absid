<?php

namespace Database\Seeders;

use App\Models\DocumentTemplate;
use App\Models\Faq;
use App\Models\Page;
use App\Models\ProfessionalSpecialization;
use App\Models\ResourceCategory;
use App\Models\SystemSetting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ReferenceDataSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedSettings();
        $this->seedSpecializations();
        $this->seedResourceCategories();
        $this->seedDocumentTemplates();
        $this->seedSystemPages();
        $this->seedFaqs();
        \App\Support\StarterNewsPosts::seedAll();
        \App\Support\StarterTrainingAndGallery::seedAll();
    }

    private function seedSettings(): void
    {
        $settings = [
            // Authoritative ABSID Identity
            ['organization', 'org_full_name', 'Association of Benue Solar Installers and Dealers (ABSID)', 'string', true],
            ['organization', 'org_short_name', 'ABSID', 'string', true],
            ['organization', 'org_nature', 'A professional, non-profit and non-partisan association', 'string', true],
            ['organization', 'org_vision', 'To be a credible, professional, and technically competent body, promoting sustainable renewable-energy access, professional standards, economic development, and environmental sustainability.', 'string', true],
            ['organization', 'org_mission', 'Uniting solar-energy professionals, practitioners, and businesses for capacity building, technical standards advancement, and professional development for responsible industry growth.', 'string', true],
            ['organization', 'org_objectives', [
                'To promote professionalism, competence, and ethical conduct among members without bias to tribal or religious affiliations.',
                'To encourage compliance with applicable technical, safety, environmental, and quality assurance standards.',
                'To facilitate professional development, mentorship, training, conferences, workshops, and knowledge exchange.',
                'To promote collaboration between industry, regulators, professional bodies, financial institutions, Government, and academia.',
                'To provide financial assistance, social welfare support, and relief to members.',
                'To organise routine installer training and refresher courses to minimize hazards and promote professionalism.',
                'Foster better relationships among all players in the Solar industry and the general public.',
            ], 'json', true],

            // Official Contact Details (extracted from official ABSID letterhead)
            ['contact', 'contact_address', '#4, Kashim Ibrahim Road, Old G.R.A Makurdi, Benue State', 'string', true],
            ['contact', 'contact_email', 'absedi.ng@gmail.com', 'string', true],
            ['contact', 'contact_phone', '+234(0) 803 636 1418 | +234(0) 813 450 6959', 'string', true],
            ['contact', 'contact_hours', '', 'string', true],
            ['contact', 'contact_approved', true, 'boolean', true],

            // Branding (provisional renewable-energy palette)
            ['branding', 'brand_primary_color', '#14532D', 'string', true],
            ['branding', 'brand_secondary_color', '#16A34A', 'string', true],
            ['branding', 'brand_accent_color', '#FACC15', 'string', true],
            ['branding', 'brand_navy_color', '#0F172A', 'string', true],
            ['branding', 'brand_logo_path', '', 'string', true],
            ['branding', 'hero_headline', 'Powering a Sustainable Future Through Professional Excellence.', 'string', true],

            // Governance & Membership Configuration
            ['governance', 'reg_number_format', 'ABSID/{CODE}/{YYYY}/{SEQ}', 'string', false],
            ['governance', 'electronic_endorsement_approved', true, 'boolean', false],
            ['governance', 'welfare_enabled', false, 'boolean', true],
            ['governance', 'bank_name', '', 'string', false],
            ['governance', 'bank_account_name', '', 'string', false],
            ['governance', 'bank_account_number', '', 'string', false],
            ['governance', 'bank_instructions', '', 'string', false],
            ['governance', 'active_payment_provider', 'paystack', 'string', false],
        ];

        foreach ($settings as [$group, $key, $value, $type, $isPublic]) {
            if (! SystemSetting::where('key', $key)->exists()) {
                SystemSetting::setValue($key, $value, $group, $type, $isPublic);
            }
        }
    }

    private function seedSpecializations(): void
    {
        $items = [
            ['Solar Engineer', 'professional'],
            ['Solar Installer', 'professional'],
            ['Solar Dealer', 'professional'],
            ['Solar Technician', 'professional'],
            ['Solar Consultant', 'professional'],
            ['Battery & Energy Storage Specialist', 'professional'],
            ['Inverter & Power Electronics Specialist', 'professional'],
            ['Mini-Grid & Commercial PV Specialist', 'professional'],
            ['Manufacturer', 'associate'],
            ['Equipment Supplier', 'associate'],
            ['Researcher / Academic', 'associate'],
            ['Investor / Project Financer', 'associate'],
            ['Student / Apprentice', 'associate'],
        ];

        foreach ($items as $idx => [$name, $hint]) {
            ProfessionalSpecialization::firstOrCreate(
                ['slug' => Str::slug($name)],
                [
                    'name' => $name,
                    'category_hint' => $hint,
                    'is_active' => true,
                    'sort_order' => $idx + 1,
                ]
            );
        }
    }

    private function seedResourceCategories(): void
    {
        $categories = [
            'Solar PV Installation',
            'Electrical Safety',
            'Battery Energy Storage',
            'Inverters and Charge Controllers',
            'System Design and Sizing',
            'Testing and Commissioning',
            'Maintenance and Troubleshooting',
            'Environmental Sustainability',
            'Professional Ethics',
            'Technical Standards',
            'Business Development',
            'Industry Regulations',
        ];

        foreach ($categories as $idx => $name) {
            ResourceCategory::firstOrCreate(
                ['slug' => Str::slug($name)],
                [
                    'name' => $name,
                    'description' => "Technical guidance and educational materials covering {$name}.",
                    'sort_order' => $idx + 1,
                ]
            );
        }

        \App\Support\InterimTechnicalResources::seedAll();
    }

    private function seedDocumentTemplates(): void
    {
        $templates = [
            [
                'type' => 'certificate',
                'name' => 'ABSID Official A4 Landscape Certificate (Draft)',
                'config' => ['orientation' => 'landscape', 'paper' => 'a4', 'border_color' => '#14532D', 'accent_color' => '#FACC15'],
            ],
            [
                'type' => 'id_card',
                'name' => 'ABSID Individual Member ID-1 Card (Draft)',
                'config' => ['width_mm' => 85.60, 'height_mm' => 53.98, 'accent_color' => '#16A34A'],
            ],
            [
                'type' => 'id_card_business',
                'name' => 'ABSID Business Entity ID-1 Card (Draft)',
                'config' => ['width_mm' => 85.60, 'height_mm' => 53.98, 'accent_color' => '#14532D'],
            ],
        ];

        foreach ($templates as $tpl) {
            DocumentTemplate::firstOrCreate(
                ['type' => $tpl['type'], 'version' => 1],
                [
                    'name' => $tpl['name'],
                    'config' => $tpl['config'],
                    'is_approved' => false, // Must be approved by Association before production issuance
                    'is_active' => true,
                ]
            );
        }
    }

    private function seedSystemPages(): void
    {
        $pages = [
            [
                'slug' => 'privacy-policy',
                'title' => 'Privacy Policy & Data Protection Notice',
                'excerpt' => 'How ABSID collects, uses, protects, and governs personal data in alignment with the Nigeria Data Protection Act (NDPA) 2023.',
                'body' => '<p><strong>Draft Notice Pending Legal Review:</strong> This privacy notice outlines the technical data protection practices of the Association of Benue Solar Installers and Dealers (ABSID) Membership Portal and must be formally reviewed and adopted by ABSID legal counsel prior to production launch.</p><h3>Data Minimization &amp; Purpose Limitation</h3><p>ABSID collects only information strictly necessary to process membership applications, maintain official membership registers, verify member standing, manage training participation, and deliver approved association communications. The portal does not request NIN, BVN, tribal affiliation, or religious affiliation.</p><h3>Public Directory &amp; Verification</h3><p>Inclusion in the public Professional Member Directory is voluntary and requires explicit member consent and administrative approval. You may withdraw listing consent at any time from your Member Dashboard. Public membership verification exposes only approved verification fields (name/entity, category, registration number, membership status, certificate validity, and issuance date).</p><h3>Private Document Protection</h3><p>All uploaded supporting documents, payment proof, and confidential welfare submissions are stored outside the public web directory and accessed only by authorized officers under audit logging.</p>',
                'status' => 'published',
            ],
            [
                'slug' => 'terms-of-use',
                'title' => 'Terms of Use',
                'excerpt' => 'Terms governing access to the ABSID official website, membership portal, and verification services.',
                'body' => '<p><strong>Draft Notice Pending Association Review:</strong> By accessing the Association of Benue Solar Installers and Dealers (ABSID) website and membership portal, you agree to provide accurate and truthful information, respect the Constitution and ethical standards of ABSID, and refrain from unauthorized access or misuse of verification and directory services.</p><p>All membership application fees are non-refundable. One-time registration fees are payable only after formal application approval. ABSID membership is a professional association affiliation and does not constitute a government licence or statutory regulatory accreditation unless independently confirmed and published by the relevant authority.</p>',
                'status' => 'published',
            ],
            [
                'slug' => 'accessibility',
                'title' => 'Accessibility Statement',
                'excerpt' => 'ABSID commitment to WCAG 2.2 AA web accessibility across desktop and mobile devices.',
                'body' => '<p>The Association of Benue Solar Installers and Dealers (ABSID) is committed to ensuring digital accessibility for all members, applicants, and visitors. This portal targets <strong>WCAG 2.2 Level AA</strong> conformance, including semantic landmarks, keyboard navigation, accessible color contrast, skip-to-content navigation, descriptive form labels, and reduced-motion support.</p><p>If you experience any accessibility barrier, please contact the Association through the Contact Us page so we can assist you promptly.</p>',
                'status' => 'published',
            ],
            [
                'slug' => 'code-of-conduct',
                'title' => 'Code of Conduct',
                'excerpt' => 'Ethical and professional conduct expectations for ABSID members.',
                'body' => '<p><strong>Pending Formal Association Text:</strong> ABSID promotes professionalism, competence, technical safety, environmental stewardship, and ethical conduct among all members without bias to tribal or religious affiliations. The full association-approved Code of Conduct document will be published here upon formal adoption by the Executive Council and General Body.</p>',
                'status' => 'published',
            ],
        ];

        foreach (Page::sitePageDefinitions() as $sitePage) {
            Page::firstOrCreate(
                ['slug' => $sitePage['slug']],
                [
                    'title' => $sitePage['title'],
                    'excerpt' => $sitePage['excerpt'],
                    'body' => $sitePage['body'],
                    'meta_title' => $sitePage['meta_title'],
                    'meta_description' => $sitePage['meta_description'],
                    'status' => 'published',
                    'published_at' => now(),
                    'is_system_page' => true,
                    'indexable' => true,
                ]
            );
        }

        foreach ($pages as $page) {
            Page::firstOrCreate(
                ['slug' => $page['slug']],
                [
                    'title' => $page['title'],
                    'excerpt' => $page['excerpt'],
                    'body' => $page['body'],
                    'meta_title' => $page['title'].' — ABSID',
                    'meta_description' => $page['excerpt'],
                    'status' => $page['status'],
                    'published_at' => now(),
                    'is_system_page' => true,
                ]
            );
        }
    }

    private function seedFaqs(): void
    {
        $faqs = [
            ['membership', 'Who is eligible to join ABSID?', 'Membership is open to individuals and business entities actively engaged in, professionally connected with, or demonstrably interested in solar and renewable-energy products and services in Nigeria, subject to the ABSID Constitution and good character requirements, without bias to tribal or religious affiliation.'],
            ['membership', 'What are the official membership categories and fees?', 'Professional Membership: ₦2,000 application fee + ₦10,000 registration fee after approval (₦12,000 total). Associate Membership: ₦3,000 application fee + ₦10,000 registration fee after approval (₦13,000 total). Honorary Membership (by General Body conferral): ₦5,000 application fee + ₦10,000 registration fee after approval (₦15,000 total). All application fees are non-refundable.'],
            ['membership', 'When do I pay the ₦10,000 registration fee?', 'The one-time ₦10,000 registration fee is strictly payable only AFTER your completed application has been endorsed by two distinct Executive Council members and formally approved by the Executive Council (and conferred by the General Body for Honorary Membership).'],
            ['membership', 'How does the endorsement and approval process work?', 'After your application fee is verified, the General Secretary issues your official application form. Once submitted and screened, two distinct eligible Executive Council members must independently endorse your application before the Executive Council records its formal approval decision.'],
            ['verification', 'How can the public verify an ABSID member?', 'Visit the Verify Membership page and enter the member’s official Registration Number, certificate Verification Token, or scan the QR code on their ABSID certificate or membership ID card.'],
        ];

        foreach ($faqs as $idx => [$category, $q, $a]) {
            Faq::firstOrCreate(
                ['question' => $q],
                [
                    'category' => $category,
                    'answer' => $a,
                    'sort_order' => $idx + 1,
                    'is_published' => true,
                ]
            );
        }
    }
}
