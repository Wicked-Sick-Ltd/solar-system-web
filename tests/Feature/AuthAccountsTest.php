<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(fn () => fakeSolar());

it('renders auth pages', function () {
    $this->get('/login')->assertOk()->assertSee('Sign in');
    $this->get('/register')->assertOk()->assertSee('Create account');
});

it('registers a user and signs them in', function () {
    $this->withSession(['_token' => 'before-registration']);
    $sessionId = session()->getId();

    $this->post('/register', [
        'name' => 'Ada Lovelace',
        'email' => 'ada@example.com',
        'password' => 'password1234',
        'password_confirmation' => 'password1234',
    ])->assertRedirect('/');

    $this->assertAuthenticated();
    expect(session()->getId())->not->toBe($sessionId);
    expect(session()->token())->not->toBe('before-registration');
    $this->assertDatabaseHas('users', ['email' => 'ada@example.com']);
});

// Two copies of one submission (double click, autofill plus Enter) both pass any
// "is this email free?" check; the second then meets the row the first created.
it('signs in a repeated registration instead of failing on the duplicate email', function () {
    $user = User::factory()->create(['email' => 'ada@example.com', 'password' => 'password1234']);

    $this->post('/register', [
        'name' => 'Ada Lovelace',
        'email' => 'ada@example.com',
        'password' => 'password1234',
        'password_confirmation' => 'password1234',
    ])->assertRedirect('/');

    $this->assertAuthenticatedAs($user);
    $this->assertDatabaseCount('users', 1);
});

it('rejects registration for a taken email with a different password', function () {
    User::factory()->create(['email' => 'ada@example.com', 'password' => 'password1234']);

    $this->from('/register')->post('/register', [
        'name' => 'Not Ada',
        'email' => 'ada@example.com',
        'password' => 'another-password',
        'password_confirmation' => 'another-password',
    ])->assertRedirect('/register')->assertSessionHasErrors(['email' => 'The email has already been taken.']);

    $this->assertGuest();
    $this->assertDatabaseCount('users', 1);
});

it('signs in and signs out an existing user', function () {
    $user = User::factory()->create(['password' => 'password1234']);

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'password1234',
    ])->assertRedirect('/');

    $this->assertAuthenticatedAs($user);

    $this->post('/logout')->assertRedirect('/');

    $this->assertGuest();
});

it('requires auth to access alerts index', function () {
    $this->get('/alerts')->assertRedirect('/login');

    $this->actingAs(User::factory()->create())
        ->get('/alerts')
        ->assertOk()
        ->assertSee('Your visibility alerts');
});
