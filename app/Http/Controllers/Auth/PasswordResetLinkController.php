<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\MailTransport;
use App\Support\PasswordResetLock;
use App\Support\Seo;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use RuntimeException;
use stdClass;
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
            $this->issueResetLink($email);
        } catch (Throwable $e) {
            // Transport errors can quote the address, so only the error's class is reported.
            report(new RuntimeException('Password reset mail could not be sent: '.$e::class));
        }

        // One answer for every outcome: sent, no such account, a repeat the broker
        // throttled, or a failed send. The page must not say which addresses have accounts.
        return to_route('password.request')->with('status', __('If that address has an account, a link to choose a new password is on its way. The link works for :minutes minutes.', [
            'minutes' => config('auth.passwords.users.expire'),
        ]));
    }

    /**
     * One account at a time, and the mail send stays outside any database
     * transaction. SQLite takes a database-wide writer lock for the whole
     * transaction, so a slow provider would block every other write. The
     * token write itself is short. If sending fails, only this attempt's
     * token is removed or the previous row is put back.
     */
    private function issueResetLink(string $email): void
    {
        PasswordResetLock::forEmail($email)->block(5, function () use ($email): void {
            $user = Password::getUser(['email' => $email]);
            if (! $user instanceof User) {
                Password::sendResetLink(['email' => $email]);

                return;
            }

            $tokens = Password::broker()->getRepository();
            // Already decided. Calling the broker again can miss this and issue
            // another token once the throttle window has just closed.
            if ($tokens->recentlyCreatedToken($user)) {
                return;
            }

            $previous = $this->resetTokens()->where('email', $user->email)->first();
            $plain = DB::transaction(fn (): string => $tokens->create($user));

            try {
                $user->sendPasswordResetNotification($plain);
            } catch (Throwable $e) {
                $this->restoreOwnedToken($user, $plain, $previous instanceof stdClass ? $previous : null);
                throw $e;
            }
        });
    }

    private function restoreOwnedToken(User $user, string $plain, ?stdClass $previous): void
    {
        $email = $user->getEmailForPasswordReset();
        $current = $this->resetTokens()->where('email', $email)->first();
        if (! $current instanceof stdClass || ! is_string($current->token) || ! Hash::check($plain, $current->token)) {
            return;
        }

        $owned = $this->resetTokens()->where('email', $email)->where('token', $current->token);
        if ($previous === null || ! is_string($previous->token)) {
            $owned->delete();

            return;
        }

        $owned->update([
            'token' => $previous->token,
            'created_at' => $previous->created_at,
        ]);
    }

    /** The broker's token table, including a custom table or connection. */
    private function resetTokens(): Builder
    {
        $name = config('auth.defaults.passwords');
        $name = is_string($name) && $name !== '' ? $name : 'users';
        $config = config('auth.passwords.'.$name);
        $table = 'password_reset_tokens';
        $connection = null;
        if (is_array($config)) {
            if (is_string($config['table'] ?? null) && $config['table'] !== '') {
                $table = $config['table'];
            }
            if (is_string($config['connection'] ?? null) && $config['connection'] !== '') {
                $connection = $config['connection'];
            }
        }

        return DB::connection($connection)->table($table);
    }
}
