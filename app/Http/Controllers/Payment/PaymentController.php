<?php

namespace App\Http\Controllers\Payment;

use App\Enums\PaymentProvider;
use App\Exceptions\WorkflowException;
use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Payment;
use App\Services\Document\PrivateFileService;
use App\Services\Finance\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function __construct(
        private readonly PaymentService $payments,
        private readonly PrivateFileService $privateFiles
    ) {}

    public function initiateOnline(Request $request, Invoice $invoice): RedirectResponse
    {
        $provider = PaymentProvider::tryFrom((string) $request->input('provider', 'paystack')) ?? PaymentProvider::Paystack;

        try {
            $result = $this->payments->initiateOnlinePayment($invoice, $request->user(), $provider);
        } catch (WorkflowException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->away($result['authorization_url']);
    }

    public function submitManual(Request $request, Invoice $invoice): RedirectResponse
    {
        $validated = $request->validate([
            'evidence' => ['required', 'file', 'max:5120'],
            'evidence_notes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $stored = $this->privateFiles->store($request->file('evidence'), "payments/{$invoice->id}");
            $this->payments->submitManualBankTransfer($invoice, $request->user(), $stored['path'], $validated['evidence_notes'] ?? null);
        } catch (\InvalidArgumentException|WorkflowException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('member.invoices.index')
            ->with('success', 'Bank transfer evidence uploaded securely. A Finance Officer will verify your payment shortly.');
    }

    public function sandboxCheckout(Request $request, string $reference): View
    {
        abort_unless(config('absid.payments.sandbox_mode', true), 404);
        $payment = Payment::with('invoice')->where('reference', $reference)->firstOrFail();
        abort_unless($request->user()->id === $payment->user_id, 403);

        return view('payments.sandbox-checkout', ['payment' => $payment]);
    }

    public function sandboxComplete(Request $request, string $reference): RedirectResponse
    {
        abort_unless(config('absid.payments.sandbox_mode', true), 404);
        $payment = Payment::with('invoice')->where('reference', $reference)->firstOrFail();
        abort_unless($request->user()->id === $payment->user_id, 403);

        $outcome = $request->input('outcome', 'success');

        try {
            $this->payments->verifyFromGatewayPayload($payment->reference, [
                'status' => $outcome === 'success' ? 'success' : 'failed',
                'amount_kobo' => $payment->amount_kobo,
                'currency' => $payment->currency,
                'provider_reference' => 'SANDBOX-'.now()->timestamp,
                'sandbox' => true,
            ], $payment->provider, $request->user());
        } catch (WorkflowException $e) {
            return redirect()->route('member.invoices.index')->with('error', $e->getMessage());
        }

        return redirect()->route('member.dashboard')
            ->with('success', 'Sandbox payment verified! Your receipt has been issued and your workflow has advanced.');
    }

    public function callback(Request $request, string $provider): RedirectResponse
    {
        $reference = (string) ($request->query('reference') ?: $request->query('tx_ref', ''));
        if ($reference === '') {
            return redirect()->route('member.invoices.index')->with('error', 'Missing payment reference.');
        }

        if ($provider === 'paystack') {
            $secret = (string) config('absid.payments.paystack.secret_key');
            $res = Http::withToken($secret)
                ->timeout(15)
                ->get(rtrim((string) config('absid.payments.paystack.base_url'), '/').'/transaction/verify/'.urlencode($reference));

            if (! $res->successful() || ! data_get($res->json(), 'status')) {
                return redirect()->route('member.invoices.index')->with('error', 'Server-side payment verification with Paystack failed.');
            }

            try {
                $this->payments->verifyFromGatewayPayload($reference, [
                    'status' => (string) data_get($res->json(), 'data.status'),
                    'amount_kobo' => (int) data_get($res->json(), 'data.amount'),
                    'currency' => (string) data_get($res->json(), 'data.currency'),
                    'provider_reference' => (string) data_get($res->json(), 'data.id', $reference),
                    'raw' => $res->json(),
                ], PaymentProvider::Paystack, $request->user());
            } catch (WorkflowException $e) {
                return redirect()->route('member.invoices.index')->with('error', $e->getMessage());
            }

            return redirect()->route('member.dashboard')->with('success', 'Payment verified on server successfully!');
        }

        if ($provider === 'flutterwave') {
            $transactionId = (string) $request->query('transaction_id', '');
            $secret = (string) config('absid.payments.flutterwave.secret_key');
            if ($transactionId === '' || $secret === '') {
                return redirect()->route('member.invoices.index')->with('error', 'Missing Flutterwave transaction verification parameters.');
            }

            $res = Http::withToken($secret)
                ->timeout(15)
                ->get(rtrim((string) config('absid.payments.flutterwave.base_url'), '/').'/transactions/'.urlencode($transactionId).'/verify');

            if (! $res->successful() || data_get($res->json(), 'status') !== 'success') {
                return redirect()->route('member.invoices.index')->with('error', 'Server-side payment verification with Flutterwave failed.');
            }

            $txRef = (string) data_get($res->json(), 'data.tx_ref', $reference);
            $amountNgn = (float) data_get($res->json(), 'data.amount', 0);

            try {
                $this->payments->verifyFromGatewayPayload($txRef, [
                    'status' => (string) data_get($res->json(), 'data.status'),
                    'amount_kobo' => (int) round($amountNgn * 100),
                    'currency' => (string) data_get($res->json(), 'data.currency'),
                    'provider_reference' => (string) data_get($res->json(), 'data.flw_ref', $transactionId),
                    'raw' => $res->json(),
                ], PaymentProvider::Flutterwave, $request->user());
            } catch (WorkflowException $e) {
                return redirect()->route('member.invoices.index')->with('error', $e->getMessage());
            }

            return redirect()->route('member.dashboard')->with('success', 'Flutterwave payment verified on server successfully!');
        }

        return redirect()->route('member.invoices.index')->with('info', 'Payment callback received; awaiting server verification.');
    }

    public function paystackWebhook(Request $request): JsonResponse
    {
        try {
            $result = $this->payments->handlePaystackWebhook(
                $request->getContent(),
                $request->header('X-Paystack-Signature')
            );

            return response()->json($result, 200);
        } catch (WorkflowException $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    public function flutterwaveWebhook(Request $request): JsonResponse
    {
        try {
            $result = $this->payments->handleFlutterwaveWebhook(
                $request->getContent(),
                $request->header('verif-hash')
            );

            return response()->json($result, 200);
        } catch (WorkflowException $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }
}
