<?php

namespace App\Notifications;

class TechnicalReviewReminder extends PortalEventNotification
{
    public function via(object $notifiable): array
    {
        return ['database'];
    }
}
