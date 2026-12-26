<?php

namespace App\Http\Controllers\Member;

use App\Exceptions\WorkflowException;
use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\DirectoryListing;
use App\Models\EventRegistration;
use App\Models\MembershipCategory;
use App\Models\MembershipCertificate;
use App\Models\MembershipIdCard;
use App\Models\PaymentReceipt;
use App\Models\ProfessionalSpecialization;
use App\Models\SupportTicket;
use App\Models\SystemSetting;
use App\Services\Document\CertificateService;
use App\Services\Document\PrivateFileService;
use App\Services\Finance\PaymentService;
use App\Services\Operations\WelfareService;
use App\Services\Security\AuditLogService;
use App\Services\Workflow\ApplicationWorkflowService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class MemberPortalController extends Controller
{
    public function __construct(
        private readonly ApplicationWorkflowService $workflow,
        private readonly PrivateFileService $privateFiles,
        private readonly CertificateService $certificates,
        private readonly WelfareService $welfare,
        private readonly AuditLogService $audit
    ) {}

    public function dashboard(Request $request): View
    {
        $user = $request->user();
        $application = $user->applications()
            ->with(['category', 'feeSchedule', 'profile', 'invoices.payments', 'statusHistories', 'reviews'])
            ->latest()
            ->first();

        $member = $user->member()->with(['category', 'activeCertificate', 'activeIdCard', 'directoryListing'])->first();
        $selfCategories = MembershipCategory::with('activeFeeSchedule')
            ->where('is_active', true)
            ->where('allows_self_application', true)
            ->orderBy('sort_order')
            ->get();

        $announcements = Announcement::visibleTo($user)
            ->latest('published_at')
            ->limit(4)
            ->get();

        return view('member.dashboard', [
            'user' => $user,
            'application' => $application,
            'member' => $member,
            'selfCategories' => $selfCategories,
            'announcements' => $announcements,
            'unpaidInvoices' => $user->invoices()->whereIn('status', ['unpaid', 'pending_verification'])->latest()->get(),
            'validEndorsementCount' => $application ? $application->validEndorsementCount() : 0,
        ]);
    }

    public function openApplicationForm(Request $request): RedirectResponse
    {
        $application = $request->user()->applications()->latest('id')->first();

        if ($application && $application->form_issued_at) {
            return redirect()->route('member.application.show', $application);
        }

        if ($application) {
            return redirect()->route('member.dashboard')->with(
                'warning',
                "Application {$application->reference} is currently [{$application->status->label()}]. Once your application fee is verified and authorized by the General Secretary, your online fillable form will open here automatically."
            );
        }

        return redirect()->route('member.dashboard')->with(
            'info',
            'Select your membership category below to generate your application invoice and unlock the official ABSID Membership Application Form.'
        );
    }

    public function startApplication(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'membership_category_id' => ['required', 'integer', 'exists:membership_categories,id'],
            'applicant_type' => ['required', 'in:individual,business'],
        ]);

        $category = MembershipCategory::findOrFail($validated['membership_category_id']);

        try {
            $app = $this->workflow->startApplication($request->user(), $category, $validated['applicant_type']);
        } catch (WorkflowException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('member.invoices.index')
            ->with('success', "Application {$app->reference} created! Please settle the non-refundable application fee invoice to unlock the official application form.");
    }

    public function showApplicationForm(Request $request, Application $application): View|RedirectResponse
    {
        abort_unless($request->user()->can('view', $application), 403);
        $application->load(['category', 'profile', 'documents', 'reviews', 'statusHistories']);

        if (! $application->form_issued_at) {
            return redirect()->route('member.dashboard')
                ->with('warning', 'Your official application form has not been issued yet. It becomes available after application fee verification and authorization by the General Secretary.');
        }

        $requestedStep = (int) $request->query('step', 0);
        $savedStep = (int) ($application->profile?->last_step ?? 1);
        $initialStep = ($requestedStep >= 1 && $requestedStep <= 5)
            ? $requestedStep
            : (($savedStep >= 1 && $savedStep <= 5) ? $savedStep : 1);

        return view('member.application-wizard', [
            'application' => $application,
            'profile' => $application->profile,
            'canEdit' => $request->user()->can('editForm', $application),
            'initialStep' => $initialStep,
            'lastFocusedField' => $application->profile?->last_focused_field,
        ]);
    }

    public function downloadApplicationFormPdf(Request $request, Application $application)
    {
        abort_unless($request->user()->can('view', $application), 403);

        return $this->certificates
            ->generateMembershipApplicationFormPdf($application)
            ->download('ABSID-Application-'.$application->reference.'.pdf');
    }

    public function saveApplicationDraft(Request $request, Application $application): RedirectResponse
    {
        abort_unless($request->user()->can('editForm', $application), 403);

        [$profileData, $applicantType] = $this->extractValidatedDraftData($request, true);

        if ($request->hasFile('photo')) {
            try {
                $stored = $this->privateFiles->store($request->file('photo'), "applications/{$application->id}/photos", ['image/jpeg', 'image/png'], 2048);
                $profileData['photo_path'] = $stored['path'];
            } catch (\InvalidArgumentException $e) {
                return back()->withErrors(['photo' => $e->getMessage()])->withInput();
            }
        }

        try {
            $this->workflow->saveDraft($application, $profileData, $request->user(), $applicantType);
        } catch (WorkflowException $e) {
            return back()->with('error', $e->getMessage());
        }

        $step = (int) ($profileData['last_step'] ?? 1);

        return redirect()
            ->route('member.application.show', ['application' => $application, 'step' => $step])
            ->with('success', 'Application progress saved. You can leave and return anytime to continue right where you left off.');
    }

    public function autosaveApplicationDraft(Request $request, Application $application): \Illuminate\Http\JsonResponse
    {
        abort_unless($request->user()->can('editForm', $application), 403);

        [$profileData, $applicantType] = $this->extractValidatedDraftData($request, false);

        try {
            $updated = $this->workflow->saveDraft($application, $profileData, $request->user(), $applicantType);
        } catch (WorkflowException $e) {
            return response()->json(['saved' => false, 'message' => $e->getMessage()], 409);
        }

        $savedAt = $updated->profile?->last_saved_at ?? now();

        return response()->json([
            'saved' => true,
            'last_step' => (int) ($updated->profile?->last_step ?? 1),
            'last_focused_field' => $updated->profile?->last_focused_field,
            'saved_at' => $savedAt->timezone('Africa/Lagos')->format('d M Y, g:i A').' WAT',
            'saved_at_iso' => $savedAt->toIso8601String(),
        ]);
    }

    /**
     * @return array{0: array<string, mixed>, 1: ?string}
     */
    private function extractValidatedDraftData(Request $request, bool $includePhoto): array
    {
        $rules = [
            'applicant_type' => ['nullable', 'in:individual,business'],
            'full_name' => ['nullable', 'string', 'max:150'],
            'business_name' => ['nullable', 'string', 'max:180'],
            'contact_person' => ['nullable', 'string', 'max:150'],
            'age_range' => ['nullable', 'string', 'max:30'],
            'gender' => ['nullable', 'string', 'max:30'],
            'nationality' => ['nullable', 'string', 'max:80'],
            'phone' => ['nullable', 'string', 'max:30'],
            'alt_phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'state' => ['nullable', 'string', 'max:80'],
            'lga' => ['nullable', 'string', 'max:100'],
            'town' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:500'],
            'business_address' => ['nullable', 'string', 'max:500'],
            'occupation' => ['nullable', 'string', 'max:120'],
            'nature_of_work' => ['nullable', 'array'],
            'nature_of_work.*' => ['string', 'max:80'],
            'nature_of_work_other' => ['nullable', 'string', 'max:180'],
            'main_products_services' => ['nullable', 'string', 'max:1000'],
            'areas_of_operation' => ['nullable', 'string', 'max:255'],
            'specialization_summary' => ['nullable', 'string', 'max:255'],
            'qualifications' => ['nullable', 'string', 'max:2000'],
            'industry_involvement' => ['nullable', 'string', 'max:2000'],
            'technical_training' => ['nullable', 'string', 'max:2000'],
            'certifications' => ['nullable', 'string', 'max:2000'],
            'experience_years' => ['nullable', 'integer', 'min:0', 'max:80'],
            'experience_summary' => ['nullable', 'string', 'max:2000'],
            'practice_evidence_notes' => ['nullable', 'string', 'max:2000'],
            'membership_reasons' => ['nullable', 'array'],
            'membership_reasons.*' => ['string', 'max:100'],
            'membership_reasons_other' => ['nullable', 'string', 'max:255'],
            'contribution_areas' => ['nullable', 'array'],
            'contribution_areas.*' => ['string', 'max:100'],
            'contribution_areas_other' => ['nullable', 'string', 'max:255'],
            'trade_associations' => ['nullable', 'string', 'max:1000'],
            'referee_1_name' => ['nullable', 'string', 'max:150'],
            'referee_1_org_position' => ['nullable', 'string', 'max:180'],
            'referee_1_phone' => ['nullable', 'string', 'max:40'],
            'referee_2_name' => ['nullable', 'string', 'max:150'],
            'referee_2_org_position' => ['nullable', 'string', 'max:180'],
            'referee_2_phone' => ['nullable', 'string', 'max:40'],
            'cac_registration_number' => ['nullable', 'string', 'max:80'],
            'last_step' => ['nullable', 'integer', 'between:1,5'],
            'last_focused_field' => ['nullable', 'string', 'max:80', 'regex:/^[a-zA-Z0-9_\[\]]*$/'],
        ];

        if ($includePhoto) {
            $rules['photo'] = ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:2048'];
        }

        $validated = $request->validate($rules);

        $profileData = collect($validated)->except(['applicant_type', 'photo'])->all();
        if ($request->boolean('_official_form_fields')) {
            $profileData['nature_of_work'] = array_values($validated['nature_of_work'] ?? []);
            $profileData['membership_reasons'] = array_values($validated['membership_reasons'] ?? []);
            $profileData['contribution_areas'] = array_values($validated['contribution_areas'] ?? []);
        }
        if (isset($validated['last_step'])) {
            $profileData['last_step'] = (int) $validated['last_step'];
        }
        $profileData['last_saved_at'] = now();

        return [$profileData, $validated['applicant_type'] ?? null];
    }

    public function uploadDocument(Request $request, Application $application): RedirectResponse
    {
        abort_unless($request->user()->can('editForm', $application), 403);

        $validated = $request->validate([
            'document_type' => ['required', 'string', 'max:80'],
            'document' => ['required', 'file', 'max:5120'],
        ]);

        try {
            $stored = $this->privateFiles->store($request->file('document'), "applications/{$application->id}/documents");
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['document' => $e->getMessage()]);
        }

        $doc = ApplicationDocument::create([
            'application_id' => $application->id,
            'document_type' => $validated['document_type'],
            'original_filename' => $stored['original_name'],
            'storage_disk' => 'private',
            'storage_path' => $stored['path'],
            'mime_type' => $stored['mime'],
            'size_bytes' => $stored['size'],
            'sha256_hash' => $stored['sha256'],
            'uploaded_by' => $request->user()->id,
        ]);

        $this->audit->log('application.document_uploaded', $doc, null, [
            'application_id' => $application->id,
            'document_type' => $doc->document_type,
        ], $request->user());

        $application->profile?->update([
            'last_step' => 4,
            'last_focused_field' => 'document_type',
            'last_saved_at' => now(),
        ]);

        return redirect()
            ->route('member.application.show', ['application' => $application, 'step' => 4])
            ->with('success', 'Supporting document uploaded securely to private storage.');
    }

    public function deleteDocument(Request $request, Application $application, ApplicationDocument $document): RedirectResponse
    {
        abort_unless($request->user()->can('editForm', $application) && $document->application_id === $application->id, 403);

        $this->privateFiles->deleteIfExists($document->storage_path);
        $document->delete();

        $application->profile?->update([
            'last_step' => 4,
            'last_saved_at' => now(),
        ]);

        return redirect()
            ->route('member.application.show', ['application' => $application, 'step' => 4])
            ->with('success', 'Document removed.');
    }

    public function submitApplication(Request $request, Application $application): RedirectResponse
    {
        abort_unless($request->user()->can('editForm', $application), 403);

        $validated = $request->validate([
            'declaration_accepted' => ['accepted'],
            'good_character_declared' => ['accepted'],
            'rules_accepted' => ['accepted'],
            'privacy_acknowledged' => ['accepted'],
            'declaration_signed_name' => ['required', 'string', 'min:3', 'max:150'],
        ]);

        // Ensure essential profile fields exist before submission
        $profile = $application->profile;
        if (! $profile || empty($profile->phone) || empty($profile->state) || empty($profile->address)) {
            return back()->with('error', 'Please save your personal/business information (phone, state, and address) before submitting.');
        }

        try {
            $this->workflow->submitApplication($application, $validated, $request->user(), $request->ip());
        } catch (WorkflowException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('member.dashboard')
            ->with('success', 'Your official ABSID membership application has been submitted for preliminary screening!');
    }

    public function withdrawApplication(Request $request, Application $application): RedirectResponse
    {
        abort_unless($request->user()->id === $application->user_id, 403);

        try {
            $this->workflow->withdrawApplication($application, $request->user(), $request->input('reason'));
        } catch (WorkflowException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('member.dashboard')
            ->with('info', "Application {$application->reference} has been withdrawn. Note that verified application fees are non-refundable.");
    }

    public function invoices(Request $request): View
    {
        $invoices = $request->user()->invoices()
            ->with(['application.category', 'payments', 'receipt'])
            ->latest()
            ->get();

        return view('member.invoices', [
            'invoices' => $invoices,
            'bankDetails' => [
                'bank_name' => SystemSetting::getValue('bank_name', ''),
                'account_name' => SystemSetting::getValue('bank_account_name', ''),
                'account_number' => SystemSetting::getValue('bank_account_number', ''),
                'instructions' => SystemSetting::getValue('bank_instructions', ''),
            ],
            'sandboxMode' => PaymentService::sandboxEnabled(),
        ]);
    }

    public function downloadReceipt(Request $request, PaymentReceipt $receipt)
    {
        $receipt->load(['payment', 'invoice.user']);
        abort_unless($request->user()->id === $receipt->invoice->user_id || $request->user()->can('finance.view'), 403);

        $pdf = Pdf::loadView('pdf.receipt', [
            'receipt' => $receipt,
            'invoice' => $receipt->invoice,
            'payment' => $receipt->payment,
            'orgName' => SystemSetting::getValue('org_full_name', 'Association of Benue Solar Installers and Dealers (ABSID)'),
            'letterheadDataUri' => $this->certificates->resolveOfficialLetterheadDataUri(),
            'logoDataUri' => $this->certificates->resolveOfficialLogoDataUri(),
            'contactAddress' => SystemSetting::getValue('contact_address', '#4, Kashim Ibrahim Road, Old G.R.A Makurdi, Benue State'),
            'contactPhone' => SystemSetting::getValue('contact_phone', '+234(0) 803 636 1418 | +234(0) 813 450 6959'),
            'contactEmail' => SystemSetting::getValue('contact_email', 'absedi.ng@gmail.com'),
        ])->setPaper('a4', 'portrait');

        return $pdf->download($receipt->receipt_number.'.pdf');
    }

    public function documents(Request $request): View
    {
        $member = $request->user()->member()->with(['category', 'certificates', 'idCards'])->firstOrFail();

        return view('member.documents', [
            'member' => $member,
            'activeCertificate' => $member->activeCertificate()->first(),
            'activeIdCard' => $member->activeIdCard()->first(),
            'templatesApproved' => $this->certificates->canIssueProductionDocuments(),
        ]);
    }

    public function downloadCertificate(Request $request, MembershipCertificate $certificate)
    {
        $member = $certificate->member;
        abort_unless($request->user()->id === $member->user_id || $request->user()->can('certificates.issue'), 403);
        abort_unless($certificate->isValid() || $request->user()->can('certificates.issue'), 403, 'This certificate is no longer active.');

        return $this->certificates->generateCertificatePdf($certificate)
            ->download($certificate->certificate_number.'.pdf');
    }

    public function previewCertificate(Request $request, MembershipCertificate $certificate)
    {
        $member = $certificate->member;
        abort_unless($request->user()->id === $member->user_id || $request->user()->can('certificates.issue'), 403);
        abort_unless($certificate->isValid() || $request->user()->can('certificates.issue'), 403, 'This certificate is no longer active.');

        return $this->certificates->generateCertificatePdf($certificate)
            ->stream($certificate->certificate_number.'.pdf');
    }

    public function downloadIdCard(Request $request, MembershipIdCard $card)
    {
        $member = $card->member;
        abort_unless($request->user()->id === $member->user_id || $request->user()->can('certificates.issue'), 403);
        abort_unless($card->status === 'active' || $request->user()->can('certificates.issue'), 403);

        return $this->certificates->generateIdCardPdf($card)
            ->download($card->card_number.'.pdf');
    }

    public function downloadIdCardImage(Request $request, MembershipIdCard $card)
    {
        $member = $card->member;
        abort_unless($request->user()->id === $member->user_id || $request->user()->can('certificates.issue'), 403);
        abort_unless($card->status === 'active' || $request->user()->can('certificates.issue'), 403);

        $svg = $this->certificates->generateIdCardSvg($card);

        return response($svg, 200, [
            'Content-Type' => 'image/svg+xml',
            'Content-Disposition' => 'attachment; filename="'.$card->card_number.'.svg"',
        ]);
    }

    public function editDirectory(Request $request): View
    {
        $member = $request->user()->member()->with(['directoryListing', 'specializations'])->firstOrFail();

        return view('member.directory', [
            'member' => $member,
            'listing' => $member->directoryListing ?? new DirectoryListing(['member_id' => $member->id]),
            'specializations' => ProfessionalSpecialization::where('is_active', true)->orderBy('sort_order')->get(),
            'selectedSpecs' => $member->specializations->pluck('id')->all(),
        ]);
    }

    public function updateDirectory(Request $request): RedirectResponse
    {
        $member = $request->user()->member()->firstOrFail();

        $validated = $request->validate([
            'consent_given' => ['nullable', 'boolean'],
            'business_name' => ['nullable', 'string', 'max:180'],
            'bio' => ['nullable', 'string', 'max:2000'],
            'services_offered' => ['nullable', 'string', 'max:2000'],
            'service_locations' => ['nullable', 'string', 'max:255'],
            'state' => ['nullable', 'string', 'max:80'],
            'lga' => ['nullable', 'string', 'max:100'],
            'business_phone' => ['nullable', 'string', 'max:40'],
            'business_email' => ['nullable', 'email', 'max:150'],
            'website_url' => ['nullable', 'url', 'max:255'],
            'specializations' => ['nullable', 'array'],
            'specializations.*' => ['integer', 'exists:professional_specializations,id'],
        ]);

        $consent = $request->boolean('consent_given');
        $listing = DirectoryListing::firstOrNew(['member_id' => $member->id]);
        $listing->fill(collect($validated)->except(['consent_given', 'specializations'])->all());
        $listing->consent_given = $consent;
        if ($consent && ! $listing->consent_given_at) {
            $listing->consent_given_at = now();
        }
        // Admin approval is required before public listing (or after significant profile updates)
        $listing->approval_status = $consent ? 'pending_approval' : 'draft';
        $listing->save();

        if (isset($validated['specializations'])) {
            $member->specializations()->sync($validated['specializations']);
        }

        $this->audit->log('directory.profile_updated', $listing, null, [
            'consent_given' => $consent,
            'approval_status' => $listing->approval_status,
        ], $request->user());

        return back()->with('success', $consent
            ? 'Your directory profile has been saved and submitted for administrative approval.'
            : 'Directory listing consent withdrawn. Your profile is hidden from the public directory.');
    }

    public function trainingIndex(Request $request): View
    {
        $registrations = EventRegistration::with('programme')
            ->where('user_id', $request->user()->id)
            ->latest()
            ->get();

        return view('member.training', ['registrations' => $registrations]);
    }

    public function downloadTrainingCertificate(Request $request, EventRegistration $registration)
    {
        abort_unless($registration->user_id === $request->user()->id || $request->user()->can('training.manage'), 403);
        abort_unless($registration->status === 'attended' && $registration->certificate_number, 404);

        $registration->load('programme');
        $pdf = Pdf::loadView('pdf.training-certificate', [
            'registration' => $registration,
            'programme' => $registration->programme,
            'orgName' => SystemSetting::getValue('org_full_name', 'Association of Benue Solar Installers and Dealers (ABSID)'),
            'logoDataUri' => $this->certificates->resolveOfficialLogoDataUri(),
            'contactAddress' => SystemSetting::getValue('contact_address', '#4, Kashim Ibrahim Road, Old G.R.A Makurdi, Benue State'),
        ])->setPaper('a4', 'landscape');

        return $pdf->download($registration->certificate_number.'.pdf');
    }

    public function welfareIndex(Request $request): View
    {
        $member = $request->user()->member()->firstOrFail();

        return view('member.welfare', [
            'welfareEnabled' => (bool) SystemSetting::getValue('welfare_enabled', false),
            'cases' => $member->welfareCases()->latest()->get(),
        ]);
    }

    public function storeWelfare(Request $request): RedirectResponse
    {
        $member = $request->user()->member()->firstOrFail();

        $validated = $request->validate([
            'assistance_category' => ['required', 'string', 'max:80'],
            'summary' => ['required', 'string', 'max:200'],
            'details' => ['required', 'string', 'min:20', 'max:3000'],
            'requested_amount_ngn' => ['nullable', 'numeric', 'min:0', 'max:50000000'],
            'supporting_document' => ['nullable', 'file', 'max:5120'],
        ]);

        $docPath = null;
        if ($request->hasFile('supporting_document')) {
            try {
                $stored = $this->privateFiles->store($request->file('supporting_document'), "welfare/{$member->id}");
                $docPath = $stored['path'];
            } catch (\InvalidArgumentException $e) {
                return back()->withErrors(['supporting_document' => $e->getMessage()])->withInput();
            }
        }

        try {
            $this->welfare->submitCase($member, $validated, $docPath);
        } catch (WorkflowException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Your confidential welfare request has been submitted for review.');
    }

    public function notificationsIndex(Request $request): View
    {
        $user = $request->user();
        $prefs = $user->notification_preferences ?? [];

        return view('member.notifications', [
            'notifications' => $user->notifications()->paginate(15),
            'unreadCount' => $user->unreadNotifications()->count(),
            'emailEnabled' => ($prefs['email_enabled'] ?? true) !== false,
            'canBroadcast' => $user->canAny(['users.manage_roles', 'cms.publish']),
            'categories' => MembershipCategory::orderBy('id')->get(),
        ]);
    }

    public function markNotificationsRead(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return back()->with('success', 'All notifications marked as read.');
    }

    public function markSingleNotificationRead(Request $request, string $notification): RedirectResponse
    {
        $item = $request->user()->notifications()->whereKey($notification)->firstOrFail();
        if (! $item->read_at) {
            $item->markAsRead();
        }

        return back()->with('success', 'Notification marked as read.');
    }

    public function updateNotificationPreferences(Request $request): RedirectResponse
    {
        $user = $request->user();
        $prefs = $user->notification_preferences ?? [];
        $prefs['email_enabled'] = $request->boolean('email_enabled');

        $user->update(['notification_preferences' => $prefs]);

        return back()->with('success', $prefs['email_enabled']
            ? 'Email notifications enabled (in addition to in-portal alerts).'
            : 'Email notifications paused — you will still receive in-portal alerts.');
    }

    public function supportIndex(Request $request): View
    {
        return view('member.support', [
            'tickets' => $request->user()->supportTickets()->latest()->get(),
        ]);
    }

    public function storeSupportTicket(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:200'],
            'message' => ['required', 'string', 'min:10', 'max:3000'],
        ]);

        SupportTicket::create([
            'reference' => 'ABSID-TKT-'.now()->format('Ymd').'-'.strtoupper(Str::random(4)),
            'user_id' => $request->user()->id,
            'subject' => $validated['subject'],
            'message' => $validated['message'],
            'status' => 'open',
        ]);

        return back()->with('success', 'Support ticket submitted. The ABSID Secretariat will respond shortly.');
    }
}
