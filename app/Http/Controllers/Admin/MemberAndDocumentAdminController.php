<?php

namespace App\Http\Controllers\Admin;

use App\Enums\MembershipStatus;
use App\Exceptions\WorkflowException;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\AuthorizedSignatory;
use App\Models\DirectoryListing;
use App\Models\DocumentTemplate;
use App\Models\Member;
use App\Models\MembershipCertificate;
use App\Services\Document\CertificateService;
use App\Services\Document\PrivateFileService;
use App\Services\Membership\RegistrationCompletionService;
use App\Services\Security\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MemberAndDocumentAdminController extends Controller
{
    public function __construct(
        private readonly RegistrationCompletionService $registration,
        private readonly CertificateService $certificates,
        private readonly PrivateFileService $privateFiles,
        private readonly AuditLogService $audit
    ) {}

    public function membersIndex(Request $request): View
    {
        abort_unless($request->user()->can('members.view_all'), 403);

        $members = Member::with(['category', 'user', 'activeCertificate', 'activeIdCard'])
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->when($request->query('q'), fn ($q, $t) => $q->where(fn ($sq) => $sq->where('registration_number', 'like', "%{$t}%")->orWhere('display_name', 'like', "%{$t}%")))
            ->latest('registered_at')
            ->paginate(15)
            ->withQueryString();

        return view('admin.members.index', [
            'members' => $members,
            'statuses' => MembershipStatus::cases(),
        ]);
    }

    public function changeMemberStatus(Request $request, Member $member): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:active,suspended,revoked,archived'],
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
            'resolution_reference' => ['nullable', 'string', 'max:120'],
        ]);

        try {
            $this->registration->changeMembershipStatus(
                $member,
                MembershipStatus::from($validated['status']),
                $request->user(),
                $validated['reason'],
                $validated['resolution_reference'] ?? null
            );
        } catch (WorkflowException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Membership status updated for {$member->registration_number}.");
    }

    public function directoryIndex(Request $request): View
    {
        abort_unless($request->user()->can('directory.approve'), 403);

        return view('admin.directory.index', [
            'listings' => DirectoryListing::with(['member.category'])->latest()->paginate(15),
        ]);
    }

    public function moderateDirectory(Request $request, DirectoryListing $listing): RedirectResponse
    {
        abort_unless($request->user()->can('directory.approve'), 403);

        $validated = $request->validate([
            'action' => ['required', 'in:approve,reject'],
            'is_featured' => ['nullable', 'boolean'],
            'rejection_reason' => ['nullable', 'string', 'max:500'],
        ]);

        if ($validated['action'] === 'approve') {
            $listing->update([
                'approval_status' => 'approved',
                'approved_by' => $request->user()->id,
                'approved_at' => now(),
                'is_featured' => $request->boolean('is_featured'),
                'rejection_reason' => null,
            ]);
        } else {
            $listing->update([
                'approval_status' => 'rejected',
                'is_featured' => false,
                'rejection_reason' => $validated['rejection_reason'] ?? 'Listing requires review.',
            ]);
        }

        $this->audit->log('directory.moderated', $listing, null, $validated, $request->user());

        return back()->with('success', 'Directory listing moderation saved.');
    }

    public function certificatesIndex(Request $request): View
    {
        abort_unless($request->user()->can('certificates.issue') || $request->user()->can('certificates.approve_templates'), 403);

        $readiness = $this->certificates->getDocumentReadinessReport();

        $pendingMembers = Member::with(['category', 'activeCertificate', 'activeIdCard'])
            ->where('status', MembershipStatus::Active->value)
            ->where(function ($q) {
                $q->whereDoesntHave('activeCertificate')
                    ->orWhereDoesntHave('activeIdCard');
            })
            ->latest('registered_at')
            ->paginate(10, ['*'], 'pending_page')
            ->withQueryString();

        $activeMembers = Member::with(['category', 'activeCertificate', 'activeIdCard'])
            ->where('status', MembershipStatus::Active->value)
            ->orderBy('display_name')
            ->paginate(15, ['*'], 'members_page')
            ->withQueryString();

        $signatoryHistory = AuditLog::with('actor')
            ->where('event', 'like', 'signatory.%')
            ->latest('created_at')
            ->limit(15)
            ->get();

        return view('admin.certificates.index', [
            'templates' => DocumentTemplate::orderBy('type')->orderByDesc('version')->get(),
            'signatories' => AuthorizedSignatory::orderByDesc('is_active')->orderBy('sort_order')->get(),
            'signatoryHistory' => $signatoryHistory,
            'certificates' => MembershipCertificate::with(['member.category'])->latest('issued_at')->paginate(15, ['*'], 'certs_page')->withQueryString(),
            'pendingMembers' => $pendingMembers,
            'activeMembers' => $activeMembers,
            'readiness' => $readiness,
            'canIssueProduction' => $readiness['certificate_ready'] || $readiness['id_card_individual_ready'] || $readiness['id_card_business_ready'],
        ]);
    }

    public function previewTemplate(Request $request, DocumentTemplate $template)
    {
        abort_unless($request->user()->can('certificates.issue') || $request->user()->can('certificates.approve_templates'), 403);

        return $this->certificates->generateTemplateSamplePdf($template)
            ->stream("absid-sample-{$template->type}-v{$template->version}.pdf");
    }

    public function storeTemplate(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('certificates.approve_templates'), 403);

        $validated = $request->validate([
            'type' => ['required', 'in:certificate,id_card,id_card_business'],
            'name' => ['required', 'string', 'max:120'],
            'background_image' => ['nullable', 'file', 'image', 'mimes:png,jpg,jpeg', 'extensions:png,jpg,jpeg', 'max:5120'],
            'front_image' => ['nullable', 'file', 'image', 'mimes:png,jpg,jpeg', 'extensions:png,jpg,jpeg', 'max:4096'],
            'back_image' => ['nullable', 'file', 'image', 'mimes:png,jpg,jpeg', 'extensions:png,jpg,jpeg', 'max:4096'],
            'hide_default_frame' => ['nullable', 'boolean'],
            'hide_default_header' => ['nullable', 'boolean'],
        ]);

        $type = $validated['type'];
        $nextVersion = ((int) DocumentTemplate::where('type', $type)->max('version')) + 1;

        $config = $type === 'certificate'
            ? ['orientation' => 'landscape', 'paper' => 'a4', 'border_color' => '#14532D', 'accent_color' => '#FACC15']
            : ['width_mm' => 85.60, 'height_mm' => 53.98, 'accent_color' => $type === 'id_card_business' ? '#14532D' : '#16A34A'];

        try {
            if ($type === 'certificate' && $request->hasFile('background_image')) {
                $stored = $this->privateFiles->store($request->file('background_image'), 'templates/certificate', ['image/png', 'image/jpeg'], 5120);
                $config['background_path'] = $stored['path'];
                $config['hide_default_frame'] = $request->has('hide_default_frame') ? $request->boolean('hide_default_frame') : true;
            }
            if ($type !== 'certificate' && $request->hasFile('front_image')) {
                $stored = $this->privateFiles->store($request->file('front_image'), 'templates/id-cards', ['image/png', 'image/jpeg'], 4096);
                $config['front_background_path'] = $stored['path'];
                $config['hide_default_header'] = $request->boolean('hide_default_header');
            }
            if ($type !== 'certificate' && $request->hasFile('back_image')) {
                $stored = $this->privateFiles->store($request->file('back_image'), 'templates/id-cards', ['image/png', 'image/jpeg'], 4096);
                $config['back_background_path'] = $stored['path'];
            }
        } catch (\InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $template = DocumentTemplate::create([
            'type' => $type,
            'name' => trim($validated['name']),
            'version' => $nextVersion,
            'config' => $config,
            'is_approved' => false,
            'is_active' => true,
        ]);

        $this->audit->log('document_template.created', $template, null, [
            'type' => $template->type,
            'version' => $template->version,
            'has_custom_artwork' => ! empty($config['background_path']) || ! empty($config['front_background_path']) || ! empty($config['back_background_path']),
        ], $request->user());

        return back()->with('success', "Custom template [{$template->name}] (v{$template->version}) created as Draft. Preview the sample PDF before approving.");
    }

    public function uploadTemplateAssets(Request $request, DocumentTemplate $template): RedirectResponse
    {
        abort_unless($request->user()->can('certificates.approve_templates'), 403);

        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:120'],
            'background_image' => ['nullable', 'file', 'image', 'mimes:png,jpg,jpeg', 'extensions:png,jpg,jpeg', 'max:5120'],
            'front_image' => ['nullable', 'file', 'image', 'mimes:png,jpg,jpeg', 'extensions:png,jpg,jpeg', 'max:4096'],
            'back_image' => ['nullable', 'file', 'image', 'mimes:png,jpg,jpeg', 'extensions:png,jpg,jpeg', 'max:4096'],
            'hide_default_frame' => ['nullable', 'boolean'],
            'hide_default_header' => ['nullable', 'boolean'],
            'remove_background' => ['nullable', 'boolean'],
            'remove_front' => ['nullable', 'boolean'],
            'remove_back' => ['nullable', 'boolean'],
        ]);

        $config = $template->config ?? [];
        $old = ['name' => $template->name, 'version' => $template->version, 'is_approved' => $template->is_approved];

        try {
            if ($template->type === 'certificate') {
                if ($request->hasFile('background_image')) {
                    $stored = $this->privateFiles->store($request->file('background_image'), 'templates/certificate', ['image/png', 'image/jpeg'], 5120);
                    $config['background_path'] = $stored['path'];
                    $config['hide_default_frame'] = $request->boolean('hide_default_frame', true);
                } elseif ($request->boolean('remove_background')) {
                    unset($config['background_path']);
                    $config['hide_default_frame'] = false;
                } else {
                    $config['hide_default_frame'] = $request->boolean('hide_default_frame');
                }
            } else {
                if ($request->hasFile('front_image')) {
                    $stored = $this->privateFiles->store($request->file('front_image'), 'templates/id-cards', ['image/png', 'image/jpeg'], 4096);
                    $config['front_background_path'] = $stored['path'];
                } elseif ($request->boolean('remove_front')) {
                    unset($config['front_background_path']);
                }

                if ($request->hasFile('back_image')) {
                    $stored = $this->privateFiles->store($request->file('back_image'), 'templates/id-cards', ['image/png', 'image/jpeg'], 4096);
                    $config['back_background_path'] = $stored['path'];
                } elseif ($request->boolean('remove_back')) {
                    unset($config['back_background_path']);
                }

                $config['hide_default_header'] = $request->boolean('hide_default_header');
            }
        } catch (\InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $nextVersion = ((int) DocumentTemplate::where('type', $template->type)->max('version')) + 1;
        $template->update([
            'name' => ! empty($validated['name']) ? trim($validated['name']) : $template->name,
            'version' => $nextVersion,
            'config' => $config,
            'is_approved' => false,
            'approved_by' => null,
            'approved_at' => null,
        ]);

        $this->audit->log('document_template.updated', $template, $old, [
            'type' => $template->type,
            'version' => $template->version,
            'has_background' => ! empty($config['background_path']),
            'has_front' => ! empty($config['front_background_path']),
            'has_back' => ! empty($config['back_background_path']),
        ], $request->user());

        return back()->with('success', "Template [{$template->name}] updated to v{$template->version} (Draft). Click Preview Sample PDF to verify before approving.");
    }

    public function approveTemplate(Request $request, DocumentTemplate $template): RedirectResponse
    {
        abort_unless($request->user()->can('certificates.approve_templates'), 403);

        $template->update([
            'is_approved' => true,
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
        ]);

        $this->audit->log('document_template.approved', $template, null, ['type' => $template->type], $request->user());

        return back()->with('success', "Template [{$template->name}] marked as officially approved.");
    }

    public function storeSignatory(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('certificates.approve_templates'), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'title' => ['required', 'string', 'max:150'],
            'signature' => ['nullable', 'file', 'mimes:png,jpg,jpeg', 'max:2048'],
            'seal' => ['nullable', 'file', 'mimes:png,jpg,jpeg', 'max:2048'],
            'is_approved' => ['nullable', 'boolean'],
        ]);

        $sigPath = null;
        if ($request->hasFile('signature')) {
            $stored = $this->privateFiles->store($request->file('signature'), 'signatories', ['image/png', 'image/jpeg'], 2048);
            $sigPath = $stored['path'];
        }

        $sealPath = null;
        if ($request->hasFile('seal')) {
            $storedSeal = $this->privateFiles->store($request->file('seal'), 'signatories/seals', ['image/png', 'image/jpeg'], 2048);
            $sealPath = $storedSeal['path'];
        }

        $approved = $request->boolean('is_approved');
        $sig = AuthorizedSignatory::create([
            'name' => trim($validated['name']),
            'title' => trim($validated['title']),
            'signature_path' => $sigPath,
            'seal_path' => $sealPath,
            'is_approved' => $approved,
            'approved_by' => $approved ? $request->user()->id : null,
            'approved_at' => $approved ? now() : null,
            'is_active' => true,
        ]);

        $this->audit->log('signatory.created', $sig, null, [
            'name' => $sig->name,
            'title' => $sig->title,
            'has_signature' => $sigPath !== null,
            'has_seal' => $sealPath !== null,
            'approved' => $approved,
        ], $request->user());

        return back()->with('success', 'Authorized signatory saved in private storage.');
    }

    public function updateSignatory(Request $request, AuthorizedSignatory $signatory): RedirectResponse
    {
        abort_unless($request->user()->can('certificates.approve_templates'), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'title' => ['required', 'string', 'max:150'],
            'signature' => ['nullable', 'file', 'mimes:png,jpg,jpeg', 'max:2048'],
            'seal' => ['nullable', 'file', 'mimes:png,jpg,jpeg', 'max:2048'],
            'reapprove' => ['nullable', 'boolean'],
        ]);

        $old = [
            'name' => $signatory->name,
            'title' => $signatory->title,
            'is_approved' => $signatory->is_approved,
            'has_signature' => ! empty($signatory->signature_path),
            'has_seal' => ! empty($signatory->seal_path),
        ];

        $updates = [
            'name' => trim($validated['name']),
            'title' => trim($validated['title']),
        ];

        if ($request->hasFile('signature')) {
            $stored = $this->privateFiles->store($request->file('signature'), 'signatories', ['image/png', 'image/jpeg'], 2048);
            $updates['signature_path'] = $stored['path'];
        }

        if ($request->hasFile('seal')) {
            $storedSeal = $this->privateFiles->store($request->file('seal'), 'signatories/seals', ['image/png', 'image/jpeg'], 2048);
            $updates['seal_path'] = $storedSeal['path'];
        }

        if ($request->boolean('reapprove')) {
            $updates['is_approved'] = true;
            $updates['approved_by'] = $request->user()->id;
            $updates['approved_at'] = now();
        }

        $signatory->update($updates);

        $this->audit->log('signatory.updated', $signatory, $old, [
            'name' => $signatory->name,
            'title' => $signatory->title,
            'is_approved' => $signatory->is_approved,
            'signature_replaced' => $request->hasFile('signature'),
            'seal_replaced' => $request->hasFile('seal'),
        ], $request->user());

        return back()->with('success', "Signatory [{$signatory->name}] updated and version change audited.");
    }

    public function toggleSignatoryActive(Request $request, AuthorizedSignatory $signatory): RedirectResponse
    {
        abort_unless($request->user()->can('certificates.approve_templates'), 403);

        $old = ['is_active' => $signatory->is_active];
        $nextActive = ! $signatory->is_active;
        $signatory->update(['is_active' => $nextActive]);

        $this->audit->log($nextActive ? 'signatory.reactivated' : 'signatory.deactivated', $signatory, $old, [
            'name' => $signatory->name,
            'is_active' => $nextActive,
        ], $request->user());

        return back()->with('success', $nextActive
            ? "Signatory [{$signatory->name}] reactivated."
            : "Signatory [{$signatory->name}] deactivated (historical certificates remain preserved).");
    }

    public function approveSignatory(Request $request, AuthorizedSignatory $signatory): RedirectResponse
    {
        abort_unless($request->user()->can('certificates.approve_templates'), 403);

        $signatory->update([
            'is_approved' => true,
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
        ]);

        $this->audit->log('signatory.approved', $signatory, null, ['name' => $signatory->name], $request->user());

        return back()->with('success', "Signatory [{$signatory->name}] marked as officially approved.");
    }

    public function previewCertificate(Request $request, MembershipCertificate $certificate)
    {
        abort_unless($request->user()->can('certificates.issue') || $request->user()->can('certificates.approve_templates'), 403);

        return $this->certificates->generateCertificatePdf($certificate)
            ->stream($certificate->certificate_number.'.pdf');
    }

    public function previewLetterhead(Request $request)
    {
        abort_unless($request->user()->can('certificates.issue') || $request->user()->can('certificates.approve_templates'), 403);

        return $this->certificates->generateLetterheadTemplatePdf()
            ->stream('absid-official-letterhead.pdf');
    }

    public function issueDocuments(Request $request, Member $member): RedirectResponse
    {
        abort_unless($request->user()->can('certificates.issue'), 403);

        $validated = $request->validate([
            'target' => ['nullable', 'in:all,certificate,id_card'],
            'reissue' => ['nullable', 'boolean'],
        ]);

        $target = $validated['target'] ?? 'all';
        $reissue = $request->boolean('reissue');
        $issued = [];
        $errors = [];

        if (in_array($target, ['all', 'certificate'], true)) {
            try {
                $this->certificates->issueCertificate($member, $request->user(), $reissue);
                $issued[] = 'Certificate';
            } catch (WorkflowException $e) {
                $errors[] = 'Certificate: '.$e->getMessage();
            }
        }

        if (in_array($target, ['all', 'id_card'], true)) {
            try {
                $this->certificates->issueIdCard($member, $request->user(), $reissue);
                $issued[] = 'ID Card';
            } catch (WorkflowException $e) {
                $errors[] = 'ID Card: '.$e->getMessage();
            }
        }

        if ($issued === [] && $errors !== []) {
            return back()->with('error', implode(' | ', $errors));
        }

        if ($errors !== []) {
            return back()
                ->with('success', implode(' & ', $issued)." issued for {$member->registration_number}.")
                ->with('warning', 'Pending document(s): '.implode(' | ', $errors));
        }

        return back()->with('success', implode(' and ', $issued)." issued for {$member->registration_number}.");
    }

    public function revokeCertificate(Request $request, MembershipCertificate $certificate): RedirectResponse
    {
        $validated = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:500']]);

        try {
            $this->certificates->revokeCertificate($certificate, $request->user(), $validated['reason']);
        } catch (WorkflowException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Certificate {$certificate->certificate_number} revoked.");
    }
}
