<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /** The project doesn't ship Faker, so uniqueness comes from a counter. */
    private static int $sequence = 0;

    /**
     * One hash shared by every factory user, as in Laravel's stock factory.
     * Tests that swap accounts with actingAs() keep one session, and that
     * session remembers the password fingerprint of the account it began with.
     */
    private static ?string $password = null;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $n = ++self::$sequence;

        return [
            'name' => 'Test User '.$n,
            'email' => 'user'.$n.'@example.test',
            'email_verified_at' => now(),
            'password' => self::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }
}
