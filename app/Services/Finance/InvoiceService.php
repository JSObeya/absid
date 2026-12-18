<?php

namespace App\Services\Finance;

use App\Enums\ApplicationStatus;
use App\Enums\InvoiceStatus;
use App\Enums\InvoiceType;
use App\Exceptions\WorkflowException;
use App\Models\Application;
use App\Models\EventRegistration;
use App\Models\Invoice;
use App\Models\TrainingProgramme;
use App\Models\User;
use Illuminate\Support\Str;

class InvoiceService
{
    public function createApplicationFeeInvoice(Application $application): Invoice
    {
        $existing = $application->invoices()
            ->where('invoice_type', InvoiceType::ApplicationFee->value)
            ->whereIn('status', [InvoiceStatus::Unpaid->value, InvoiceStatus::PendingVerification->value, InvoiceStatus::Paid->value])
            ->first();

        if ($existing) {
            return $existing;
        }

        $application->loadMissing(['category', 'feeSchedule']);
        $schedule = $application->feeSchedule;

        return Invoice::create([
            'invoice_number' => $this->generateInvoiceNumber('APP'),
            'user_id' => $application->user_id,
            'application_id' => $application->id,
            'invoice_type' => InvoiceType::ApplicationFee,
            'description' => "{$application->category->name} Application Fee (Non-Refundable) — {$application->reference}",
            'amount_kobo' => $schedule->application_fee_kobo,
            'currency' => $schedule->currency ?? 'NGN',
            'status' => InvoiceStatus::Unpaid,
            'due_at' => now()->addDays(14),
            'fee_schedule_snapshot' => [
                'schedule_id' => $schedule->id,
                'category_code' => $application->category->code,
                'application_fee_kobo' => $schedule->application_fee_kobo,
                'registration_fee_kobo' => $schedule->registration_fee_kobo,
                'currency' => $schedule->currency,
                'effective_from' => $schedule->effective_from?->toIso8601String(),
            ],
        ]);
    }

    public function createRegistrationFeeInvoice(Application $application): Invoice
    {
        $application->loadMissing(['category', 'feeSchedule', 'honoraryConferral']);

        if (! in_array($application->status, [
            ApplicationStatus::Approved,
            ApplicationStatus::AwaitingRegistrationFee,
        ], true)) {
            throw new WorkflowException('Registration fee invoice cannot be created before the application is formally approved.');
        }

        if ($application->category->requires_general_body_conferral) {
            if (! $application->honoraryConferral || $application->honoraryConferral->decision !== 'conferred') {
                throw new WorkflowException('Honorary Membership registration fee requires a recorded General Body conferral resolution first.');
            }
        }

        $existing = $application->invoices()
            ->where('invoice_type', InvoiceType::RegistrationFee->value)
            ->whereIn('status', [InvoiceStatus::Unpaid->value, InvoiceStatus::PendingVerification->value, InvoiceStatus::Paid->value])
            ->first();

        if ($existing) {
            return $existing;
        }

        $schedule = $application->feeSchedule;

        return Invoice::create([
            'invoice_number' => $this->generateInvoiceNumber('REG'),
            'user_id' => $application->user_id,
            'application_id' => $application->id,
            'invoice_type' => InvoiceType::RegistrationFee,
            'description' => "{$application->category->name} One-Time Registration Fee — {$application->reference}",
            'amount_kobo' => $schedule->registration_fee_kobo,
            'currency' => $schedule->currency ?? 'NGN',
            'status' => InvoiceStatus::Unpaid,
            'due_at' => now()->addDays(30),
            'fee_schedule_snapshot' => [
                'schedule_id' => $schedule->id,
                'category_code' => $application->category->code,
                'application_fee_kobo' => $schedule->application_fee_kobo,
                'registration_fee_kobo' => $schedule->registration_fee_kobo,
                'currency' => $schedule->currency,
                'effective_from' => $schedule->effective_from?->toIso8601String(),
            ],
        ]);
    }

    public function createTrainingFeeInvoice(TrainingProgramme $programme, EventRegistration $registration, User $user): Invoice
    {
        return Invoice::create([
            'invoice_number' => $this->generateInvoiceNumber('TRN'),
            'user_id' => $user->id,
            'event_registration_id' => $registration->id,
            'invoice_type' => InvoiceType::TrainingFee,
            'description' => "Training Registration Fee — {$programme->title}",
            'amount_kobo' => $programme->fee_kobo,
            'currency' => 'NGN',
            'status' => InvoiceStatus::Unpaid,
            'due_at' => $programme->starts_at,
        ]);
    }

    private function generateInvoiceNumber(string $prefix): string
    {
        do {
            $num = 'ABSID-INV-'.$prefix.'-'.now()->format('Ymd').'-'.strtoupper(Str::random(5));
        } while (Invoice::where('invoice_number', $num)->exists());

        return $num;
    }
}
