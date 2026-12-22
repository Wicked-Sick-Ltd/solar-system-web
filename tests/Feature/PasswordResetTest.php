<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

uses(RefreshDatabase::class);

beforeEach(fn () => fakeSolar());

/** Follow the emailed link, as a browser does, so the session holds the reset. */
function openResetLink(User $user, string $token): void
{
    test()->get('/reset-password/'.$token.'?email='.urlencode($user->email))
        ->assertRedirect('/reset-password');
}

it('links to the forgotten password page from sign in', function () {
    $this->get('/login')->assertOk()->assertSee('href="'.route('password.request').'"', false);
    $this->get('/forgot-password')->assertOk()->assertSee('Reset your password');
});

it('emails a reset link to a registered address', function () {
    Notification::fake();
    $user = User::factory()->create();

    $this->from('/forgot-password')->post('/forgot-password', ['email' => $user->email])
        ->assertRedirect('/forgot-password')
        ->assertSessionHas('status');

    Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user) {
        $url = $notification->toMail($user)->actionUrl;

        return str_starts_with($url, url('/reset-password/'.$notification->token))
            && str_contains($url, 'email='.urlencode($user->email));
    });
});

it('builds the emailed link on the canonical host, whatever host the request named', function () {
    Notification::fake();
    config(['app.url' => 'https://publicuniverse.test']);
    $user = User::factory()->create();

    $this->post('http://attacker.example/forgot-password', ['email' => $user->email])->assertRedirect();

    Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user) {
        return str_starts_with($notification->toMail($user)->actionUrl, 'https://publicuniverse.test/reset-password/'.$notification->token.'?email=');
    });
});

it('signs out sessions that were open before the password changed', function () {
    $user = User::factory()->create(['password' => 'old-password-1234']);
    $this->post('/login', ['email' => $user->email, 'password' => 'old-password-1234'])->assertRedirect('/');
    $this->get('/alerts')->assertOk();

    // Another device completes a reset. This session next arrives with the
    // old password's fingerprint.
    User::query()->whereKey($user->id)->update(['password' => Hash::make('new-password-1234')]);
    Auth::forgetGuards();

    $this->get('/alerts')->assertRedirect('/login');
    $this->assertGuest();
});

it('gives an unknown address the same answer and sends nothing', function () {
    Notification::fake();
    $user = User::factory()->create();

    $known = $this->from('/forgot-password')->post('/forgot-password', ['email' => $user->email]);
    $unknown = $this->from('/forgot-password')->post('/forgot-password', ['email' => 'nobody@example.test']);

    $unknown->assertRedirect('/forgot-password')->assertSessionHasNoErrors();
    expect($unknown->getSession()->get('status'))->toBe($known->getSession()->get('status'));
    Notification::assertSentToTimes($user, ResetPassword::class, 1);
    Notification::assertCount(1);
});

it('takes the token out of the address before showing the form', function () {
    $user = User::factory()->create();
    $token = Password::createToken($user);

    openResetLink($user, $token);

    // Carry the session cookie across the redirect, as a browser does.
    $this->withCookie(config('session.cookie'), session()->getId())->get('/reset-password')
        ->assertOk()
        ->assertSee('Choose a new password')
        ->assertDontSee($token)
        ->assertDontSee($user->email);
});

it('sets a new password from a valid link and signs the user in', function () {
    $user = User::factory()->create(['password' => 'old-password-1234']);
    $token = Password::createToken($user);
    openResetLink($user, $token);

    $this->post('/reset-password', [
        'password' => 'new-password-1234',
        'password_confirmation' => 'new-password-1234',
    ])->assertRedirect('/');

    $this->assertAuthenticatedAs($user);
    expect(Hash::check('new-password-1234', $user->fresh()->password))->toBeTrue();
    $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
    expect(session()->has('password_reset'))->toBeFalse();
});

it('keeps the link usable when the new password fails validation', function () {
    $user = User::factory()->create(['password' => 'old-password-1234']);
    openResetLink($user, Password::createToken($user));

    $this->from('/reset-password')->post('/reset-password', [
        'password' => 'short',
        'password_confirmation' => 'short',
    ])->assertRedirect('/reset-password')->assertSessionHasErrors('password');

    $this->assertGuest();
    expect(Hash::check('old-password-1234', $user->fresh()->password))->toBeTrue()
        ->and(session()->has('password_reset'))->toBeTrue();
});

it('turns away a wrong or expired link without changing the password', function (Closure $link) {
    $user = User::factory()->create(['password' => 'old-password-1234']);

    $this->get($link($user))
        ->assertRedirect('/forgot-password')
        ->assertSessionHasErrors('email');

    $this->post('/reset-password', [
        'password' => 'new-password-1234',
        'password_confirmation' => 'new-password-1234',
    ])->assertRedirect('/forgot-password');

    $this->assertGuest();
    expect(Hash::check('old-password-1234', $user->fresh()->password))->toBeTrue();
})->with([
    'wrong token' => [fn (User $user) => '/reset-password/not-the-token?email='.urlencode($user->email)],
    'unknown address' => [fn (User $user) => '/reset-password/'.Password::createToken($user).'?email=nobody%40example.test'],
    'no address' => [fn (User $user) => '/reset-password/'.Password::createToken($user)],
    'expired token' => [function (User $user) {
        $token = Password::createToken($user);
        test()->travel(61)->minutes();

        return '/reset-password/'.$token.'?email='.urlencode($user->email);
    }],
]);

it('sends a visitor without a link to request one', function () {
    $this->get('/reset-password')->assertRedirect('/forgot-password');
});

it('keeps the reset pages out of the index, shared caches and referrers', function (string $path) {
    $response = $this->get($path);

    expect($response->headers->get('Cache-Control'))->toContain('private')->toContain('no-store')
        ->and($response->headers->get('Referrer-Policy'))->toBe('no-referrer');
})->with(['/forgot-password', '/reset-password', '/reset-password/some-token?email=a%40example.test']);

it('titles the reset pages and marks them noindex', function () {
    $brand = config('site.name');
    $user = User::factory()->create();

    $this->get('/forgot-password')->assertOk()
        ->assertSee("<title>Reset your password · {$brand}</title>", false)
        ->assertSee('<meta name="robots" content="noindex, nofollow">', false);

    openResetLink($user, Password::createToken($user));
    $this->withCookie(config('session.cookie'), session()->getId())->get('/reset-password')->assertOk()
        ->assertSee("<title>Choose a new password · {$brand}</title>", false)
        ->assertSee('<meta name="robots" content="noindex, nofollow">', false);
});
