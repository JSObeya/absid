<?php

namespace App\Http\Controllers;

use App\Models\ApplicationDocument;
use App\Models\ApplicationEndorsement;
use App\Models\Payment;
use App\Models\WelfareCase;
use App\Services\Security\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SecureFileController extends Controller
{
    public function __construct(private readonly AuditLogService $audit) {}

    public function applicationDocument(Request $request, ApplicationDocument $document): StreamedResponse
    {
        $application = $document->application;
        abort_unless($application && $request->user()->can('view', $application), 403);
        abort_unless(Storage::disk('private')->exists($document->storage_path), 404);

        $this->audit->log('file.application_document_downloaded', $document, null, [
            'application_id' => $application->id,
        ], $request->user());

        return Storage::disk('private')->download($document->storage_path, $document->original_filename);
    }

    public function paymentEvidence(Request $request, Payment $payment): StreamedResponse
    {
        abort_unless($request->user()->can('view', $payment), 403);
        abort_unless($payment->evidence_path && Storage::disk('private')->exists($payment->evidence_path), 404);

        $this->audit->log('file.payment_evidence_downloaded', $payment, null, null, $request->user());

        return Storage::disk('private')->download($payment->evidence_path, 'payment-evidence-'.$payment->reference.'.'.pathinfo($payment->evidence_path, PATHINFO_EXTENSION));
    }

    public function endorsementDocument(Request $request, ApplicationEndorsement $endorsement): StreamedResponse
    {
        $user = $request->user();
        abort_unless($user->can('applications.view_all') || $user->id === $endorsement->executive_user_id, 403);
        abort_unless($endorsement->signed_document_path && Storage::disk('private')->exists($endorsement->signed_document_path), 404);

        $this->audit->log('file.endorsement_document_downloaded', $endorsement, null, null, $user);

        return Storage::disk('private')->download($endorsement->signed_document_path);
    }

    public function welfareDocument(Request $request, WelfareCase $case): StreamedResponse
    {
        abort_unless($request->user()->can('view', $case), 403);
        abort_unless($case->supporting_document_path && Storage::disk('private')->exists($case->supporting_document_path), 404);

        $this->audit->log('file.welfare_document_downloaded', $case, null, null, $request->user());

        return Storage::disk('private')->download($case->supporting_document_path);
    }
}
