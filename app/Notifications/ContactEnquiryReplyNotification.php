<?php

namespace App\Notifications;

use App\Models\ContactEnquiry;
use App\Models\SystemSetting;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;
use Throwable;

class ContactEnquiryReplyNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(
        public readonly ContactEnquiry $enquiry,
        public readonly string $replyMessage,
        public readonly string $repliedByName
    ) {
        $this->afterCommit();
    }

    /**
     * @return list<int>
     */
    public function backoff(): array
    {
        return [15, 60, 180];
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject('Re: '.$this->enquiry->subject.' — ABSID Secretariat')
            ->greeting('Dear '.$this->enquiry->name.',')
            ->line($this->replyMessage)
            ->line('— '.$this->repliedByName.', ABSID Secretariat')
            ->line('Original Subject: '.$this->enquiry->subject);

        $secretariatEmail = trim((string) SystemSetting::getValue('contact_email', ''));
        if ($secretariatEmail !== '' && filter_var($secretariatEmail, FILTER_VALIDATE_EMAIL)) {
            $mail->replyTo($secretariatEmail, 'ABSID Secretariat');
        }

        return $mail->line('Association of Benue Solar Installers and Dealers (ABSID)');
    }

    public function failed(Throwable $exception): void
    {
        Log::error('Queued ContactEnquiryReplyNotification failed after retries.', [
            'enquiry_id' => $this->enquiry->id,
            'error' => $exception->getMessage(),
        ]);
    }
}
