<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\ConfigurationUrlParser;
use Throwable;

final class MailTransport
{
    /**
     * Whether a configured mailer hands mail to a real transport. `log` and
     * `array` deliver nothing, and a failover or round-robin chain can end in
     * one of them, so private mail (feedback, password reset links) must not
     * be sent through any of those: it would sit in a log or vanish while the
     * page reports success.
     */
    public static function delivers(string $mailer): bool
    {
        $mailConfig = config('mail.driver') ? config('mail') : config('mail.mailers.'.$mailer);
        if (! is_array($mailConfig)) {
            return false;
        }
        try {
            // Match MailManager's effective configuration, including MAIL_URL overrides.
            $transport = isset($mailConfig['url'])
                ? (new ConfigurationUrlParser)->parseConfiguration($mailConfig)['driver'] ?? null
                : $mailConfig['transport'] ?? config('mail.driver');
        } catch (Throwable) {
            return false;
        }

        return in_array($transport, ['smtp', 'sendmail', 'ses', 'ses-v2', 'mailgun', 'postmark', 'resend'], true);
    }
}
