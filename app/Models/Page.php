<?php

namespace App\Models;

use App\Services\Security\HtmlSanitizerService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Page extends Model
{
    use SoftDeletes;
    public const SITE_PAGE_ROUTES = [
        'home' => 'home',
        'about' => 'about',
        'membership' => 'membership.info',
        'directory' => 'directory.index',
        'verify' => 'verify.index',
        'training' => 'training.index',
        'resources' => 'resources.index',
        'news' => 'news.index',
        'gallery' => 'gallery.index',
        'partners' => 'partners.index',
        'welfare' => 'welfare.public',
        'contact' => 'contact.show',
    ];

    protected $fillable = [
        'reviewer_id', 'expires_at', 'template', 'indexable', 'social_image_id',
        'title', 'slug', 'excerpt', 'body', 'meta_title', 'meta_description',
        'status', 'published_at', 'scheduled_at', 'is_system_page', 'created_by', 'approved_by',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime', 'published_at' => 'datetime',
            'scheduled_at' => 'datetime',
            'is_system_page' => 'boolean',
            'indexable' => 'boolean',
        ];
    }

    public function isPublished(): bool
    {
        return (! $this->expires_at || $this->expires_at->isFuture()) && $this->status === 'published'
            && ($this->published_at === null || $this->published_at->isPast());
    }

    public function scopeUnexpired($query)
    {
        return $query->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    public function isSitePage(): bool
    {
        return array_key_exists($this->slug, self::SITE_PAGE_ROUTES);
    }

    public function publicUrl(): string
    {
        if ($this->isSitePage()) {
            return route(self::SITE_PAGE_ROUTES[$this->slug]);
        }

        return route('page.show', $this->slug);
    }

    public function publicPath(): string
    {
        if ($this->isSitePage()) {
            return route(self::SITE_PAGE_ROUTES[$this->slug], [], false) ?: '/';
        }

        return '/p/'.$this->slug;
    }

    public function sanitizedBody(): string
    {
        return app(HtmlSanitizerService::class)->sanitize($this->body);
    }

    public static function publishedBySlug(string $slug): ?self
    {
        return static::query()
            ->where('slug', $slug)
            ->unexpired()
            ->where('status', 'published')
            ->where(fn ($q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()))
            ->first();
    }

    /**
     * Authoritative default records for all core public website pages.
     *
     * @return array<int, array{slug: string, title: string, excerpt: string, body: string, meta_title: string, meta_description: string}>
     */
    public static function sitePageDefinitions(): array
    {
        return [
            [
                'slug' => 'home',
                'title' => 'Powering a Sustainable Future Through Professional Excellence.',
                'excerpt' => 'The Association of Benue Solar Installers and Dealers (ABSID) unites solar-energy engineers, installers, dealers, technicians, consultants, and industry stakeholders to advance technical safety, competence, and responsible renewable-energy growth.',
                'body' => '',
                'meta_title' => 'ABSID — Association of Benue Solar Installers and Dealers',
                'meta_description' => 'Official portal of the Association of Benue Solar Installers and Dealers (ABSID) — promoting sustainable renewable-energy access, technical standards, training, and verified membership.',
            ],
            [
                'slug' => 'about',
                'title' => 'Association of Benue Solar Installers and Dealers (ABSID)',
                'excerpt' => 'Vision, Mission, Objectives, and Membership Criteria of the Association — uniting solar-energy professionals, practitioners, and businesses for capacity building, technical standards advancement, and professional development for responsible industry growth.',
                'body' => '',
                'meta_title' => 'About ABSID — Association of Benue Solar Installers and Dealers',
                'meta_description' => 'Official Vision, Mission, Objectives, and Membership Criteria of the Association of Benue Solar Installers and Dealers (ABSID).',
            ],
            [
                'slug' => 'membership',
                'title' => 'Membership & Registration',
                'excerpt' => 'Vision, Mission, Objectives, and Membership Criteria of the Association — Eligibility, Membership Categories, Fees, and Registration Procedure.',
                'body' => '<h3>Eligibility</h3><ol><li>Membership shall be open to individuals and business entities actively engaged in, professionally connected with, or demonstrably interested in solar and renewable-energy products and services in Nigeria, subject to the requirements of this Constitution.</li><li>An applicant seeking Professional Membership shall demonstrate relevant engagement in the solar or renewable-energy sector and provide such evidence of business, professional practice, training or sector involvement as the Association may reasonably require. Associate and Honorary Membership shall be subject to the requirements applicable to their respective categories.</li><li>An applicant must be of good character and shall be subject to the admission and disciplinary provisions of this Constitution.</li></ol><h3>Membership Categories</h3><p>Membership of the Association shall consist of the following three categories:</p><ol><li><strong>Professional Members:</strong> Persons actively engaged in the solar energy industry with recognized competence, including Solar Engineers, Dealers, Installers, Technicians, and Consultants.</li><li><strong>Associate Members:</strong> Individuals, institutions, students, researchers, investors, manufacturers, and suppliers relevant to the sector who do not qualify as Professional Members.</li><li><strong>Honorary Members:</strong> Distinguished individuals who have rendered exceptional service to the solar sector or the Association, conferred by the General Body.</li></ol><h3>Admission and Registration Procedure</h3><ol><li><strong>Application Form:</strong> An intending member shall obtain an official Application Form from the General Secretary upon payment of a non-refundable application fee specified for their category (Professional Member: ₦2,000.00; Associate Member: ₦3,000.00; Honorary Member: ₦5,000.00).</li><li><strong>Endorsement:</strong> The completed application form must be duly endorsed and signed by any two (2) members of the executive council, and reviewed upon submission by the executive council for approval.</li><li><strong>Registration Fee:</strong> Upon approval, the applicant shall pay a one-time Registration Fee of Ten Thousand Naira (₦10,000.00) for all membership categories.</li></ol><p><strong>Documentation:</strong> Every fully registered member shall be issued an official Registration Number, Certificate of Membership, and Identification Card.</p>',
                'meta_title' => 'Membership & Registration — Eligibility, Categories & Fees — ABSID',
                'meta_description' => 'Official ABSID membership eligibility, categories (Professional, Associate, Honorary), fee schedule, and admission procedure.',
            ],
            [
                'slug' => 'directory',
                'title' => 'Professional Member Directory',
                'excerpt' => 'Search verified ABSID members who have explicitly opted into public listing and received administrative listing approval.',
                'body' => '<p><strong>Directory Notice:</strong> Listings confirm active ABSID membership standing. Clients should independently confirm project-specific licensing, technical qualifications, and commercial terms with practitioners.</p>',
                'meta_title' => 'Professional Member Directory — ABSID',
                'meta_description' => 'Search verified solar engineers, installers, dealers, technicians, and consultants registered with ABSID.',
            ],
            [
                'slug' => 'verify',
                'title' => 'Verify an ABSID Member',
                'excerpt' => 'Confirm active membership and certificate validity using an official ABSID Registration Number, Certificate Number, or QR Verification Token.',
                'body' => '<p><strong>Notice:</strong> Public verification displays only approved membership standing and certificate validity. Private personal data is protected under ABSID privacy controls. ABSID membership confirms professional association affiliation and does not constitute a government licence or regulatory accreditation unless independently stated.</p>',
                'meta_title' => 'Verify ABSID Membership — Public Verification Portal',
                'meta_description' => 'Verify active ABSID membership registration numbers, certificates, and QR tokens online.',
            ],
            [
                'slug' => 'training',
                'title' => 'Training, Refresher Courses & Events',
                'excerpt' => 'Routine installer training, technical workshops, safety awareness sessions, and mentorship programmes promoting safe, competent solar deployment.',
                'body' => '',
                'meta_title' => 'Training, Workshops & Events — ABSID',
                'meta_description' => 'Upcoming ABSID installer training, technical workshops, refresher courses, and solar industry events.',
            ],
            [
                'slug' => 'resources',
                'title' => 'Technical Resources & Knowledge Centre',
                'excerpt' => 'Structured renewable-energy guides covering Solar PV installation, electrical safety, battery storage, system design, testing, maintenance, and professional ethics.',
                'body' => '',
                'meta_title' => 'Technical Resources & Knowledge Centre — ABSID',
                'meta_description' => 'Reviewed solar PV technical guides, safety checklists, and renewable-energy knowledge resources from ABSID.',
            ],
            [
                'slug' => 'news',
                'title' => 'News, Announcements & Industry Updates',
                'excerpt' => 'Official association notices, training updates, safety campaigns, and renewable-energy industry news.',
                'body' => '',
                'meta_title' => 'News & Announcements — ABSID',
                'meta_description' => 'Latest official ABSID news, public announcements, safety notices, and solar industry updates.',
            ],
            [
                'slug' => 'gallery',
                'title' => 'Media Gallery',
                'excerpt' => 'Authentic uploaded association photographs and approved media. Any illustrative imagery is clearly labeled.',
                'body' => '',
                'meta_title' => 'Media Gallery — ABSID',
                'meta_description' => 'Official photo albums and approved media gallery of the Association of Benue Solar Installers and Dealers (ABSID).',
            ],
            [
                'slug' => 'partners',
                'title' => 'Stakeholders & Partnerships',
                'excerpt' => 'Promoting collaboration between the solar industry, regulators, professional bodies, financial institutions, Government, and academia. Only formally approved partnerships are displayed below.',
                'body' => '',
                'meta_title' => 'Stakeholders & Partnerships — ABSID',
                'meta_description' => 'Approved stakeholders, institutional partners, and industry collaborations with ABSID.',
            ],
            [
                'slug' => 'welfare',
                'title' => 'Social Welfare & Member Support',
                'excerpt' => 'In line with ABSID’s core objective to provide financial assistance, social welfare support, and relief to members, the Association maintains a strictly confidential internal welfare administration workflow for active registered members.',
                'body' => '<p><strong>Confidentiality Guarantee:</strong> All welfare applications, supporting documents, review notes, and disbursements are strictly confidential and are never exposed publicly.</p><p><strong>Governance Separation:</strong> Welfare eligibility review and approval are separated from financial disbursement authorization and fully logged in immutable audit trails.</p>',
                'meta_title' => 'Member Welfare & Support Information — ABSID',
                'meta_description' => 'Information on ABSID social welfare support, relief programmes, and confidential member assistance.',
            ],
            [
                'slug' => 'contact',
                'title' => 'Contact ABSID Secretariat',
                'excerpt' => 'Have a question about membership, training, partnerships, or verification? Send us a message below.',
                'body' => '',
                'meta_title' => 'Contact ABSID',
                'meta_description' => 'Contact the Secretariat of the Association of Benue Solar Installers and Dealers (ABSID) in Makurdi, Benue State.',
            ],
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
