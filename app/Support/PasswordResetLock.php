<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Contracts\Cache\Lock;
use Illuminate\Support\Facades\Cache;

/** One password-reset operation per account, across issuing a link and using it. */
final class PasswordResetLock
{
    public static function forEmail(string $email): Lock
    {
        return Cache::lock('password-reset:'.hash('sha256', strtolower($email)), 120);
    }
}
