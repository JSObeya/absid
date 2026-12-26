<?php

namespace App\Support;

use App\Models\MediaItem;
use App\Models\TrainingProgramme;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class StarterTrainingAndGallery
{
    public static function seedAll(): void
    {
        self::seedTrainingProgrammes();
        self::seedGalleryItems();
    }

    public static function seedTrainingProgrammes(): void
    {
        foreach (self::trainingDefinitions() as $item) {
            TrainingProgramme::firstOrCreate(
                ['slug' => $item['slug']],
                [
                    'title' => $item['title'],
                    'type' => $item['type'],
                    'summary' => $item['summary'],
                    'description' => $item['description'],
                    'instructor_name' => $item['instructor_name'],
                    'venue' => $item['venue'],
                    'is_online' => $item['is_online'],
                    'starts_at' => Carbon::parse($item['starts_at'], 'Africa/Lagos')->utc(),
                    'ends_at' => Carbon::parse($item['ends_at'], 'Africa/Lagos')->utc(),
                    'capacity' => $item['capacity'],
                    'is_paid' => false,
                    'fee_kobo' => 0,
                    'status' => 'published',
                    'members_only' => false,
                ]
            );
        }
    }

    public static function seedGalleryItems(): void
    {
        $albumNames = [
            'Solar PV Installations',
            'Technical Workshops & Safety',
            'Energy Storage & Standards',
        ];

        $albumIds = [];
        foreach ($albumNames as $name) {
            $existing = DB::table('gallery_albums')->where('name', $name)->first();
            if ($existing) {
                $albumIds[$name] = $existing->id;
            } else {
                $albumIds[$name] = DB::table('gallery_albums')->insertGetId([
                    'name' => $name,
                    'published' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        foreach (self::galleryDefinitions() as $idx => $item) {
            $sourceFile = public_path('images/'.$item['file_path']);
            $bytes = is_file($sourceFile) ? (int) filesize($sourceFile) : 0;

            if (is_file($sourceFile) && ! Storage::disk('private')->exists($item['file_path'])) {
                Storage::disk('private')->put($item['file_path'], file_get_contents($sourceFile));
            }

            $albumId = $albumIds[$item['album']] ?? null;

            $media = MediaItem::firstOrCreate(
                ['file_path' => $item['file_path']],
                [
                    'gallery_album_id' => $albumId,
                    'clearance' => 'ABSID Interim Illustrative Gallery Asset',
                    'title' => $item['title'],
                    'caption' => $item['caption'],
                    'alt_text' => $item['alt_text'],
                    'album' => $item['album'],
                    'source' => 'ABSID Interim Illustrative Graphic',
                    'position' => $idx + 1,
                    'is_illustrative' => true,
                    'is_published' => true,
                    'mime' => 'image/jpeg',
                    'bytes' => $bytes,
                ]
            );

            if ($albumId) {
                DB::table('gallery_albums')
                    ->where('id', $albumId)
                    ->whereNull('cover_id')
                    ->update(['cover_id' => $media->id, 'updated_at' => now()]);
            }
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function trainingDefinitions(): array
    {
        return [
            [
                'slug' => 'q1-2027-routine-solar-pv-installer-training-makurdi',
                'title' => 'Q1 2027 Routine Solar PV Installer Training: Rooftop Mounting & Safe DC Wiring',
                'type' => 'installer_training',
                'starts_at' => '2027-01-21 09:00:00',
                'ends_at' => '2027-01-21 16:00:00',
                'venue' => 'Makurdi, Benue State (Provisional Q1 2027 Schedule — Exact Venue TBA)',
                'is_online' => false,
                'instructor_name' => 'ABSID Technical Training Faculty (TBA)',
                'capacity' => 40,
                'summary' => 'Practical routine installer training covering site shading assessment, structural roof anchoring, UV-rated PV cable routing, MC4 crimping, and safe string wiring.',
                'description' => "Provisional Q1 2027 Programme (Editable by ABSID Training Officers).\n\nDesigned to build hands-on competence and minimize installation hazards across Benue State. Topics include roof structural inspection, south-facing array orientation (10°–15° tilt), aluminum rail fastening, drip loops, conduit sealing, and DC string polarity checks.",
            ],
            [
                'slug' => 'q1-2027-electrical-safety-awareness-dc-arc-earthing-spd',
                'title' => 'Safety Awareness Session: DC Arc Prevention, Earthing & Lightning Surge Protection',
                'type' => 'safety_awareness',
                'starts_at' => '2027-02-04 10:00:00',
                'ends_at' => '2027-02-04 13:00:00',
                'venue' => 'Online Live Session (Link Issued to Registered Participants)',
                'is_online' => true,
                'instructor_name' => 'ABSID Electrical Safety Panel (TBA)',
                'capacity' => 100,
                'summary' => 'Interactive safety awareness session addressing live DC arc hazards, lockout/tagout, PPE, DC isolators, Type 1/2 surge arrestors, and protective earth bonding.',
                'description' => "Provisional Q1 2027 Programme (Editable by ABSID Training Officers).\n\nFocused on reducing fire and shock risks in residential and commercial PV deployments. Participants review DC vs. AC arc behavior, proper breaker/fuse selection, SPD coordination for Benue storm seasons, and safe rooftop work practices.",
            ],
            [
                'slug' => 'q1-2027-technical-workshop-lifepo4-battery-and-hybrid-inverters',
                'title' => 'Technical Workshop: LiFePO4 Battery Storage, BMS Setup & Hybrid Inverter Sizing',
                'type' => 'workshop',
                'starts_at' => '2027-02-18 09:00:00',
                'ends_at' => '2027-02-18 16:00:00',
                'venue' => 'Makurdi, Benue State (Provisional Q1 2027 Schedule — Exact Venue TBA)',
                'is_online' => false,
                'instructor_name' => 'ABSID Technical Training Faculty (TBA)',
                'capacity' => 35,
                'summary' => 'Deep-dive technical workshop on load auditing, hybrid inverter configuration, MPPT voltage window matching, BMS CAN/RS485 communication, and equal-length busbar wiring.',
                'description' => "Provisional Q1 2027 Programme (Editable by ABSID Training Officers).\n\nCovers real-world residential and SME system sizing, comparing LiFePO4 and tubular lead-acid storage economics, setting charge/discharge cutoffs, and preventing voltage drop or premature battery failure.",
            ],
            [
                'slug' => 'q1-2027-installer-refresher-course-testing-and-commissioning',
                'title' => 'Installer Refresher Course: Pre-Energization Testing, Commissioning & Diagnostics',
                'type' => 'refresher_course',
                'starts_at' => '2027-03-04 09:30:00',
                'ends_at' => '2027-03-04 15:30:00',
                'venue' => 'Makurdi / Gboko Corridor, Benue State (Provisional — Exact Venue TBA)',
                'is_online' => false,
                'instructor_name' => 'ABSID Technical Training Faculty (TBA)',
                'capacity' => 40,
                'summary' => 'Refresher course for practicing installers and technicians covering Voc/Isc measurements, earth resistance checks, safe energization sequences, and structured troubleshooting.',
                'description' => "Provisional Q1 2027 Programme (Editable by ABSID Training Officers).\n\nEquips practicing technicians with repeatable commissioning checklists, multimeter and clamp-meter diagnostic workflows, Harmattan maintenance routines, and professional client handover documentation.",
            ],
            [
                'slug' => 'q1-2027-absid-mentorship-programme-cohort-kickoff',
                'title' => 'Q1 2027 Mentorship Programme: Pairing Experienced Solar Engineers with Emerging Technicians',
                'type' => 'mentorship',
                'starts_at' => '2027-03-18 11:00:00',
                'ends_at' => '2027-03-18 14:00:00',
                'venue' => 'Online & ABSID Secretariat Hybrid Session',
                'is_online' => true,
                'instructor_name' => 'ABSID Capacity Building Committee (TBA)',
                'capacity' => 50,
                'summary' => 'Structured mentorship kickoff connecting seasoned solar engineers and business owners with apprentices, technicians, and students for guided field competence and ethical growth.',
                'description' => "Provisional Q1 2027 Programme (Editable by ABSID Training Officers).\n\nSupports ABSID's objective to facilitate professional development, mentorship, and knowledge exchange across all industry participants without bias to tribal or religious affiliation.",
            ],
            [
                'slug' => 'q1-2027-industry-seminar-quality-assurance-and-professional-ethics',
                'title' => 'Q1 2027 Industry Seminar: Quality Assurance, Genuine Component Sourcing & Professional Ethics',
                'type' => 'seminar',
                'starts_at' => '2027-03-27 10:00:00',
                'ends_at' => '2027-03-27 14:00:00',
                'venue' => 'Makurdi, Benue State (Provisional Q1 2027 Schedule — Exact Venue TBA)',
                'is_online' => false,
                'instructor_name' => 'ABSID Standards & Ethics Panel (TBA)',
                'capacity' => 60,
                'summary' => 'Open industry seminar for dealers, contractors, and stakeholders on datasheet verification, avoiding counterfeit solar products, honest client quoting, and public trust.',
                'description' => "Provisional Q1 2027 Programme (Editable by ABSID Training Officers).\n\nBrings together solar dealers, installers, and customers to discuss transparent Bills of Quantities, warranty integrity, IEC/SON quality awareness, and responsible solar waste management.",
            ],
        ];
    }

    /**
     * @return array<int, array<string, string>>
     */
    public static function galleryDefinitions(): array
    {
        return [
            [
                'file_path' => 'gallery/gallery_rooftop_pv_array.jpg',
                'album' => 'Solar PV Installations',
                'title' => 'Commercial Rooftop Solar PV Array (Illustrative)',
                'caption' => 'Illustrative representation of a south-facing commercial rooftop solar photovoltaic array mounted on anodized rails.',
                'alt_text' => 'Illustrative commercial rooftop solar photovoltaic panel installation under golden sun',
            ],
            [
                'file_path' => 'gallery/gallery_installer_training_lab.jpg',
                'album' => 'Technical Workshops & Safety',
                'title' => 'Hands-On Solar Installer Training Bench (Illustrative)',
                'caption' => 'Illustrative training bench concept featuring test PV module, MPPT controller, and protective circuit breakers.',
                'alt_text' => 'Illustrative hands-on solar installer training bench with MPPT controller and switchgear',
            ],
            [
                'file_path' => 'gallery/gallery_dc_protection_panel.jpg',
                'album' => 'Technical Workshops & Safety',
                'title' => 'DC Isolator, SPD & Earthing Protection Layout (Illustrative)',
                'caption' => 'Illustrative switchgear layout demonstrating PV fuses, DC MCB, Type 1/2 SPD, isolator switch, and protective earth busbar.',
                'alt_text' => 'Illustrative solar electrical protection panel with DC breakers, SPD, and earthing bar',
            ],
            [
                'file_path' => 'gallery/gallery_lithium_storage_room.jpg',
                'album' => 'Energy Storage & Standards',
                'title' => 'Ventilated LiFePO4 Battery & Hybrid Inverter Setup (Illustrative)',
                'caption' => 'Illustrative indoor storage setup showing wall-mounted LiFePO4 lithium battery packs paired with a hybrid inverter.',
                'alt_text' => 'Illustrative hybrid solar inverter connected to three stacked LiFePO4 battery modules',
            ],
            [
                'file_path' => 'gallery/gallery_solar_mini_grid.jpg',
                'album' => 'Solar PV Installations',
                'title' => 'Community Solar Mini-Grid Concept (Illustrative)',
                'caption' => 'Illustrative representation of ground-mounted solar PV rows powering a rural community electrification hub.',
                'alt_text' => 'Illustrative community solar mini-grid array and powerhouse hub',
            ],
            [
                'file_path' => 'gallery/gallery_commissioning_diagnostics.jpg',
                'album' => 'Energy Storage & Standards',
                'title' => 'PV Array Testing & Commissioning Audit (Illustrative)',
                'caption' => 'Illustrative commissioning audit highlighting DC open-circuit voltage verification and pre-energization safety checklists.',
                'alt_text' => 'Illustrative digital multimeter reading DC voltage alongside a solar commissioning checklist',
            ],
        ];
    }
}
