<?php

declare(strict_types=1);

use App\Http\Middleware\AuthenticateSession;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

beforeEach(function () {
    fakeSolar();
    // The suite's `array` mailer delivers nothing, and the form refuses to issue
    // tokens it cannot email. Sending itself is faked in each test.
    config(['mail.default' => 'smtp']);
});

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

it('records the password fingerprint when signing in', function () {
    $user = User::factory()->create(['password' => 'old-password-1234']);

    $this->post('/login', ['email' => $user->email, 'password' => 'old-password-1234'])->assertRedirect('/');

    expect(collect(session()->all())->keys()->contains(
        fn (string $key): bool => str_starts_with($key, 'password_hash_'),
    ))->toBeTrue();

    // No later request has run, so nothing has had a chance to fill a missing
    // fingerprint from the password this update just stored.
    User::query()->whereKey($user->id)->update(['password' => Hash::make('new-password-1234')]);
    Auth::forgetGuards();

    $this->get('/alerts')->assertRedirect('/login');
    $this->assertGuest();
});

it('signs out a session that never recorded a password fingerprint', function () {
    $user = User::factory()->create(['password' => 'old-password-1234']);
    $this->post('/login', ['email' => $user->email, 'password' => 'old-password-1234'])->assertRedirect('/');

    $removed = false;
    foreach (array_keys(session()->all()) as $key) {
        if (str_starts_with($key, 'password_hash_')) {
            session()->forget($key);
            $removed = true;
        }
    }
    expect($removed)->toBeTrue();
    session()->save();
    Auth::forgetGuards();

    $this->get('/alerts')->assertRedirect('/login');
    $this->assertGuest();
});

