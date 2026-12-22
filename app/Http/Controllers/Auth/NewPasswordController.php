<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\PasswordResetLock;
use App\Support\Seo;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;

final class NewPasswordController extends Controller
{
    /** Session key for the address and token taken from an emailed link. */
    private const string PENDING = 'password_reset';

    /**
     * The emailed link. The token and address move into the session and the
     * visitor is redirected to a plain address, so no rendered page, analytics
     * hit or referrer carries the token. The form shows the address, so the
     * visitor can see which account the new password is for.
     */
    public function accept(Request $request, string $token): RedirectResponse
    {
        $email = $request->query('email');
        $user = is_string($email) ? Password::getUser(['email' => $email]) : null;

        if ($user === null || ! Password::tokenExists($user, $token)) {
            // A bad link must not leave an earlier, valid link's credentials behind.
            $request->session()->forget(self::PENDING);

            return $this->invalidLink();
        }

        // The emailed link is what grants reset authority. Replace the session,
        // including its CSRF token, so a cookie copied before this request cannot
        // use the token, and a form already open for another account cannot submit.
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $request->session()->put(self::PENDING, ['email' => $email, 'token' => $token]);

        return redirect()->route('password.edit');
    }

    public function create(Request $request): View|RedirectResponse
    {
        if (! $request->session()->has(self::PENDING)) {
            return redirect()->route('password.request');
        }

        app(Seo::class)->title(__('Choose a new password'))->noindex(nofollow: true);

        return view('auth.reset-password', ['email' => $request->session()->get(self::PENDING.'.email')]);
    }

    public function store(Request $request): RedirectResponse
    {
        $pending = $request->session()->get(self::PENDING);
        if (! is_array($pending)) {
            return redirect()->route('password.request');
        }

        // The form names the account it was opened for. A later link opened in
        // another tab replaces the pending reset, and that older form must not
        // set the newer account's password.
        if ($request->input('email') !== $pending['email']) {
            return to_route('password.edit')->withErrors([
                'email' => __('That form was for a different reset link. This one sets the password for the address shown here.'),
            ]);
        }

        $validator = Validator::make($request->only('password', 'password_confirmation'), [
            'password' => ['required', 'confirmed', PasswordRule::min(10)],
        ]);
        if ($validator->fails()) {
            // No referrer reaches this request, so name the form instead of going "back".
            return to_route('password.edit')->withErrors($validator);
        }

        $email = $pending['email'] ?? null;
        if (! is_string($email)) {
            return redirect()->route('password.request');
        }

        // Same account lock as issuing a link, so a failed resend cannot put
        // back a token this request has already consumed.
        try {
            return PasswordResetLock::forEmail($email)->block(5, function () use ($request, $pending, $validator): RedirectResponse {
                $status = Password::reset(
                    [...$pending, 'password' => $validator->validated()['password']],
                    function (User $user, string $password): void {
                        // The model's hashed cast hashes the new password.
                        $user->forceFill(['password' => $password])->setRememberToken(Str::random(60));
                        $user->save();
                        event(new PasswordReset($user));
                        Auth::login($user);
                    },
                );
                $request->session()->forget(self::PENDING);

                if ($status !== Password::PASSWORD_RESET) {
                    return $this->invalidLink();
                }

                $request->session()->regenerate();

                return redirect()->route('home');
            });
        } catch (LockTimeoutException) {
            return $this->invalidLink();
        }
    }

    private function invalidLink(): RedirectResponse
    {
        return redirect()->route('password.request')->withErrors([
            'email' => __('That reset link is not valid or has expired. Request a new one below.'),
        ]);
    }
}
