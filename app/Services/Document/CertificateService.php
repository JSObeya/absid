<?php

namespace App\Services\Document;

use App\Enums\MembershipStatus;
use App\Exceptions\WorkflowException;
use App\Models\AuthorizedSignatory;
use App\Models\DocumentTemplate;
use App\Models\Member;
use App\Models\MembershipCertificate;
use App\Models\MembershipIdCard;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\Security\AuditLogService;
use Barryvdh\DomPDF\Facade\Pdf;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRMarkupSVG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CertificateService
{
    public function __construct(
        private readonly AuditLogService $audit
    ) {}

    public function requiresSignatoryAssets(): bool
    {
        return (bool) SystemSetting::getValue('require_signatory_asset', false);
    }

    /**
     * @return Collection<int, AuthorizedSignatory>
     */
    public function getEligibleSignatories(): Collection
    {
        $signatories = AuthorizedSignatory::where('is_approved', true)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        if (! $this->requiresSignatoryAssets()) {
            return $signatories;
        }

        return $signatories->filter(
            fn (AuthorizedSignatory $s) => ! empty($s->signature_path) && Storage::disk('private')->exists($s->signature_path)
        )->values();
    }

    public function hasApprovedSignatory(): bool
    {
        return $this->getEligibleSignatories()->isNotEmpty();
    }

    public function hasApprovedTemplate(string $type): bool
    {
        return DocumentTemplate::where('type', $type)
            ->where('is_approved', true)
            ->where('is_active', true)
            ->exists();
    }

    public function isCertificateReady(): bool
    {
        return $this->hasApprovedTemplate('certificate') && $this->hasApprovedSignatory();
    }

    public function isIdCardReady(string $applicantType = 'individual'): bool
    {
        if (! $this->hasApprovedSignatory()) {
            return false;
        }

        if ($applicantType === 'business') {
            return $this->hasApprovedTemplate('id_card_business') || $this->hasApprovedTemplate('id_card');
        }

        return $this->hasApprovedTemplate('id_card');
    }

    /**
     * Returns true only when BOTH certificate and standard ID card issuance are ready.
     */
    public function canIssueProductionDocuments(): bool
    {
        return $this->isCertificateReady() && $this->isIdCardReady('individual');
    }

    /**
     * Detailed independent readiness report for the administrative document console.
     *
     * @return array{
     *   certificate_template_approved: bool,
     *   id_card_individual_template_approved: bool,
     *   id_card_business_template_approved: bool,
     *   id_card_business_uses_fallback: bool,
     *   approved_signatories_count: int,
     *   require_signatory_asset: bool,
     *   signatory_ready: bool,
     *   certificate_ready: bool,
     *   id_card_individual_ready: bool,
     *   id_card_business_ready: bool
     * }
     */
    public function getDocumentReadinessReport(): array
    {
        $certTpl = $this->hasApprovedTemplate('certificate');
        $indIdTpl = $this->hasApprovedTemplate('id_card');
        $bizIdTpl = $this->hasApprovedTemplate('id_card_business');
        $eligibleSignatories = $this->getEligibleSignatories();
        $sigReady = $eligibleSignatories->isNotEmpty();

        return [
            'certificate_template_approved' => $certTpl,
            'id_card_individual_template_approved' => $indIdTpl,
            'id_card_business_template_approved' => $bizIdTpl,
            'id_card_business_uses_fallback' => ! $bizIdTpl && $indIdTpl,
            'approved_signatories_count' => $eligibleSignatories->count(),
            'require_signatory_asset' => $this->requiresSignatoryAssets(),
            'signatory_ready' => $sigReady,
            'certificate_ready' => $certTpl && $sigReady,
            'id_card_individual_ready' => $indIdTpl && $sigReady,
            'id_card_business_ready' => ($bizIdTpl || $indIdTpl) && $sigReady,
        ];
    }

    public function issueCertificate(Member $member, ?User $issuer = null, bool $isReissue = false): MembershipCertificate
    {
        if ($member->status !== MembershipStatus::Active) {
            throw new WorkflowException('Certificates can only be issued to active ABSID members.');
        }

        $template = DocumentTemplate::where('type', 'certificate')
            ->where('is_approved', true)
            ->where('is_active', true)
            ->latest('version')
            ->first();

        if (! $template) {
            throw new WorkflowException('Production certificate issuance is locked until an approved certificate template is configured.');
        }

        $signatories = $this->getEligibleSignatories();

        if ($signatories->isEmpty()) {
            throw new WorkflowException($this->requiresSignatoryAssets()
                ? 'Production certificate issuance is locked until at least one approved active signatory with a private signature image is configured.'
                : 'Production certificate issuance is locked until at least one approved authorized signatory is configured.');
        }

        return DB::transaction(function () use ($member, $template, $signatories, $issuer, $isReissue) {
            $member->loadMissing(['category', 'user']);

            $lastVersion = (int) $member->certificates()->max('version');
            if ($lastVersion > 0 && ! $isReissue) {
                $active = $member->activeCertificate()->first();
                if ($active) {
                    return $active;
                }
            }

            if ($isReissue) {
                $member->certificates()->where('status', 'active')->update(['status' => 'superseded']);
            }

            $version = $lastVersion + 1;
            $certNumber = 'ABSID-CERT-'.now()->format('Y').'-'.strtoupper(Str::random(6)).'-V'.$version;
            $token = bin2hex(random_bytes(32));

            $certificate = MembershipCertificate::create([
                'member_id' => $member->id,
                'certificate_number' => $certNumber,
                'verification_token' => $token,
                'version' => $version,
                'template_id' => $template->id,
                'status' => 'active',
                'issued_at' => now(),
                'issued_by' => $issuer?->id,
                'snapshot' => [
                    'display_name' => $member->display_name,
                    'category_name' => $member->category->name,
                    'registration_number' => $member->registration_number,
                    'signatories' => $signatories->map(fn ($s) => [
                        'id' => $s->id,
                        'name' => $s->name,
                        'title' => $s->title,
                        'signature_path' => $s->signature_path,
                        'seal_path' => $s->seal_path,
                    ])->all(),
                ],
            ]);

            $this->audit->log($isReissue ? 'certificate.reissued' : 'certificate.issued', $certificate, null, [
                'member_id' => $member->id,
                'certificate_number' => $certNumber,
                'version' => $version,
            ], $issuer);

            return $certificate;
        });
    }

    public function revokeCertificate(MembershipCertificate $certificate, User $officer, string $reason): MembershipCertificate
    {
        if (! $officer->can('certificates.revoke')) {
            throw new WorkflowException('You are not authorized to revoke membership certificates.');
        }

        $certificate->update([
            'status' => 'revoked',
            'revoked_at' => now(),
            'revoked_by' => $officer->id,
            'revocation_reason' => $reason,
        ]);

        $this->audit->log('certificate.revoked', $certificate, ['status' => 'active'], [
            'status' => 'revoked',
            'reason' => $reason,
        ], $officer);

        return $certificate->fresh();
    }

    public function issueIdCard(Member $member, ?User $issuer = null, bool $isReissue = false): MembershipIdCard
    {
        if ($member->status !== MembershipStatus::Active) {
            throw new WorkflowException('Identification cards can only be issued to active ABSID members.');
        }

        $type = $member->applicant_type === 'business' ? 'id_card_business' : 'id_card';
        $template = DocumentTemplate::where('type', $type)
            ->where('is_approved', true)
            ->where('is_active', true)
            ->latest('version')
            ->first()
            ?? DocumentTemplate::where('type', 'id_card')
                ->where('is_approved', true)
                ->where('is_active', true)
                ->latest('version')
                ->first();

        if (! $template) {
            throw new WorkflowException('ID card issuance is locked until an approved ID card template is configured.');
        }

        $signatory = $this->getEligibleSignatories()->first();
        if (! $signatory) {
            throw new WorkflowException($this->requiresSignatoryAssets()
                ? 'ID card issuance requires at least one approved active signatory with a private signature image.'
                : 'ID card issuance requires at least one approved authorized signatory.');
        }

        return DB::transaction(function () use ($member, $template, $signatory, $issuer, $isReissue) {
            $member->loadMissing(['category', 'application.profile', 'specializations']);

            $lastVersion = (int) $member->idCards()->max('version');
            if ($lastVersion > 0 && ! $isReissue) {
                $active = $member->activeIdCard()->first();
                if ($active) {
                    return $active;
                }
            }

            if ($isReissue) {
                $member->idCards()->where('status', 'active')->update(['status' => 'superseded']);
            }

            $version = $lastVersion + 1;
            $cardNumber = 'ABSID-ID-'.now()->format('Y').'-'.strtoupper(Str::random(6)).'-V'.$version;
            $token = bin2hex(random_bytes(32));

            $card = MembershipIdCard::create([
                'member_id' => $member->id,
                'card_number' => $cardNumber,
                'verification_token' => $token,
                'version' => $version,
                'template_id' => $template->id,
                'status' => 'active',
                'issued_at' => now(),
                'issued_by' => $issuer?->id,
                'snapshot' => [
                    'display_name' => $member->display_name,
                    'applicant_type' => $member->applicant_type,
                    'category_name' => $member->category->name,
                    'registration_number' => $member->registration_number,
                    'specialization' => $member->application?->profile?->specialization_summary
                        ?: $member->specializations->pluck('name')->take(2)->implode(', '),
                    'signatory_name' => $signatory->name,
                    'signatory_title' => $signatory->title,
                    'signatory_signature_path' => $signatory->signature_path,
                ],
            ]);

            $this->audit->log($isReissue ? 'id_card.reissued' : 'id_card.issued', $card, null, [
                'member_id' => $member->id,
                'card_number' => $cardNumber,
                'version' => $version,
            ], $issuer);

            return $card;
        });
    }

    public function generateCertificatePdf(MembershipCertificate $certificate)
    {
        $certificate->loadMissing(['member.category', 'template']);
        $verifyUrl = route('verify.token', ['token' => $certificate->verification_token]);
        $qrSvgDataUri = $this->generateQrDataUri($verifyUrl);
        $config = $certificate->template?->config ?? [];

        $signatories = collect($certificate->snapshot['signatories'] ?? [])->map(function ($sig) {
            $sig['signature_data_uri'] = $this->privateImageToDataUri($sig['signature_path'] ?? null);
            $sig['seal_data_uri'] = $this->privateImageToDataUri($sig['seal_path'] ?? null);

            return $sig;
        })->all();

        $pdf = Pdf::loadView('pdf.certificate', [
            'certificate' => $certificate,
            'member' => $certificate->member,
            'qrDataUri' => $qrSvgDataUri,
            'verifyUrl' => $verifyUrl,
            'signatories' => $signatories,
            'orgName' => SystemSetting::getValue('org_full_name', 'Association of Benue Solar Installers and Dealers (ABSID)'),
            'logoDataUri' => $this->resolveOfficialLogoDataUri(),
            'backgroundDataUri' => $this->privateImageToDataUri($config['background_path'] ?? null),
            'hideDefaultFrame' => (bool) ($config['hide_default_frame'] ?? ! empty($config['background_path'])),
            'isSamplePreview' => false,
            'contactAddress' => SystemSetting::getValue('contact_address', '#4, Kashim Ibrahim Road, Old G.R.A Makurdi, Benue State'),
            'contactPhone' => SystemSetting::getValue('contact_phone', '+234(0) 803 636 1418 | +234(0) 813 450 6959'),
            'contactEmail' => SystemSetting::getValue('contact_email', 'absedi.ng@gmail.com'),
        ])->setPaper('a4', 'landscape');

        return $pdf;
    }

    public function generateIdCardPdf(MembershipIdCard $card)
    {
        $card->loadMissing(['member.category', 'member.application.profile', 'template']);
        $verifyUrl = route('verify.token', ['token' => $card->verification_token]);
        $qrDataUri = $this->generateQrDataUri($verifyUrl);
        $config = $card->template?->config ?? [];

        // ID-1 dimensions: 85.60mm x 53.98mm -> in points (1 mm = 2.83465 pt): 242.65 x 153.01
        $pdf = Pdf::loadView('pdf.id-card', [
            'card' => $card,
            'member' => $card->member,
            'qrDataUri' => $qrDataUri,
            'verifyUrl' => $verifyUrl,
            'photoDataUri' => $this->privateImageToDataUri($card->member->application?->profile?->photo_path),
            'signatureDataUri' => $this->privateImageToDataUri($card->snapshot['signatory_signature_path'] ?? null),
            'logoDataUri' => $this->resolveOfficialLogoDataUri(),
            'frontBgDataUri' => $this->privateImageToDataUri($config['front_background_path'] ?? null),
            'backBgDataUri' => $this->privateImageToDataUri($config['back_background_path'] ?? null),
            'hideDefaultHeader' => (bool) ($config['hide_default_header'] ?? false),
            'isSamplePreview' => false,
            'orgName' => SystemSetting::getValue('org_full_name', 'Association of Benue Solar Installers and Dealers (ABSID)'),
            'contactApproved' => (bool) SystemSetting::getValue('contact_approved', true),
            'contactAddress' => SystemSetting::getValue('contact_address', '#4, Kashim Ibrahim Road, Old G.R.A Makurdi, Benue State'),
            'contactEmail' => SystemSetting::getValue('contact_email', 'absedi.ng@gmail.com'),
            'contactPhone' => SystemSetting::getValue('contact_phone', '+234(0) 803 636 1418 | +234(0) 813 450 6959'),
        ])->setPaper([0, 0, 242.65, 153.01], 'portrait');

        return $pdf;
    }

    /**
     * Generate a watermarked SAMPLE PREVIEW PDF for any DocumentTemplate before or after approval.
     */
    public function generateTemplateSamplePdf(DocumentTemplate $template)
    {
        $config = $template->config ?? [];
        $verifyUrl = route('verify.index');
        $qrDataUri = $this->generateQrDataUri($verifyUrl);

        // Use active signatories (approved first, or active drafts for pre-approval review), else clear neutral placeholders
        $signatoryModels = AuthorizedSignatory::where('is_active', true)
            ->orderByDesc('is_approved')
            ->orderBy('sort_order')
            ->limit(2)
            ->get();

        if ($template->type === 'certificate') {
            $signatories = $signatoryModels->isNotEmpty()
                ? $signatoryModels->map(fn (AuthorizedSignatory $sig) => [
                    'name' => $sig->name,
                    'title' => $sig->title,
                    'signature_data_uri' => $this->privateImageToDataUri($sig->signature_path),
                    'seal_data_uri' => $this->privateImageToDataUri($sig->seal_path),
                ])->all()
                : [
                    ['name' => '[Authorized Signatory 1]', 'title' => 'Pending Configuration', 'signature_data_uri' => null, 'seal_data_uri' => null],
                    ['name' => '[Authorized Signatory 2]', 'title' => 'Pending Configuration', 'signature_data_uri' => null, 'seal_data_uri' => null],
                ];

            $sampleCertificate = (object) [
                'certificate_number' => 'SAMPLE-CERT-PREVIEW',
                'issued_at' => now(),
                'snapshot' => [
                    'display_name' => 'SAMPLE MEMBER NAME',
                    'category_name' => 'Professional Member',
                    'registration_number' => 'ABSID-PRO-'.now()->format('Y').'-0000',
                ],
            ];

            $sampleMember = (object) [
                'display_name' => 'SAMPLE MEMBER NAME',
                'registration_number' => 'ABSID-PRO-'.now()->format('Y').'-0000',
                'category' => (object) ['name' => 'Professional Member'],
            ];

            return Pdf::loadView('pdf.certificate', [
                'certificate' => $sampleCertificate,
                'member' => $sampleMember,
                'qrDataUri' => $qrDataUri,
                'verifyUrl' => $verifyUrl,
                'signatories' => $signatories,
                'orgName' => SystemSetting::getValue('org_full_name', 'Association of Benue Solar Installers and Dealers (ABSID)'),
                'logoDataUri' => $this->resolveOfficialLogoDataUri(),
                'backgroundDataUri' => $this->privateImageToDataUri($config['background_path'] ?? null),
                'hideDefaultFrame' => (bool) ($config['hide_default_frame'] ?? ! empty($config['background_path'])),
                'isSamplePreview' => true,
                'contactAddress' => SystemSetting::getValue('contact_address', '#4, Kashim Ibrahim Road, Old G.R.A Makurdi, Benue State'),
                'contactPhone' => SystemSetting::getValue('contact_phone', '+234(0) 803 636 1418 | +234(0) 813 450 6959'),
                'contactEmail' => SystemSetting::getValue('contact_email', 'absedi.ng@gmail.com'),
            ])->setPaper('a4', 'landscape');
        }

        $isBusiness = $template->type === 'id_card_business';
        $primarySig = $signatoryModels->first();

        $sampleCard = (object) [
            'card_number' => $isBusiness ? 'SAMPLE-BIZ-ID-PREVIEW' : 'SAMPLE-ID-PREVIEW',
            'issued_at' => now(),
            'snapshot' => [
                'display_name' => $isBusiness ? 'SAMPLE SOLAR ENTERPRISES LTD' : 'SAMPLE INDIVIDUAL MEMBER',
                'applicant_type' => $isBusiness ? 'business' : 'individual',
                'category_name' => 'Professional Member',
                'registration_number' => 'ABSID-PRO-'.now()->format('Y').'-0000',
                'specialization' => $isBusiness ? 'Solar EPC, Sales & Technical Support' : 'Solar PV Installation & Energy Storage',
                'signatory_name' => $primarySig?->name ?? '[Authorized Signatory]',
                'signatory_title' => $primarySig?->title ?? 'Pending Configuration',
            ],
        ];

        $sampleMember = (object) [
            'display_name' => $sampleCard->snapshot['display_name'],
            'registration_number' => $sampleCard->snapshot['registration_number'],
            'category' => (object) ['name' => 'Professional Member'],
        ];

        return Pdf::loadView('pdf.id-card', [
            'card' => $sampleCard,
            'member' => $sampleMember,
            'qrDataUri' => $qrDataUri,
            'verifyUrl' => $verifyUrl,
            'photoDataUri' => null,
            'signatureDataUri' => $this->privateImageToDataUri($primarySig?->signature_path),
            'logoDataUri' => $this->resolveOfficialLogoDataUri(),
            'frontBgDataUri' => $this->privateImageToDataUri($config['front_background_path'] ?? null),
            'backBgDataUri' => $this->privateImageToDataUri($config['back_background_path'] ?? null),
            'hideDefaultHeader' => (bool) ($config['hide_default_header'] ?? false),
            'isSamplePreview' => true,
            'orgName' => SystemSetting::getValue('org_full_name', 'Association of Benue Solar Installers and Dealers (ABSID)'),
            'contactApproved' => (bool) SystemSetting::getValue('contact_approved', true),
            'contactAddress' => SystemSetting::getValue('contact_address', '#4, Kashim Ibrahim Road, Old G.R.A Makurdi, Benue State'),
            'contactEmail' => SystemSetting::getValue('contact_email', 'absedi.ng@gmail.com'),
            'contactPhone' => SystemSetting::getValue('contact_phone', '+234(0) 803 636 1418 | +234(0) 813 450 6959'),
        ])->setPaper([0, 0, 242.65, 153.01], 'portrait');
    }

    public function generateIdCardSvg(MembershipIdCard $card): string
    {
        $card->loadMissing(['member.category']);
        $verifyUrl = route('verify.token', ['token' => $card->verification_token]);
        $qrDataUri = $this->generateQrDataUri($verifyUrl);
        $name = e($card->snapshot['display_name'] ?? $card->member->display_name);
        $category = e($card->snapshot['category_name'] ?? $card->member->category->name);
        $regNo = e($card->snapshot['registration_number'] ?? $card->member->registration_number);
        $cardNo = e($card->card_number);
        $issued = e($card->issued_at->timezone(config('absid.display_timezone', 'Africa/Lagos'))->format('d M Y'));
        $spec = e(Str::limit((string) ($card->snapshot['specialization'] ?? ''), 44));

        return <<<SVG
<?xml version="1.0" encoding="UTF-8"?>
<svg xmlns="http://www.w3.org/2000/svg" width="685" height="432" viewBox="0 0 685 432" role="img" aria-label="ABSID Digital Membership ID Card">
  <rect width="685" height="432" rx="22" fill="#FFFFFF" stroke="#CBD5E1" stroke-width="2"/>
  <rect width="685" height="92" rx="22" fill="#14532D"/>
  <rect y="70" width="685" height="22" fill="#14532D"/>
  <rect y="92" width="685" height="8" fill="#FACC15"/>
  <text x="34" y="44" fill="#FFFFFF" font-family="sans-serif" font-size="22" font-weight="700">ABSID MEMBERSHIP ID CARD</text>
  <text x="34" y="72" fill="#BBF7D0" font-family="sans-serif" font-size="13">Association of Benue Solar Installers and Dealers</text>
  <text x="34" y="156" fill="#0F172A" font-family="sans-serif" font-size="26" font-weight="700">{$name}</text>
  <text x="34" y="192" fill="#16A34A" font-family="sans-serif" font-size="16" font-weight="700">{$category}</text>
  <text x="34" y="238" fill="#14532D" font-family="monospace" font-size="20" font-weight="700">{$regNo}</text>
  <text x="34" y="274" fill="#475569" font-family="sans-serif" font-size="14">{$spec}</text>
  <text x="34" y="346" fill="#64748B" font-family="sans-serif" font-size="13">Issued: {$issued}  |  Card: {$cardNo}</text>
  <text x="34" y="378" fill="#64748B" font-family="sans-serif" font-size="12">Verify online at absid.org/verify</text>
  <image href="{$qrDataUri}" x="510" y="140" width="142" height="142"/>
  <text x="581" y="304" text-anchor="middle" fill="#475569" font-family="sans-serif" font-size="11">Scan to Verify</text>
</svg>
SVG;
    }

    public function generateQrDataUri(string $data): string
    {
        $options = new QROptions([
            'outputInterface' => QRMarkupSVG::class,
            'outputBase64' => true,
            'eccLevel' => EccLevel::M,
            'scale' => 4,
        ]);

        return (new QRCode($options))->render($data);
    }

    /**
     * Public verification returning ONLY approved non-PII fields.
     */
    public function verifyPublic(string $identifier): ?array
    {
        $clean = trim($identifier);
        if ($clean === '') {
            return null;
        }

        $cert = MembershipCertificate::with(['member.category'])
            ->where('verification_token', $clean)
            ->orWhere('certificate_number', $clean)
            ->first();

        if ($cert && $cert->member) {
            return $this->formatPublicVerificationPayload($cert->member, $cert);
        }

        $card = MembershipIdCard::with(['member.category', 'member.activeCertificate'])
            ->where('verification_token', $clean)
            ->orWhere('card_number', $clean)
            ->first();

        if ($card && $card->member) {
            return $this->formatPublicVerificationPayload($card->member, $card->member->activeCertificate, $card);
        }

        $member = Member::with(['category', 'activeCertificate'])
            ->where('registration_number', strtoupper($clean))
            ->first();

        if ($member) {
            return $this->formatPublicVerificationPayload($member, $member->activeCertificate);
        }

        return null;
    }

    private function formatPublicVerificationPayload(Member $member, ?MembershipCertificate $cert = null, ?MembershipIdCard $card = null): array
    {
        $certValidity = 'Not Issued';
        if ($cert) {
            $certValidity = $cert->isValid() ? 'Valid' : ucfirst($cert->status);
        }

        return [
            'display_name' => $member->display_name,
            'membership_category' => $member->category->name,
            'registration_number' => $member->registration_number,
            'membership_status' => $member->status->label(),
            'membership_status_code' => $member->status->value,
            'certificate_validity' => $certValidity,
            'certificate_number' => $cert?->certificate_number,
            'card_status' => $card ? ucfirst($card->status) : null,
            'registered_at' => $member->registered_at?->timezone(config('absid.display_timezone', 'Africa/Lagos'))->format('d M Y'),
            'issued_at' => $cert?->issued_at?->timezone(config('absid.display_timezone', 'Africa/Lagos'))->format('d M Y'),
        ];
    }

    private function privateImageToDataUri(?string $path): ?string
    {
        if (! $path || ! Storage::disk('private')->exists($path)) {
            return null;
        }
        $bytes = Storage::disk('private')->get($path);
        $mime = Storage::disk('private')->mimeType($path) ?: 'image/png';

        return 'data:'.$mime.';base64,'.base64_encode($bytes);
    }

    public function resolveOfficialLogoDataUri(): ?string
    {
        $uploaded = $this->publicImageToDataUri(SystemSetting::getValue('brand_logo_path'));
        if ($uploaded) {
            return $uploaded;
        }

        return $this->localAssetToDataUri(public_path('images/absid-logo.png'), 'image/png');
    }

    public function resolveOfficialLetterheadDataUri(): ?string
    {
        return $this->localAssetToDataUri(public_path('images/absid-letterhead.jpg'), 'image/jpeg');
    }

    public function generateLetterheadTemplatePdf()
    {
        return Pdf::loadView('pdf.letterhead-template', [
            'letterheadDataUri' => $this->resolveOfficialLetterheadDataUri(),
            'orgName' => SystemSetting::getValue('org_full_name', 'Association of Benue Solar Installers and Dealers (ABSID)'),
            'contactAddress' => SystemSetting::getValue('contact_address', '#4, Kashim Ibrahim Road, Old G.R.A Makurdi, Benue State'),
            'contactPhone' => SystemSetting::getValue('contact_phone', '+234(0) 803 636 1418 | +234(0) 813 450 6959'),
            'contactEmail' => SystemSetting::getValue('contact_email', 'absedi.ng@gmail.com'),
        ])->setPaper('a4', 'portrait');
    }

    public function generateMembershipApplicationFormPdf(?\App\Models\Application $application = null)
    {
        $applicantPhotoDataUri = null;
        if ($application) {
            $application->loadMissing(['category', 'profile', 'user', 'member']);
            $photoPath = $application->profile?->photo_path;
            if ($photoPath && Storage::disk('private')->exists($photoPath)) {
                $bytes = Storage::disk('private')->get($photoPath);
                $mime = Storage::disk('private')->mimeType($photoPath) ?: 'image/jpeg';
                $applicantPhotoDataUri = 'data:'.$mime.';base64,'.base64_encode($bytes);
            }
        }

        return Pdf::loadView('pdf.membership-application-form', [
            'application' => $application,
            'logoDataUri' => $this->resolveOfficialLogoDataUri(),
            'applicantPhotoDataUri' => $applicantPhotoDataUri,
            'contactAddress' => SystemSetting::getValue('contact_address', '#4, Kashim Ibrahim Road, Old G.R.A Makurdi, Benue State'),
        ])->setPaper('a4', 'portrait');
    }

    private function localAssetToDataUri(string $absolutePath, string $mime): ?string
    {
        if (! is_file($absolutePath)) {
            return null;
        }

        $bytes = file_get_contents($absolutePath);
        if ($bytes === false) {
            return null;
        }

        return 'data:'.$mime.';base64,'.base64_encode($bytes);
    }

    private function publicImageToDataUri(?string $path): ?string
    {
        if (! $path || ! Storage::disk('public')->exists($path)) {
            return null;
        }
        $bytes = Storage::disk('public')->get($path);
        $mime = Storage::disk('public')->mimeType($path) ?: 'image/png';

        return 'data:'.$mime.';base64,'.base64_encode($bytes);
    }
}
