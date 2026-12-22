<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Contracts\Cache\Lock;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;

/**
 * One reset at a time for an account. Issuing a link and choosing the new
 * password share it, so a failed send cannot put back a token that was
 * already used.
 */
final class PasswordResetLock
{
    public static function block(string $email, callable $callback): mixed
    {
        return self::lock($email)->block(5, $callback);
    }

    public static function try(string $email, callable $callback): mixed
    {
        $lock = self::lock($email);
        if (! $lock->get()) {
            throw new LockTimeoutException;
        }

        try {
            return $callback();
        } finally {
            $lock->release();
        }
    }

    private static function lock(string $email): Lock
    {
        return Cache::lock('password-reset:'.hash('sha256', strtolower($email)), 120);
    }
}
