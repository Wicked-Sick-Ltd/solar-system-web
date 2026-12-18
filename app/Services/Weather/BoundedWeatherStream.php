<?php

declare(strict_types=1);

namespace App\Services\Weather;

use GuzzleHttp\Psr7\Stream;
use RuntimeException;

/** Bounds decoded response bytes, including compressed HTTP responses. */
final class BoundedWeatherStream extends Stream
{
    public const int MAX_BYTES = 65536;

    private int $written = 0;

    public function __construct()
    {
        $resource = fopen('php://temp', 'w+');
        throw_if($resource === false, RuntimeException::class, 'Forecast response storage is unavailable.');
        parent::__construct($resource);
    }

    public function write(string $string): int
    {
        throw_if(strlen($string) > self::MAX_BYTES - $this->written, RuntimeException::class, 'Forecast response exceeded its size limit.');
        $count = parent::write($string);
        $this->written += $count;

        return $count;
    }
}
