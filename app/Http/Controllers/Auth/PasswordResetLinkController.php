<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Support\MailTransport;
use App\Support\Seo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

final class PasswordResetLinkController extends Controller
{
    public function create(): View
    {
        app(Seo::class)->title(__('Reset your password'))->noindex(nofollow: true);

        return view('auth.forgot-password');
    }

    public function store(Request $request): RedirectResponse
    {
        // These pages send no referrer, so every answer names its destination
        // instead of going "back" to whichever page the session loaded last.
        $email = $request->input('email');
        $form = to_route('password.request')->withInput(['email' => is_string($email) ? mb_substr($email, 0, 255) : '']);

        $validator = Validator::make(['email' => $email], [
            'email' => ['required', 'string', 'email:rfc', 'max:255'],
        ]);
        if ($validator->fails()) {
            return $form->withErrors($validator);
        }

        // Without a real transport the link would land in a log, or nowhere,
        // while this page said it was on its way. Refuse before issuing a token.
        if (! MailTransport::delivers((string) config('mail.default'))) {
            return $form->withErrors(['email' => __('Password reset is temporarily unavailable. Please email hello@publicuniverse.net.')]);
        }

        try {
            Password::sendResetLink(['email' => $email]);
        } catch (Throwable $e) {
            // The broker stored the token before the send failed. Remove it, or its
            // one-minute throttle would swallow the next attempt. Transport errors
            // can quote the address, so only the error's class is reported.
            if ($user = Password::getUser(['email' => $email])) {
                Password::deleteToken($user);
            }
            report(new RuntimeException('Password reset mail could not be sent: '.$e::class));
        }

        // One answer for every outcome: sent, no such account, a repeat the broker
        // throttled, or a failed send. The page must not say which addresses have accounts.
        return to_route('password.request')->with('status', __('If that address has an account, a link to choose a new password is on its way. The link works for :minutes minutes.', [
            'minutes' => config('auth.passwords.users.expire'),
        ]));
    }
}
