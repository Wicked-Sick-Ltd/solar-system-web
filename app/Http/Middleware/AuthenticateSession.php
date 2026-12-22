<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Session\Middleware\AuthenticateSession as FrameworkAuthenticateSession;

/**
 * Signs out a persisted session that has no password fingerprint.
 *
 * The framework middleware copies the account's current password hash into a
 * session that lacks one. A session from before fingerprints existed would
 * then survive a reset, adopting whatever the password is on its first request
 * afterwards. Sign-in stores the fingerprint immediately. Remember-me is left
 * to the framework check, which already compares the recaller cookie.
 */
final class AuthenticateSession extends FrameworkAuthenticateSession
{
    public function handle($request, Closure $next)
    {
        if ($request->hasSession() && $request->user() && $request->user()->getAuthPassword()) {
            $fingerprint = 'password_hash_'.$this->auth->getDefaultDriver();
            $signedIn = $request->session()->has($this->guard()->getName());

            // viaRemember() is only set once the user has been resolved above.
            if ($signedIn && ! $this->guard()->viaRemember() && ! $request->session()->has($fingerprint)) {
                $this->logout($request);
            }
        }

        return parent::handle($request, $next);
    }
}
