<?php

declare(strict_types=1);

namespace App\Services\Feedback;

use App\Mail\SiteFeedback;
use App\Support\MailTransport;
use Illuminate\Support\Facades\Mail;

class FeedbackDelivery
{
    public function isConfigured(): bool
    {
        // Never send private messages into logs or silently succeed via a log fallback.
        return MailTransport::delivers((string) config('feedback.mailer'))
            && filter_var(config('feedback.to'), FILTER_VALIDATE_EMAIL) !== false;
    }

    public function send(SiteFeedback $message): void
    {
        Mail::mailer((string) config('feedback.mailer'))
            ->to((string) config('feedback.to'))->send($message);
    }
}
