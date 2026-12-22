<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Support\Seo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

final class PasswordResetLinkController extends Controller
{
    public function create(): View
    {
        app(Seo::class)->title(__('Reset your password'))->noindex(nofollow: true);

        return view('auth.forgot-password');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email:rfc', 'max:255'],
        ]);

        // One answer for every outcome: sent, no such account, or a repeat the
        // broker throttled. The page must not say which addresses have accounts.
        Password::sendResetLink($credentials);

        return back()->with('status', __('If that address has an account, a link to choose a new password is on its way. The link works for :minutes minutes.', [
            'minutes' => config('auth.passwords.users.expire'),
        ]));
    }
}