it('runs the application session check on every web route', function () {
    app(Kernel::class);
    $web = app('router')->getMiddlewareGroups()['web'];

    expect($web)->toContain(AuthenticateSession::class)
        ->and(array_count_values($web)[AuthenticateSession::class])->toBe(1)
        ->and($web)->not->toContain(Illuminate\Session\Middleware\AuthenticateSession::class)
        ->and($web)->not->toContain('auth.session');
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

it('refuses every address alike when mail would not be delivered', function (array $mail) {
    Notification::fake();
    config($mail);
    $user = User::factory()->create();

    foreach ([$user->email, 'nobody@example.test'] as $email) {
        $this->from('/login')->post('/forgot-password', ['email' => $email])
            ->assertRedirect('/forgot-password')
            ->assertSessionHasErrors(['email' => 'Password reset is temporarily unavailable. Please email hello@publicuniverse.net.'])
            ->assertSessionMissing('status');
    }

    Notification::assertNothingSent();
    $this->assertDatabaseCount('password_reset_tokens', 0);
})->with([
    'log mailer' => [['mail.default' => 'log']],
    'array mailer' => [['mail.default' => 'array']],
    'failover that can end in the log' => [['mail.default' => 'failover']],
]);

it('sends the reset email outside a database transaction', function () {
    $user = User::factory()->create();
    // The suite wraps each test in a transaction, so the token insert sits one
    // level deeper than the mail send. The send must not share that level:
    // on SQLite a transaction holds the writer lock until it commits.
    $levelDuringInsert = null;
    $levelDuringSend = null;
    DB::listen(function (object $query) use (&$levelDuringInsert): void {
        $sql = strtolower($query->sql);
        if (str_contains($sql, 'insert') && str_contains($sql, 'password_reset_tokens')) {
            $levelDuringInsert = DB::transactionLevel();
        }
    });
    Notification::shouldReceive('send')->once()->andReturnUsing(function () use (&$levelDuringSend): void {
        $levelDuringSend = DB::transactionLevel();
    });

    $this->post('/forgot-password', ['email' => $user->email])
        ->assertRedirect('/forgot-password')
        ->assertSessionHas('status');

    expect($levelDuringInsert)->toBeInt()
        ->and($levelDuringSend)->toBeInt()
        ->and($levelDuringSend)->toBeLessThan($levelDuringInsert);
    expect(Password::broker()->getRepository()->recentlyCreatedToken($user))->toBeTrue();
});

it('leaves a just emailed reset token unchanged', function () {
    Notification::fake();
    $user = User::factory()->create();

    $this->post('/forgot-password', ['email' => $user->email])->assertSessionHas('status');
    $this->post('/forgot-password', ['email' => $user->email])->assertSessionHas('status');

    Notification::assertSentToTimes($user, ResetPassword::class, 1);
});

it('does not restore a reset token consumed while a replacement link was being issued', function () {
    $user = User::factory()->create(['password' => 'old-password-1234']);
    $kept = Password::createToken($user);
    DB::table('password_reset_tokens')->where('email', $user->email)->update(['created_at' => now()->subMinutes(2)]);
    openResetLink($user, $kept);

    Notification::shouldReceive('send')->once()->andReturnUsing(function () use ($user): void {
        // The account lock is held across this send. Submitting the open form
        // must not use the snapshotted token, or a failed send would make that
        // used link valid again.
        test()->post('/reset-password', [
            'email' => $user->email,
            'password' => 'new-password-1234',
            'password_confirmation' => 'new-password-1234',
        ]);
        throw new RuntimeException('550 rejected');
    });

    $this->post('/forgot-password', ['email' => $user->email])
        ->assertRedirect('/forgot-password')
        ->assertSessionHas('status');

    expect(Hash::check('old-password-1234', $user->fresh()->password))->toBeTrue()
        ->and(Password::tokenExists($user, $kept))->toBeTrue();
});

it('restores a failed reset on the broker connection and table', function () {
    config([
        'database.connections.password_resets' => [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ],
        'auth.passwords.users.connection' => 'password_resets',
        'auth.passwords.users.table' => 'account_reset_tokens',
    ]);
    Schema::connection('password_resets')->create('account_reset_tokens', function (Blueprint $table): void {
        $table->string('email')->primary();
        $table->string('token');
        $table->timestamp('created_at')->nullable();
    });

    $user = User::factory()->create();
    $kept = Password::createToken($user);
    DB::connection('password_resets')->table('account_reset_tokens')->where('email', $user->email)->update([
        'created_at' => now()->subMinutes(2),
    ]);
    Notification::shouldReceive('send')->once()->andThrow(new RuntimeException('550 rejected'));

    $this->post('/forgot-password', ['email' => $user->email])
        ->assertRedirect('/forgot-password')
        ->assertSessionHas('status');

    expect(Password::tokenExists($user, $kept))->toBeTrue();
    $this->assertDatabaseCount('password_reset_tokens', 0);
    expect(DB::connection('password_resets')->table('account_reset_tokens')->count())->toBe(1);
});

it('keeps an already emailed reset token when sending fails', function () {
    $user = User::factory()->create();
    $kept = Password::createToken($user);
    // Outside the broker's one-minute throttle, so this request tries to replace it.
    DB::table('password_reset_tokens')->where('email', $user->email)->update(['created_at' => now()->subMinutes(2)]);
    Notification::shouldReceive('send')->once()->andThrow(new RuntimeException('550 rejected <'.$user->email.'>'));

    $this->post('/forgot-password', ['email' => $user->email])
        ->assertRedirect('/forgot-password')
        ->assertSessionHasNoErrors()
        ->assertSessionHas('status');

    expect(Password::tokenExists($user, $kept))->toBeTrue();
});

it('keeps an already emailed reset token when the new token cannot be stored', function () {
    $user = User::factory()->create();
    $kept = Password::createToken($user);
    DB::table('password_reset_tokens')->where('email', $user->email)->update(['created_at' => now()->subMinutes(2)]);
    DB::listen(function (object $query): void {
        $sql = strtolower($query->sql);
        if (str_contains($sql, 'insert') && str_contains($sql, 'password_reset_tokens')) {
            throw new RuntimeException('insert failed');
        }
    });

    $this->post('/forgot-password', ['email' => $user->email])
        ->assertRedirect('/forgot-password')
        ->assertSessionHasNoErrors()
        ->assertSessionHas('status');

    expect(Password::tokenExists($user, $kept))->toBeTrue();
});

it('does not replace a fresh token when the address is asked again', function () {
    Notification::fake();
    $user = User::factory()->create();

    $this->post('/forgot-password', ['email' => $user->email])->assertRedirect('/forgot-password');
    $first = DB::table('password_reset_tokens')->where('email', $user->email)->value('token');

    $this->post('/forgot-password', ['email' => $user->email])
        ->assertRedirect('/forgot-password')
        ->assertSessionHas('status');

    expect(DB::table('password_reset_tokens')->where('email', $user->email)->value('token'))->toBe($first);
    Notification::assertSentToTimes($user, ResetPassword::class, 1);
});

it('keeps tokens in the broker table when that table is not the default', function () {
    Schema::create('reset_tokens_custom', function (Blueprint $table): void {
        $table->string('email')->primary();
        $table->string('token');
        $table->timestamp('created_at')->nullable();
    });
    config([
        'auth.passwords.users.table' => 'reset_tokens_custom',
        'auth.passwords.users.connection' => config('database.default'),
    ]);
    $user = User::factory()->create();
    $kept = Password::createToken($user);
    DB::table('reset_tokens_custom')->where('email', $user->email)->update(['created_at' => now()->subMinutes(2)]);
    Notification::shouldReceive('send')->once()->andThrow(new RuntimeException('550 rejected'));

    $this->post('/forgot-password', ['email' => $user->email])
        ->assertRedirect('/forgot-password')
        ->assertSessionHas('status');

    expect(Password::tokenExists($user, $kept))->toBeTrue()
        ->and(DB::table('password_reset_tokens')->count())->toBe(0);
});

it('gives the usual answer and allows a retry when sending fails', function () {
    $user = User::factory()->create();
    Notification::shouldReceive('send')->once()->andThrow(new RuntimeException('550 rejected <'.$user->email.'>'));

    $this->post('/forgot-password', ['email' => $user->email])
        ->assertRedirect('/forgot-password')
        ->assertSessionHasNoErrors()
        ->assertSessionHas('status');

    // No token is left behind, so the broker does not throttle the next request.
    $this->assertDatabaseCount('password_reset_tokens', 0);
});

it('returns to the form it was sent from, whatever page the session saw last', function () {
    Notification::fake();
    $user = User::factory()->create();

    $this->from('/login')->post('/forgot-password', ['email' => $user->email])
        ->assertRedirect('/forgot-password')->assertSessionHas('status');
    $this->from('/login')->post('/forgot-password', ['email' => 'not-an-address'])
        ->assertRedirect('/forgot-password')->assertSessionHasErrors('email');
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

it('takes the token out of the address and names the account on the form', function () {
    $user = User::factory()->create();
    $token = Password::createToken($user);

    openResetLink($user, $token);

    // Carry the session cookie across the redirect, as a browser does.
    $this->withCookie(config('session.cookie'), session()->getId())->get('/reset-password')
        ->assertOk()
        ->assertSee('Choose a new password')
        ->assertDontSee($token)
        ->assertSee('value="'.$user->email.'"', false);
});

it('sets a new password from a valid link and signs the user in', function () {
    $user = User::factory()->create(['password' => 'old-password-1234']);
    $token = Password::createToken($user);
    openResetLink($user, $token);

    $this->post('/reset-password', [
        'email' => $user->email,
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

    // Another tab was the last page this session loaded.
    $this->from('/login')->post('/reset-password', [
        'email' => $user->email,
        'password' => 'short',
        'password_confirmation' => 'short',
    ])->assertRedirect('/reset-password')->assertSessionHasErrors('password');

    $this->assertGuest();
    expect(Hash::check('old-password-1234', $user->fresh()->password))->toBeTrue()
        ->and(session()->has('password_reset'))->toBeTrue();
});

it('gives the reset link its own session so a copied cookie cannot use it', function () {
    $user = User::factory()->create(['password' => 'old-password-1234']);
    $token = Password::createToken($user);

    $this->get('/login')->assertOk();
    $copied = session()->getId();
    $copiedCsrf = csrf_token();

    $this->withCookie(session()->getName(), $copied)
        ->get('/reset-password/'.$token.'?email='.urlencode($user->email))
        ->assertRedirect('/reset-password');

    $issued = session()->getId();
    expect($issued)->not->toBe($copied)
        ->and(csrf_token())->not->toBe($copiedCsrf)
        ->and(session('password_reset.email'))->toBe($user->email)
        ->and(session()->getHandler()->read($copied))->toBe('');

    // The test client keeps the live session in memory. Drop it so the next
    // request loads only the cookie it is given.
    session()->flush();

    $this->withCookie(session()->getName(), $copied)->post('/reset-password', [
        'email' => $user->email,
        'password' => 'new-password-1234',
        'password_confirmation' => 'new-password-1234',
        '_token' => $copiedCsrf,
    ])->assertRedirect('/forgot-password');

    expect(Hash::check('old-password-1234', $user->fresh()->password))->toBeTrue();

    session()->flush();
    $this->withCookie(session()->getName(), $issued)->post('/reset-password', [
        'email' => $user->email,
        'password' => 'new-password-1234',
        'password_confirmation' => 'new-password-1234',
    ])->assertRedirect('/');

    expect(Hash::check('new-password-1234', $user->fresh()->password))->toBeTrue();
});

it('clears a pending reset when a later link is rejected', function () {
    $first = User::factory()->create(['password' => 'old-password-1234']);
    $second = User::factory()->create();
    openResetLink($first, Password::createToken($first));

    $this->get('/reset-password/not-the-token?email='.urlencode($second->email))
        ->assertRedirect('/forgot-password')
        ->assertSessionHasErrors('email');

    expect(session()->has('password_reset'))->toBeFalse();
    $this->get('/reset-password')->assertRedirect('/forgot-password');
    $this->post('/reset-password', [
        'email' => $first->email,
        'password' => 'new-password-1234',
        'password_confirmation' => 'new-password-1234',
    ])->assertRedirect('/forgot-password');

    expect(Hash::check('old-password-1234', $first->fresh()->password))->toBeTrue();
});

it('rejects a form that was opened for a different reset link', function () {
    $first = User::factory()->create(['password' => 'old-password-1234']);
    $second = User::factory()->create(['password' => 'old-password-1234']);
    openResetLink($first, Password::createToken($first));
    // A second link opened in another tab replaces the pending reset.
    openResetLink($second, Password::createToken($second));

    // The first tab's form still names the first account.
    $this->post('/reset-password', [
        'email' => $first->email,
        'password' => 'new-password-1234',
        'password_confirmation' => 'new-password-1234',
    ])->assertRedirect('/reset-password')->assertSessionHasErrors('email');

    $this->assertGuest();
    expect(Hash::check('old-password-1234', $first->fresh()->password))->toBeTrue()
        ->and(Hash::check('old-password-1234', $second->fresh()->password))->toBeTrue();
});

it('keeps analytics off error pages served at the emailed link', function () {
    config([
        'site.analytics.ga_measurement_id' => 'G-TEST1234',
        'site.analytics.gtm_container_id' => 'GTM-TEST123',
        'services.cookieyes.script_id' => 'test-cookieyes-id',
    ]);
    Password::shouldReceive('getUser')->andThrow(new RuntimeException('lookup failed'));

    // The page's own canonical tag repeats its address; what matters is that no
    // Google tag or CookieYes script loads there and no referrer leaves it.
    $this->get('/reset-password/some-token?email=a%40example.test')
        ->assertStatus(500)
        ->assertDontSee('googletagmanager.com', escape: false)
        ->assertDontSee('cdn-cookieyes.com', escape: false)
        ->assertDontSee('test-cookieyes-id', escape: false)
        ->assertDontSee('ga-page-location', escape: false)
        ->assertDontSee('a@example.test')
        ->assertDontSee('a%40example.test', escape: false)
        ->assertHeader('Referrer-Policy', 'no-referrer');
});

it('keeps analytics and cookie consent off a throttled emailed link', function () {
    config([
        'site.analytics.ga_measurement_id' => 'G-TEST1234',
        'site.analytics.gtm_container_id' => 'GTM-TEST123',
        'services.cookieyes.script_id' => 'test-cookieyes-id',
    ]);
    $user = User::factory()->create();

    $this->get('/forgot-password')->assertOk()
        ->assertSee('cdn-cookieyes.com/client_data/test-cookieyes-id/script.js', false);

    foreach (range(1, 10) as $ignored) {
        $this->get('/reset-password/not-the-token?email='.urlencode($user->email))->assertRedirect('/forgot-password');
    }

    $this->get('/reset-password/not-the-token?email='.urlencode($user->email))
        ->assertTooManyRequests()
        ->assertDontSee('cdn-cookieyes.com', escape: false)
        ->assertDontSee('test-cookieyes-id', escape: false)
        ->assertDontSee('googletagmanager.com', escape: false);
});

it('rate limits the emailed link and counts each reset step on its own', function () {
    Notification::fake();
    $user = User::factory()->create();

    foreach (range(1, 5) as $ignored) {
        $this->post('/forgot-password', ['email' => 'nobody@example.test'])->assertRedirect('/forgot-password');
    }
    $this->post('/forgot-password', ['email' => 'nobody@example.test'])->assertTooManyRequests();

    // Using up the request form's allowance leaves the link and the new-password form alone.
    openResetLink($user, Password::createToken($user));
    $this->post('/reset-password', ['email' => $user->email, 'password' => 'short', 'password_confirmation' => 'short'])
        ->assertRedirect('/reset-password');

    foreach (range(2, 10) as $ignored) {
        $this->get('/reset-password/not-the-token?email='.urlencode($user->email))->assertRedirect('/forgot-password');
    }
    $this->get('/reset-password/not-the-token?email='.urlencode($user->email))->assertTooManyRequests();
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
