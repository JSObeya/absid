<?php

namespace App\Support;

use App\Models\Post;

class StarterNewsPosts
{
    /**
     * Seed authentic, non-fabricated ABSID news, public safety campaigns, and solar industry updates.
     * Uses firstOrCreate by slug so admin edits or replacements are never overwritten.
     */
    public static function seedAll(): void
    {
        foreach (self::definitions() as $idx => $item) {
            Post::firstOrCreate(
                ['slug' => $item['slug']],
                [
                    'title' => $item['title'],
                    'category' => $item['category'],
                    'excerpt' => $item['excerpt'],
                    'body' => $item['body'],
                    'featured_image' => $item['featured_image'],
                    'featured_image_alt' => $item['featured_image_alt'],
                    'tags' => $item['tags'],
                    'is_featured' => $item['is_featured'] ?? false,
                    'status' => 'published',
                    'indexable' => true,
                    'meta_title' => $item['title'].' — ABSID',
                    'meta_description' => $item['excerpt'],
                    'published_at' => now()->subDays($idx)->subMinutes(10),
                ]
            );
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function definitions(): array
    {
        return [
            [
                'slug' => 'absid-digital-membership-portal-and-online-verification-live',
                'title' => 'ABSID Digital Membership Portal & Online Verification Service Now Live',
                'category' => 'announcement',
                'is_featured' => true,
                'featured_image' => 'images/news/solar-portal-verification.jpg',
                'featured_image_alt' => 'Illustrative solar photovoltaic array and membership verification graphic for ABSID',
                'tags' => 'portal,membership,verification,benue,solar',
                'excerpt' => 'Solar engineers, installers, dealers, technicians, and consultants can now register online, track applications, and verify active ABSID membership standing through absid.org.',
                'body' => <<<'HTML'
<p>The Association of Benue Solar Installers and Dealers (ABSID) digital website and membership portal is now open at <strong>absid.org</strong>, providing a transparent, structured online workflow for prospective applicants, registered members, and the general public.</p>
<h3>What Prospective Applicants Can Do Online</h3>
<ul>
    <li><strong>Review Official Criteria &amp; Fees:</strong> Inspect the Association's Vision, Mission, Objectives, Eligibility criteria, and Membership Categories (Professional, Associate, and Honorary) on the <a href="/membership">Membership page</a>.</li>
    <li><strong>Apply &amp; Resume Anytime:</strong> Create an account at <a href="/apply">/apply</a>, settle the non-refundable application fee via Paystack or Direct Bank Transfer, and complete the official fillable ABSID Membership Application Form with automatic progress saving—or download and upload a signed PDF copy.</li>
    <li><strong>Track Application Progress:</strong> Monitor preliminary screening, two-executive endorsements, Executive Council decision, and registration completion online.</li>
</ul>
<h3>Public Membership Verification for Clients</h3>
<p>Homeowners, institutions, and corporate clients can visit <a href="/verify">absid.org/verify</a> to confirm an installer's or dealer's active ABSID standing using their official Registration Number, Certificate Number, or QR Verification Code.</p>
HTML,
            ],
            [
                'slug' => 'why-dc-isolators-surge-protection-and-earthing-save-lives',
                'title' => 'Why Proper DC Isolators, Surge Protection & Earthing Save Lives in Solar Installations',
                'category' => 'safety_campaign',
                'is_featured' => false,
                'featured_image' => 'images/news/solar-electrical-safety.jpg',
                'featured_image_alt' => 'Illustrative solar electrical distribution panel showing DC isolator, SPD, and earthing symbol',
                'tags' => 'safety,dc-isolator,spd,earthing,lightning',
                'excerpt' => 'Omitting DC protection or proper earthing to cut project costs puts homes and technicians at serious fire and shock risk. Here is why protective switchgear is non-negotiable.',
                'body' => <<<'HTML'
<p>As solar PV adoption grows rapidly across Benue State and Nigeria, technical safety must remain the foundation of every residential and commercial installation. Cutting corners on protective switchgear may reduce an upfront quote slightly, but it exposes property owners and technicians to severe electrical hazards.</p>
<h3>Three Non-Negotiable Safety Components</h3>
<ol>
    <li><strong>Dedicated DC Isolators &amp; DC-Rated Breakers:</strong> Direct current arcs do not self-extinguish easily. Proper DC-rated isolators and fuses allow safe shutdown during maintenance or emergencies without hazardous arcing.</li>
    <li><strong>DC &amp; AC Surge Protective Devices (SPDs):</strong> Seasonal thunderstorms and lightning strikes in North-Central Nigeria induce high-voltage surges along rooftop PV cables and utility lines. Properly installed Type 1/Type 2 SPDs divert transient energy safely away from expensive inverters and appliances.</li>
    <li><strong>Verified Earthing &amp; Bonding:</strong> Bonding PV module frames, metallic mounting rails, and inverter enclosures to a tested earth electrode helps prevent dangerous touch voltages during insulation faults.</li>
</ol>
<p>Clients should always request a written Bill of Quantities listing protective switchgear, and practitioners are encouraged to consult the ABSID <a href="/resources">Technical Resources &amp; Knowledge Centre</a> for practical safety checklists.</p>
HTML,
            ],
            [
                'slug' => 'lifepo4-lithium-vs-tubular-lead-acid-batteries-guide',
                'title' => 'LiFePO4 Lithium vs. Tubular Lead-Acid Batteries: Making the Right Choice for Nigerian Homes & Businesses',
                'category' => 'industry_update',
                'is_featured' => false,
                'featured_image' => 'images/news/battery-energy-storage.jpg',
                'featured_image_alt' => 'Illustrative modern stacked LiFePO4 lithium battery energy storage modules',
                'tags' => 'battery,lifepo4,lead-acid,energy-storage,industry-update',
                'excerpt' => 'Comparing usable capacity, cycle life, charging speed, ambient heat tolerance, and true lifecycle cost between LiFePO4 lithium packs and tubular lead-acid batteries.',
                'body' => <<<'HTML'
<p>Battery storage represents one of the largest investments in any off-grid or hybrid solar system. Choosing between Lithium Iron Phosphate (LiFePO4) and flooded tubular lead-acid batteries requires looking beyond sticker price to true cost per kilowatt-hour delivered.</p>
<h3>Key Practical Differences</h3>
<ul>
    <li><strong>Usable Depth of Discharge (DoD):</strong> Quality LiFePO4 batteries typically allow 80–90% daily discharge, whereas lead-acid banks should be limited to 50% DoD to avoid premature sulfation.</li>
    <li><strong>Cycle Life &amp; Replacement Frequency:</strong> Under proper BMS configuration and ventilation, LiFePO4 banks commonly deliver 3,000–6,000+ cycles compared with roughly 800–1,500 cycles for well-maintained tubular lead-acid batteries.</li>
    <li><strong>Charging Efficiency &amp; Maintenance:</strong> LiFePO4 packs charge faster during short sunny windows and require no distilled-water topping. Flooded tubular batteries remain viable for budget-constrained projects when kept strictly ventilated, topped with distilled water, and never deeply over-discharged.</li>
</ul>
<p>Regardless of chemistry, correct inverter charge settings, equal-length busbar wiring, DC overcurrent protection, and a cool shaded battery room remain essential for long service life.</p>
HTML,
            ],
            [
                'slug' => 'harmattan-dust-and-peak-solar-harvest-maintenance-tips',
                'title' => 'Harmattan Dust & Peak Solar Harvest: Simple Care Habits to Keep Solar Panels Performing',
                'category' => 'industry_update',
                'is_featured' => false,
                'featured_image' => 'images/news/harmattan-panel-maintenance.jpg',
                'featured_image_alt' => 'Illustrative clean solar photovoltaic array angled toward golden morning sun',
                'tags' => 'maintenance,harmattan,cleaning,solar-yield,benue',
                'excerpt' => 'Fine dry-season dust across Benue State can quietly cut solar panel output by 15% to 30%. Follow these safe, simple seasonal care habits to protect your system yield.',
                'body' => <<<'HTML'
<p>During the dry Harmattan season across Makurdi, Gboko, Otukpo, and surrounding Benue communities, airborne dust settles steadily onto rooftop PV arrays. Even a thin uniform film of dust scatters sunlight and reduces daily battery recharging—often making owners suspect a faulty inverter when the panels simply need safe cleaning.</p>
<h3>Safe Cleaning Best Practices</h3>
<ul>
    <li><strong>Clean Early in the Morning:</strong> Wash panels before sunrise or in early morning while the tempered glass is cool. Pouring cold water onto scorching midday panels risks thermal glass shock.</li>
    <li><strong>Use Soft Tools &amp; Clean Water:</strong> Gently rinse dust away with clean water and a soft sponge or non-abrasive telescopic brush. Never use harsh detergents, metal scrapers, or high-pressure washers that can damage anti-reflective coatings and frame seals.</li>
    <li><strong>Prioritize Roof Safety:</strong> Never step directly on solar panel glass or climb steep roofs without proper fall protection. Schedule periodic preventive maintenance with a qualified solar technician who can also check connectors, SPDs, and inverter cooling vents.</li>
</ul>
HTML,
            ],
            [
                'slug' => 'five-common-solar-sizing-mistakes-causing-battery-failure',
                'title' => 'Five Common Solar Sizing Mistakes That Cause Premature Battery Failure',
                'category' => 'technical_article',
                'is_featured' => false,
                'featured_image' => 'images/news/solar-sizing-design.jpg',
                'featured_image_alt' => 'Illustrative solar PV system sizing blueprint and daily load graph',
                'tags' => 'sizing,system-design,batteries,engineering,technical-article',
                'excerpt' => 'Most early battery failures trace back to avoidable design errors rather than defective equipment. Review these five critical sizing mistakes every installer should prevent.',
                'body' => <<<'HTML'
<p>When a solar battery bank fails within its first year, the root cause is frequently system design rather than manufacturing defects. Careful load auditing and engineering discipline protect both client satisfaction and installer reputation.</p>
<h3>Five Mistakes to Avoid</h3>
<ol>
    <li><strong>Under-Sizing the PV Array:</strong> Installing a large battery bank with too few solar panels guarantees chronic undercharging—especially during cloudy rainy-season weeks—rapidly degrading battery health.</li>
    <li><strong>Ignoring Inverter Idle &amp; Efficiency Losses:</strong> Every inverter consumes standby power and has conversion losses; sizing calculations must account for realistic derating (~0.75–0.80 overall).</li>
    <li><strong>Overlooking Unplanned Heavy Loads:</strong> Failing to separate dedicated inverter sockets from heavy heating appliances (electric irons, boiling rings, water heaters) triggers frequent overloads and deep discharges.</li>
    <li><strong>Excessive DC Cable Voltage Drop:</strong> Undersized or overly long battery cables cause heat loss and premature low-voltage inverter cutoffs even when batteries still hold charge.</li>
    <li><strong>Mixing Old and New Batteries:</strong> Adding a brand-new battery into an aged series/parallel string drags the new cell down to the weakest battery's level.</li>
</ol>
<p>Explore the step-by-step sizing worksheet inside ABSID's <a href="/resources">Technical Resources</a> section for detailed formulas.</p>
HTML,
            ],
            [
                'slug' => 'how-clients-spot-genuine-solar-components-and-verify-installers',
                'title' => 'How Clients Can Spot Genuine Solar Components & Verify Their Installer Online',
                'category' => 'news',
                'is_featured' => false,
                'featured_image' => 'images/news/verified-solar-quality.jpg',
                'featured_image_alt' => 'Illustrative close-up of quality monocrystalline solar cells with verification seal',
                'tags' => 'quality,verification,consumers,installers,standards',
                'excerpt' => 'Practical consumer checklist for evaluating solar quotations, confirming authentic datasheets and warranties, and checking installer standing through ABSID online verification.',
                'body' => <<<'HTML'
<p>Investing in solar power should deliver years of quiet, reliable electricity. Yet counterfeit panels, exaggerated battery ratings, and unverified workmanship remain major frustrations for homeowners and businesses.</p>
<h3>Four Steps Before You Pay for a Solar Installation</h3>
<ul>
    <li><strong>Request a Detailed Written Quotation:</strong> Every serious practitioner should specify exact panel wattage and brand, inverter kVA/kW rating, battery chemistry and usable kWh, cable gauges, protective switchgear (DC breakers, SPDs, earthing), and clear warranty terms.</li>
    <li><strong>Ask for Authentic Datasheets &amp; Serial Numbers:</strong> Reputable brands provide verifiable serial numbers, clear specifications printed under the panel glass laminate, and traceable distributor warranties.</li>
    <li><strong>Confirm After-Sales Support:</strong> Clarify commissioning handover procedures, routine maintenance intervals, and how warranty claims are handled.</li>
    <li><strong>Verify ABSID Membership Standing:</strong> Before hiring a practitioner who claims ABSID affiliation, check their official Registration Number or QR code at <a href="/verify">absid.org/verify</a> or browse approved listings in the <a href="/directory">Professional Member Directory</a>.</li>
</ul>
HTML,
            ],
        ];
    }
}
