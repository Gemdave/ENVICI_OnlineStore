<?php

namespace App\Support;

use App\Mail\NotificationMail;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

class Notifier
{
    // Send a simple notification email; a mail failure must never break the workflow.
    public static function send(?User $to, string $subject, array $lines, ?string $actionLabel = null, ?string $actionUrl = null): void
    {
        if (! $to) {
            return;
        }

        try {
            Mail::to($to->email)->send(new NotificationMail($subject, $lines, $actionLabel, $actionUrl));
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
