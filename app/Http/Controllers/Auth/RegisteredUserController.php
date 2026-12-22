<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\MailText;
use App\Support\Seo;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

final class RegisteredUserController extends Controller
{
    public function create(): View
    {
        app(Seo::class)->title(__('Create account'))->noindex(nofollow: true);

        return view('auth.register');
    }

    /** @throws ValidationException */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'not_regex:'.MailText::DISPLAY_NAME_FORBIDDEN],
            'email' => ['required', 'string', 'email:rfc', 'max:255'],
            'password' => ['required', 'confirmed', Password::min(10)],
        ], [
            'name.not_regex' => __('Your name must be on one line and cannot include [ ] < > or \\.'),
        ]);

        // The unique index decides whether the email is free. A validation rule
        // asking first cannot: two copies of one submission (double click, autofill
        // plus Enter) both get "free", and the slower one hits the index anyway.
        try {
            Auth::login(User::query()->create($validated));
        } catch (UniqueConstraintViolationException) {
            // The account exists. The repeated submission carries its password, so
            // sign that visitor in; anyone else is told the email is taken.
            if (! Auth::attempt(Arr::only($validated, ['email', 'password']))) {
                throw ValidationException::withMessages([
                    'email' => __('validation.unique', ['attribute' => 'email']),
                ]);
            }
        }
        $request->session()->regenerate();

        return redirect()->intended(route('home'));
    }
}
