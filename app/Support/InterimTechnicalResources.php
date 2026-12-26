<?php

namespace App\Support;

use App\Models\ResourceCategory;
use App\Models\TechnicalResource;

class InterimTechnicalResources
{
    /**
     * Seed one structured interim reference note per official ABSID technical resource category.
     * Uses firstOrCreate by slug so admin edits or replacements are never overwritten.
     */
    public static function seedAll(): void
    {
        $categories = ResourceCategory::all()->keyBy('slug');
        if ($categories->isEmpty()) {
            return;
        }

        $disclaimer = '<p><em><strong>Interim Reference Note:</strong> This guide is provided as general interim reference material for ABSID members and practitioners pending formal review and adoption by the ABSID Technical Committee. Always follow equipment manufacturer manuals and applicable Nigerian electrical and regulatory requirements on every project.</em></p>';

        foreach (self::definitions() as $item) {
            $category = $categories->get($item['category_slug']);
            if (! $category) {
                continue;
            }

            TechnicalResource::firstOrCreate(
                ['slug' => $item['slug']],
                [
                    'resource_category_id' => $category->id,
                    'title' => $item['title'],
                    'resource_type' => $item['resource_type'],
                    'summary' => $item['summary'],
                    'body' => $disclaimer.$item['body'],
                    'access_level' => 'public',
                    'author_name' => 'ABSID Knowledge Centre (Interim Reference)',
                    'source_attribution' => 'General solar industry reference pending formal ABSID Technical Committee adoption',
                    'tags' => $item['tags'],
                    'equipment' => $item['equipment'] ?? null,
                    'is_safety_critical' => false,
                    'review_status' => 'approved',
                    'approved_version' => 1,
                    'reviewed_at' => now(),
                    'published_at' => now()->subMinute(),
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
                'category_slug' => 'solar-pv-installation',
                'slug' => 'interim-solar-pv-array-site-survey-and-mounting-practices',
                'title' => 'Solar PV Array Site Survey, Mounting & Roof Installation Practices (Interim Note)',
                'resource_type' => 'checklist',
                'summary' => 'Field reference covering site shading assessment, panel orientation and tilt in Benue State, structural roof inspection, mounting rails, and weatherproof DC cable routing.',
                'tags' => 'pv-installation,mounting,site-survey,benue,cabling',
                'equipment' => 'PV Modules, Mounting Rails, MC4 Connectors',
                'body' => <<<'HTML'
<h2>1. Pre-Installation Site Survey</h2>
<ul>
    <li><strong>Shading Analysis:</strong> Inspect surrounding trees, water tanks, parapet walls, and neighboring buildings across morning, midday, and late-afternoon sun paths. Even partial cell shading on a single module can severely reduce an entire string's output.</li>
    <li><strong>Orientation &amp; Tilt (Benue State / North-Central Nigeria):</strong> At latitudes around 7°–8°N, orient arrays facing true South with a practical tilt angle of <strong>10°–15°</strong> to optimize annual yield while allowing rainwater runoff and self-cleaning during Harmattan dust seasons.</li>
    <li><strong>Roof Structural Integrity:</strong> Verify timber or steel rafters, purlins, and roofing sheets for rot, rust, or sag before adding array dead load and wind-uplift forces.</li>
</ul>
<h2>2. Mounting &amp; Mechanical Fixing</h2>
<ul>
    <li>Use corrosion-resistant anodized aluminum rails and stainless-steel or hot-dip galvanized fasteners; avoid dissimilar-metal contact that accelerates galvanic corrosion.</li>
    <li>Anchor brackets securely into structural rafters/purlins—never into thin roofing sheets alone—and seal every roof penetration with UV-resistant EPDM washers and weatherproof sealant.</li>
    <li>Maintain an airflow gap (typically 80–120 mm) beneath modules to minimize cell operating temperature and preserve efficiency.</li>
</ul>
<h2>3. DC Cabling &amp; Weatherproofing</h2>
<ul>
    <li>Use double-insulated, UV-resistant solar PV cable (e.g., 4 mm² or 6 mm² tinned copper) rated for outdoor DC voltage and temperature.</li>
    <li>Crimp genuine matching MC4 connectors with a dedicated crimping tool (never pliers), keep connectors off roof surfaces where rainwater pools, and form drip loops before conduit entry.</li>
    <li>Secure all exposed runs in UV-stabilized PVC/HDPE conduit or metal trunking with proper cable clips so no wire rests directly on hot metal roofing sheets.</li>
</ul>
HTML,
            ],
            [
                'category_slug' => 'electrical-safety',
                'slug' => 'interim-dc-and-ac-electrical-safety-for-solar-installers',
                'title' => 'DC & AC Electrical Safety Essentials for Solar Practitioners (Interim Note)',
                'resource_type' => 'article',
                'summary' => 'Core workplace electrical safety practices covering live DC arc hazards, lockout/tagout, PPE, DC/AC isolation, surge protection, and earthing for solar installations.',
                'tags' => 'electrical-safety,earthing,spd,ppe,loto',
                'equipment' => 'DC Isolators, SPDs, MCCBs, Earthing Rods',
                'body' => <<<'HTML'
<h2>1. Respecting Live DC Circuits</h2>
<ul>
    <li>Unlike AC power, DC current has no zero-crossing point and sustains intense electrical arcs if disconnected under load. <strong>Never unplug MC4 connectors under load</strong>; always open the dedicated DC isolator or PV breaker first.</li>
    <li>Remember that PV modules generate hazardous voltage whenever exposed to daylight—even when the inverter is switched off.</li>
</ul>
<h2>2. Personal Protective Equipment (PPE) &amp; Safe Work</h2>
<ul>
    <li>Use insulated VDE-rated hand tools, voltage-rated gloves when working on live terminals, safety eyewear, and non-conductive footwear.</li>
    <li>Remove rings, watches, and metallic necklaces before working near battery banks, where short-circuit currents can reach thousands of amperes.</li>
    <li>Apply Lockout/Tagout (LOTO) and verify zero voltage with a calibrated CAT III/IV multimeter before touching conductors.</li>
</ul>
<h2>3. Protection, Surge Arrestors &amp; Earthing</h2>
<ul>
    <li>Install dedicated <strong>DC-rated</strong> breakers/fuses on PV strings and battery banks (never substitute AC miniature circuit breakers for high-voltage DC isolation).</li>
    <li>Provide Type 1/Type 2 DC and AC Surge Protective Devices (SPDs), especially important in high-lightning regions across Benue State.</li>
    <li>Bond PV module frames, mounting rails, metallic enclosures, and inverter earth terminals cleanly to a tested earthing electrode system in accordance with applicable electrical safety standards.</li>
</ul>
HTML,
            ],
            [
                'category_slug' => 'battery-energy-storage',
                'slug' => 'interim-battery-bank-selection-installation-and-protection',
                'title' => 'Battery Energy Storage: Selection, Cabling & Protection (Interim Note)',
                'resource_type' => 'article',
                'summary' => 'Practical comparison of LiFePO4 lithium and tubular/AGM lead-acid batteries, BMS integration, parallel busbar wiring, ventilation, and overcurrent protection.',
                'tags' => 'battery,lifepo4,lead-acid,bms,storage',
                'equipment' => 'LiFePO4 Packs, Tubular Lead-Acid, DC Fuses, Busbars',
                'body' => <<<'HTML'
<h2>1. Choosing the Right Chemistry</h2>
<ul>
    <li><strong>Lithium Iron Phosphate (LiFePO4):</strong> High usable Depth of Discharge (80–90% DoD), long cycle life (3,000–6,000+ cycles), fast charging, built-in Battery Management System (BMS), and lower lifetime cost per kWh delivered.</li>
    <li><strong>Lead-Acid (Tubular Flooded / AGM / Gel):</strong> Lower initial purchase cost, but limit daily discharge to <strong>50% DoD</strong> to avoid rapid sulfation; tubular flooded cells require periodic distilled-water topping and well-ventilated placement.</li>
</ul>
<h2>2. Safe Bank Wiring &amp; Balancing</h2>
<ul>
    <li>Never mix batteries of different ages, brands, capacities, or chemistries in the same bank.</li>
    <li>For parallel strings, use <strong>equal-length, equal-gauge copper cables</strong> terminating on a properly rated DC busbar (or diagonal connection) so charge and discharge currents share evenly.</li>
    <li>Install a properly rated DC fuse or DC MCCB as close as possible to the positive battery terminal to protect cables against dead shorts.</li>
</ul>
<h2>3. Environment &amp; Commissioning Settings</h2>
<ul>
    <li>Mount batteries in a cool, dry, shaded, and ventilated room away from direct sun, rain, heat sources, and ignition sparks—high ambient temperatures sharply shorten battery life.</li>
    <li>Configure inverter/charge-controller bulk, absorption, float, and low-voltage disconnect parameters strictly to the battery manufacturer's datasheet (or enable BMS CAN/RS485 communication where supported).</li>
</ul>
HTML,
            ],
            [
                'category_slug' => 'inverters-and-charge-controllers',
                'slug' => 'interim-inverters-and-mppt-charge-controller-configuration',
                'title' => 'Selecting, Matching & Configuring Inverters and MPPT Controllers (Interim Note)',
                'resource_type' => 'article',
                'summary' => 'Guidance on matching solar arrays to MPPT voltage windows, sizing inverters for inductive surge loads, cooling clearance, and hybrid AC/DC integration.',
                'tags' => 'inverter,mppt,charge-controller,hybrid,power-electronics',
                'equipment' => 'Hybrid Inverters, MPPT Charge Controllers',
                'body' => <<<'HTML'
<h2>1. Inverter Selection &amp; Load Matching</h2>
<ul>
    <li>Always specify <strong>Pure Sine Wave</strong> inverters for modern homes, offices, medical equipment, and motor loads (refrigerators, borehole pumps, fans, air conditioners).</li>
    <li>Account for both continuous running watts (kW/kVA with power factor) and startup surge currents of inductive appliances (often 3× to 5× rated wattage).</li>
</ul>
<h2>2. Matching PV Arrays to MPPT Controllers</h2>
<ul>
    <li>Calculate string maximum open-circuit voltage (<strong>Voc</strong>) including a safety margin for cool early-morning ambient temperatures; string Voc must <strong>never</strong> exceed the controller/inverter maximum PV input voltage rating.</li>
    <li>Keep operating string voltage (<strong>Vmp</strong>) comfortably inside the controller's optimal MPPT tracking window under hot afternoon roof conditions.</li>
    <li>Prefer <strong>MPPT</strong> over PWM charge controllers for medium and large arrays to harvest up to 20–30% more energy and enable higher-voltage, lower-loss PV string cabling.</li>
</ul>
<h2>3. Installation Clearance &amp; Protection</h2>
<ul>
    <li>Mount inverters vertically on solid, non-combustible walls with at least 200–300 mm clearance around ventilation vents for uninterrupted fan airflow.</li>
    <li>Install an AC changeover / transfer switch and properly rated AC input and output breakers with Residual Current Devices (RCD/RCBO) where appropriate to protect occupants and prevent back-feeding utility lines.</li>
</ul>
HTML,
            ],
            [
                'category_slug' => 'system-design-and-sizing',
                'slug' => 'interim-step-by-step-solar-load-audit-and-system-sizing',
                'title' => 'Step-by-Step Solar Load Audit & System Sizing Reference (Interim Note)',
                'resource_type' => 'training_handout',
                'summary' => 'Structured methodology for auditing daily energy demand, estimating inverter capacity, sizing battery storage and PV arrays, and keeping cable voltage drop within limits.',
                'tags' => 'sizing,load-audit,voltage-drop,design,psh',
                'equipment' => 'Clamp Meter, Energy Meter, Sizing Worksheet',
                'body' => <<<'HTML'
<h2>1. Conduct an Accurate Energy &amp; Power Audit</h2>
<ul>
    <li>List every appliance to be powered on the inverter circuit, its rated wattage (W), quantity, and realistic daily operating hours (separate daytime vs. night-time usage).</li>
    <li><strong>Total Daily Energy (Wh/day)</strong> = Sum of (Watts × Quantity × Hours) for all loads.</li>
    <li><strong>Peak Simultaneous Power (W)</strong> = Sum of appliances that can run at the same time, plus starting surge allowance.</li>
</ul>
<h2>2. Size the Inverter, Battery &amp; PV Array</h2>
<ul>
    <li><strong>Inverter Capacity:</strong> Select an inverter continuous rating at least 25–30% above peak simultaneous load to avoid chronic overload trips and allow minor future growth.</li>
    <li><strong>Battery Storage (Wh):</strong> Divide night/autonomy energy need by (Inverter Efficiency ~0.88–0.92 × Allowed Depth of Discharge: 0.80 for LiFePO4 or 0.50 for Lead-Acid). Convert Wh to Ah by dividing by nominal bank voltage (12V, 24V, or 48V).</li>
    <li><strong>PV Array (Wp):</strong> Divide total daily Wh demand by (Peak Sun Hours × Overall System Derating Factor ~0.75). In Benue State, conservative design typically uses <strong>4.5–5.0 Peak Sun Hours/day</strong> to account for rainy-season cloud cover and Harmattan dust.</li>
</ul>
<h2>3. Cable Sizing &amp; Voltage Drop</h2>
<ul>
    <li>Keep DC cable voltage drop below <strong>2%</strong> between batteries and inverter, and below <strong>3%</strong> on PV array home runs to prevent wasted power and overheating.</li>
    <li>Choose higher DC system voltages (48V instead of 12V/24V) for systems above 3 kVA to reduce DC current, cable thickness, and resistive losses.</li>
</ul>
HTML,
            ],
            [
                'category_slug' => 'testing-and-commissioning',
                'slug' => 'interim-pre-energization-testing-and-commissioning-checklist',
                'title' => 'Pre-Energization Testing & Commissioning Checklist (Interim Note)',
                'resource_type' => 'checklist',
                'summary' => 'Step-by-step inspection, polarity and voltage verification, safe energization sequence, load testing, and client handover checklist.',
                'tags' => 'commissioning,testing,checklist,voc,handover',
                'equipment' => 'Digital Multimeter, DC Clamp Meter, Earth Tester',
                'body' => <<<'HTML'
<h2>1. Visual &amp; Mechanical Pre-Check</h2>
<ul>
    <li>Verify all mounting clamps, rails, roof flashings, conduit seals, and cable glands are tight and weatherproof.</li>
    <li>Confirm every breaker, isolator, SPD, and battery lug is properly torqued with zero loose strands or exposed copper.</li>
    <li>Check clear labeling on PV isolators, battery disconnects, AC distribution breakers, and warning placards.</li>
</ul>
<h2>2. Electrical Tests Before Energizing</h2>
<ul>
    <li>Measure each PV string's <strong>Open-Circuit Voltage (Voc)</strong> and verify correct polarity before connecting to the charge controller/inverter.</li>
    <li>Measure battery bank terminal voltage and verify polarity at the inverter DC input terminals.</li>
    <li>Confirm continuity of protective earth bonding across module frames, mounting structure, and enclosure earth bus.</li>
</ul>
<h2>3. Safe Energization &amp; Client Handover</h2>
<ul>
    <li>Energize in the manufacturer's recommended order—typically: <strong>(1) Battery Breaker → (2) Inverter Power On &amp; Parameter Setup → (3) PV Isolator On → (4) AC Grid/Generator Input → (5) AC Output Load Breakers</strong>.</li>
    <li>Verify PV charging current under sunlight, test automatic grid/inverter transfer, and confirm expected behavior under normal loads.</li>
    <li>Hand over system documentation, component serial numbers/warranties, circuit labels, and clear user guidance on safe load limits and emergency shutdown.</li>
</ul>
HTML,
            ],
            [
                'category_slug' => 'maintenance-and-troubleshooting',
                'slug' => 'interim-preventive-maintenance-and-common-fault-troubleshooting',
                'title' => 'Preventive Maintenance & Common Solar Fault Troubleshooting (Interim Note)',
                'resource_type' => 'maintenance',
                'summary' => 'Routine inspection intervals for Nigerian climates, Harmattan dust cleaning practices, thermal checks, and diagnostic steps for common solar system faults.',
                'tags' => 'maintenance,troubleshooting,harmattan,cleaning,diagnostics',
                'equipment' => 'Multimeter, Clamp Meter, Soft Brush, IR Thermometer',
                'body' => <<<'HTML'
<h2>1. Routine Preventive Maintenance</h2>
<ul>
    <li><strong>PV Array Cleaning:</strong> During dry Harmattan months in Benue State, dust layers can cut daily solar generation by 15–30%. Clean panels early in the morning (while glass is cool) using clean water and a soft non-abrasive brush—never harsh detergents or pressure washers.</li>
    <li><strong>Semi-Annual Electrical Inspection:</strong> Check terminal tightness, inspect MC4 connectors and cables for UV cracking or rodent damage, check SPD status indicator windows (replace if red/tripped), and clean inverter dust filters/fans.</li>
    <li><strong>Battery Care:</strong> For flooded tubular batteries, check electrolyte levels monthly and top up strictly with distilled/deionized water. For lithium systems, review BMS cell-balance and cycle logs periodically.</li>
</ul>
<h2>2. Quick Troubleshooting Guide</h2>
<ul>
    <li><strong>Low Daily Charging / Poor Backup:</strong> Check for new tree shading, dusty panels, tripped PV string fuses/breakers, loose MC4 plugs, or increased household load consumption.</li>
    <li><strong>Rapid Battery Drop at Night:</strong> Measure actual night-time load with a clamp meter, verify inverter charging cutoff voltages, and test individual batteries in series strings for a weak or sulfated cell.</li>
    <li><strong>Frequent Inverter Overload / High-Temp Trips:</strong> Inspect blocked cooling vents/failed fans, verify non-essential heavy loads (irons, kettles, water heaters) were not plugged into inverter sockets, and check ambient room ventilation.</li>
</ul>
HTML,
            ],
            [
                'category_slug' => 'environmental-sustainability',
                'slug' => 'interim-solar-waste-management-and-environmental-stewardship',
                'title' => 'Environmental Sustainability & Responsible Solar Waste Management (Interim Note)',
                'resource_type' => 'article',
                'summary' => 'Best practices for safe battery handling, responsible end-of-life recycling of lead-acid and lithium batteries, minimizing installation waste, and extending system lifespans.',
                'tags' => 'sustainability,recycling,environment,battery-disposal,e-waste',
                'body' => <<<'HTML'
<h2>1. Preventing Hazardous Battery Pollution</h2>
<ul>
    <li>Spent lead-acid batteries contain toxic lead and sulfuric acid that severely contaminate soil, water tables, and human health if dumped or broken open informally.</li>
    <li>Store decommissioned batteries upright in leak-proof trays on an impermeable surface, protect terminals against short circuits with insulating tape, and transfer them strictly to licensed battery recyclers or authorized take-back channels.</li>
    <li>Never dispose of swollen or damaged lithium-ion/LiFePO4 cells in ordinary municipal waste; isolate damaged packs in a dry, fire-safe area away from combustibles and coordinate proper e-waste handling.</li>
</ul>
<h2>2. Sustainable Installation Practices</h2>
<ul>
    <li>Designing systems properly with genuine, durable components is the single most effective environmental safeguard—premature battery or inverter failures double e-waste and client expenses.</li>
    <li>Leave client premises clean after installation: collect cable offcuts, cardboard, plastic film, and metal shavings for recycling or responsible disposal.</li>
</ul>
HTML,
            ],
            [
                'category_slug' => 'professional-ethics',
                'slug' => 'interim-professional-ethics-and-client-protection-guide',
                'title' => 'Professional Ethics, Transparent Quoting & Client Protection (Interim Note)',
                'resource_type' => 'article',
                'summary' => 'Core ethical expectations for ABSID solar engineers, installers, dealers, technicians, and consultants covering honesty, safety prioritization, fair dealing, and non-discrimination.',
                'tags' => 'ethics,professionalism,transparency,warranty,conduct',
                'body' => <<<'HTML'
<h2>1. Truthful Specification &amp; Honest Quoting</h2>
<ul>
    <li>Never mislabel, exaggerate, or falsify solar panel wattage, battery capacity/chemistry, cable gauge, or brand authenticity.</li>
    <li>Provide clients with clear, written Bills of Quantities (BoQ) detailing component brands, ratings, scope of work, expected daily energy capability, and genuine warranty terms.</li>
    <li>Manage expectations honestly—never promise an undersized solar system will run heavy appliances it cannot safely support.</li>
</ul>
<h2>2. Safety Over Shortcuts</h2>
<ul>
    <li>Never omit essential DC/AC protection (isolators, fuses, SPDs, proper earthing, or correct cable gauges) merely to undercut a competitor's price.</li>
    <li>Accept only projects within your technical competence, or collaborate with qualified ABSID peers and mentors on complex commercial or mini-grid installations.</li>
</ul>
<h2>3. Inclusive &amp; Collegial Industry Conduct</h2>
<ul>
    <li>Uphold ABSID's core objective to promote professionalism, competence, and ethical conduct among all members <strong>without bias to tribal or religious affiliations</strong>.</li>
    <li>Respect fellow practitioners, avoid disparaging remarks, honor supplier and client commitments, and cooperate constructively with Association guidance and standards initiatives.</li>
</ul>
HTML,
            ],
            [
                'category_slug' => 'technical-standards',
                'slug' => 'interim-overview-of-key-solar-pv-technical-standards',
                'title' => 'Overview of Key Solar PV & Electrical Technical Standards (Interim Note)',
                'resource_type' => 'article',
                'summary' => 'Reference orientation to widely used international PV module, inverter, battery, and electrical installation standards and how practitioners verify component datasheets.',
                'tags' => 'standards,iec,quality-assurance,datasheets,compliance',
                'body' => <<<'HTML'
<h2>1. Why Technical Standards Matter</h2>
<p>Compliance with recognized technical and quality assurance standards reduces fire hazards, improves energy reliability, protects client investments, and builds public trust in solar professionals across Benue State and Nigeria.</p>
<h2>2. Key Reference Standards in Solar PV Practice</h2>
<ul>
    <li><strong>PV Modules:</strong> IEC 61215 (design qualification &amp; type approval) and IEC 61730 (PV module safety qualification).</li>
    <li><strong>Inverters &amp; Power Converters:</strong> IEC 62109-1 / 62109-2 (safety of power converters used in PV power systems).</li>
    <li><strong>PV Installation &amp; Wiring:</strong> IEC 62548 (design requirements for PV arrays) and IEC 60364-7-712 (electrical installations of buildings — solar PV power supply systems).</li>
    <li><strong>Lithium Energy Storage:</strong> IEC 62619 / UN 38.3 (safety and transport requirements for secondary lithium cells and batteries).</li>
</ul>
<h2>3. Practical Quality Verification for Dealers &amp; Installers</h2>
<ul>
    <li>Request authentic manufacturer datasheets, serial number verification tools, and traceable warranty documentation from distributors before purchasing stock.</li>
    <li>Always verify applicable Nigerian national standards (SON) and electrical safety codes (NEMSA) relevant to the specific project class before execution.</li>
</ul>
HTML,
            ],
            [
                'category_slug' => 'business-development',
                'slug' => 'interim-building-a-sustainable-solar-business',
                'title' => 'Building a Sustainable Solar Installation & Dealership Business (Interim Note)',
                'resource_type' => 'article',
                'summary' => 'Practical business practices for solar dealers and contractors covering proposal writing, supply-chain due diligence, after-sales maintenance contracts, and leveraging ABSID verification.',
                'tags' => 'business,proposals,om-contracts,finance,growth',
                'body' => <<<'HTML'
<h2>1. Professional Proposals &amp; Lifecycle Value</h2>
<ul>
    <li>Present structured proposals showing not just upfront price, but also realistic fuel-generator cost savings, warranty periods, and total cost of ownership (TCO) over 5–10 years.</li>
    <li>Standardize written service agreements covering payment milestones, delivery timelines, site readiness responsibilities, and post-installation support.</li>
</ul>
<h2>2. Supply Chain &amp; Recurring Revenue</h2>
<ul>
    <li>Build direct relationships with reputable distributors and verify product authenticity to avoid costly warranty disputes caused by counterfeit panels or re-labeled batteries.</li>
    <li>Offer annual <strong>Operations &amp; Maintenance (O&amp;M)</strong> packages (panel cleaning, battery health audits, firmware/inverter checks) to generate predictable recurring income and long-term client loyalty.</li>
</ul>
<h2>3. Leveraging Your ABSID Standing</h2>
<ul>
    <li>Once registered, opt into the official <strong>ABSID Public Member Directory</strong> (/directory) and include your ABSID Registration Number and QR verification link on proposals so residential, commercial, and institutional clients can independently verify your membership standing.</li>
</ul>
HTML,
            ],
            [
                'category_slug' => 'industry-regulations',
                'slug' => 'interim-nigerian-solar-industry-regulatory-awareness',
                'title' => 'Nigerian Solar Industry Regulatory & Compliance Awareness (Interim Note)',
                'resource_type' => 'regulatory',
                'summary' => 'Informational overview of key Nigerian business, product quality, electrical inspection, and electricity-sector compliance areas for solar practitioners.',
                'tags' => 'regulations,nigeria,cac,compliance,awareness',
                'body' => <<<'HTML'
<h2>1. Business &amp; Corporate Registration</h2>
<ul>
    <li>Solar dealerships and contracting firms operating commercially should maintain proper business registration with the Corporate Affairs Commission (CAC) and keep basic tax and accounting records in order to qualify for institutional tenders and financing partnerships.</li>
</ul>
<h2>2. Technical, Product &amp; Sector Compliance Awareness</h2>
<ul>
    <li><strong>Product Quality Standards:</strong> Dealers and importers should verify that solar panels, batteries, inverters, and cables meet applicable Standards Organisation of Nigeria (SON) conformity requirements.</li>
    <li><strong>Electrical Installation Safety:</strong> Practitioners executing residential, commercial, or public electrical installations should stay informed of applicable Nigerian Electricity Management Services Agency (NEMSA) installation, certification, and inspection requirements.</li>
    <li><strong>Mini-Grids &amp; Grid Interconnection:</strong> Projects involving isolated/interconnected mini-grids or grid export must consult applicable Nigerian Electricity Regulatory Commission (NERC) and State electricity market regulations before deployment.</li>
</ul>
<p><em><strong>Note:</strong> This summary is for general awareness only and does not constitute legal advice or statutory regulatory accreditation. ABSID membership confirms professional association affiliation; always verify current statutory requirements directly with the relevant regulatory agency.</em></p>
HTML,
            ],
        ];
    }
}
