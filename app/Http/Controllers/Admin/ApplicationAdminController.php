<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ApplicationStatus;
use App\Exceptions\WorkflowException;
use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\MembershipCategory;
use App\Models\User;
use App\Services\Document\PrivateFileService;
use App\Services\Workflow\ApplicationWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ApplicationAdminController extends Controller
{
    public function __construct(
        private readonly ApplicationWorkflowService $workflow,
        private readonly PrivateFileService $privateFiles
    ) {}

    public function index(Request $request): View
    {
        abort_unless($request->user()->can('applications.view_all'), 403);

        $applications = Application::with(['user', 'category', 'profile'])
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->when($request->query('category_id'), fn ($q, $c) => $q->where('membership_category_id', $c))
            ->when($request->query('q'), function ($q, $term) {
                $q->where(function ($sub) use ($term) {
                    $sub->where('reference', 'like', "%{$term}%")
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%"));
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.applications.index', [
            'applications' => $applications,
            'statuses' => ApplicationStatus::cases(),
            'categories' => MembershipCategory::orderBy('sort_order')->get(),
        ]);
    }

    public function show(Request $request, Application $application): View
    {
        abort_unless($request->user()->can('applications.view_all'), 403);

        $application->load([
            'user', 'category', 'feeSchedule', 'profile', 'documents',
            'endorsements.executive', 'reviews.reviewer', 'councilDecisions.recorder',
            'honoraryNomination.nominator', 'honoraryConferral.recorder',
            'statusHistories.actor', 'invoices.payments', 'member',
        ]);

        return view('admin.applications.show', [
            'application' => $application,
            'validEndorsementCount' => $application->validEndorsementCount(),
            'canEndorseNow' => $request->user()->can('endorse', $application),
        ]);
    }

    public function downloadApplicationFormPdf(Request $request, Application $application)
    {
        abort_unless($request->user()->can('applications.view_all'), 403);

        return app(\App\Services\Document\CertificateService::class)
            ->generateMembershipApplicationFormPdf($application)
            ->download('ABSID-Application-'.$application->reference.'.pdf');
    }

    public function issueForm(Request $request, Application $application): RedirectResponse
    {
        try {
            $this->workflow->issueOfficialForm($application, $request->user());
        } catch (WorkflowException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Official application form issued for {$application->reference}.");
    }

    public function screen(Request $request, Application $application): RedirectResponse
    {
        $validated = $request->validate([
            'outcome' => ['required', 'in:cleared,correction_required'],
            'applicant_feedback' => ['nullable', 'string', 'max:2000'],
            'internal_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            $this->workflow->screenApplication(
                $application,
                $request->user(),
                $validated['outcome'],
                $validated['applicant_feedback'] ?? null,
                $validated['internal_notes'] ?? null
            );
        } catch (WorkflowException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Preliminary screening recorded.');
    }

    public function endorse(Request $request, Application $application): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', 'in:endorsed,declined'],
            'endorsement_method' => ['required', 'in:electronic,uploaded_document'],
            'comments' => ['nullable', 'string', 'max:2000'],
            'signed_document' => ['nullable', 'file', 'max:5120'],
        ]);

        $signedPath = null;
        if ($request->hasFile('signed_document')) {
            try {
                $stored = $this->privateFiles->store($request->file('signed_document'), "endorsements/{$application->id}");
                $signedPath = $stored['path'];
            } catch (\InvalidArgumentException $e) {
                return back()->with('error', $e->getMessage());
            }
        }

        try {
            $this->workflow->endorseApplication(
                $application,
                $request->user(),
                $validated['decision'],
                $validated['endorsement_method'],
                $validated['comments'] ?? null,
                $signedPath
            );
        } catch (WorkflowException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Executive Council endorsement recorded securely.');
    }

    public function recordCouncilDecision(Request $request, Application $application): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', 'in:approved,rejected,deferred'],
            'meeting_reference' => ['required', 'string', 'max:120'],
            'meeting_date' => ['required', 'date'],
            'summary' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            $this->workflow->recordCouncilDecision(
                $application,
                $request->user(),
                $validated['decision'],
                $validated['meeting_reference'],
                $validated['meeting_date'],
                $validated['summary'] ?? null
            );
        } catch (WorkflowException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Executive Council decision recorded.');
    }

    public function honoraryIndex(Request $request): View
    {
        abort_unless($request->user()->can('applications.nominate_honorary') || $request->user()->can('applications.record_honorary_conferral'), 403);

        $nominations = Application::with(['user', 'honoraryNomination.nominator', 'honoraryConferral'])
            ->whereHas('category', fn ($q) => $q->where('code', 'HON'))
            ->latest()
            ->get();

        return view('admin.applications.honorary', [
            'nominations' => $nominations,
            'users' => User::orderBy('name')->get(['id', 'name', 'email']),
        ]);
    }

    public function storeHonoraryNomination(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nominee_user_id' => ['required', 'integer', 'exists:users,id'],
            'citation' => ['required', 'string', 'min:20', 'max:3000'],
            'service_justification' => ['required', 'string', 'min:20', 'max:3000'],
        ]);

        $nominee = User::findOrFail($validated['nominee_user_id']);

        try {
            $app = $this->workflow->createHonoraryNomination($request->user(), $nominee, $validated);
        } catch (WorkflowException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.applications.show', $app)
            ->with('success', "Honorary Membership nomination {$app->reference} initiated.");
    }

    public function recordHonoraryConferral(Request $request, Application $application): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', 'in:conferred,declined'],
            'general_body_meeting_reference' => ['required', 'string', 'max:120'],
            'conferral_date' => ['required', 'date'],
            'resolution_summary' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            $this->workflow->recordHonoraryConferral(
                $application,
                $request->user(),
                $validated['decision'],
                $validated['general_body_meeting_reference'],
                $validated['conferral_date'],
                $validated['resolution_summary'] ?? null
            );
        } catch (WorkflowException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'General Body conferral resolution recorded.');
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        abort_unless($request->user()->can('applications.view_all'), 403);

        $apps = Application::with(['user', 'category', 'profile'])
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->when($request->query('category_id'), fn ($q, $c) => $q->where('membership_category_id', (int) $c))
            ->when($request->query('from'), fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($request->query('to'), fn ($q, $d) => $q->whereDate('created_at', '<=', $d))
            ->when($request->query('q'), function ($q, $term) {
                $q->where(function ($sub) use ($term) {
                    $sub->where('reference', 'like', "%{$term}%")
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%"));
                });
            })
            ->latest()
            ->get();

        return response()->streamDownload(function () use ($apps) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Reference', 'Applicant', 'Email', 'Category', 'Type', 'Status', 'Revision', 'Submitted At']);
            foreach ($apps as $a) {
                fputcsv($out, [
                    $a->reference,
                    $a->displayName(),
                    $a->user?->email,
                    $a->category?->name,
                    $a->applicant_type,
                    $a->status->label(),
                    $a->current_revision,
                    $a->submitted_at?->toIso8601String(),
                ]);
            }
            fclose($out);
        }, 'absid-applications-'.now()->format('Ymd').'.csv', ['Content-Type' => 'text/csv']);
    }
}
