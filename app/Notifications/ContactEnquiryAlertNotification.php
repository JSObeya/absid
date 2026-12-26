<?php

namespace App\Notifications;

use App\Models\ContactEnquiry;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;
use Throwable;

class ContactEnquiryAlertNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(
        public readonly ContactEnquiry $enquiry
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
            ->subject('[ABSID Contact Enquiry] '.$this->enquiry->subject)
            ->replyTo($this->enquiry->email, $this->enquiry->name)
            ->greeting('Hello ABSID Secretariat,')
            ->line('A new message has been submitted via the ABSID Contact Us form.')
            ->line('From: '.$this->enquiry->name.' ('.$this->enquiry->email.')');

        if (! empty($this->enquiry->phone)) {
            $mail->line('Phone: '.$this->enquiry->phone);
        }

        return $mail
            ->line('Subject: '.$this->enquiry->subject)
            ->line('Message:')
            ->line($this->enquiry->message)
            ->action('Open Enquiries in Admin Portal', route('admin.cms.index').'#enquiries')
            ->line('You may reply directly to this email or respond from the ABSID Admin Portal.');
    }

    public function failed(Throwable $exception): void
    {
        Log::error('Queued ContactEnquiryAlertNotification failed after retries.', [
            'enquiry_id' => $this->enquiry->id,
            'error' => $exception->getMessage(),
        ]);
    }
}
