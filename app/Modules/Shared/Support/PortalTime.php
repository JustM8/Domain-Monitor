<?php

namespace App\Modules\Shared\Support;

use Carbon\CarbonImmutable;
use DateTimeInterface;

final class PortalTime
{
    public const ZONE = 'Europe/Kyiv';

    /** Stored naive timestamps are UTC; convert a copy so model dates remain UTC. */
    public static function display(DateTimeInterface|string|null $value, string $format = 'd.m.Y H:i', string $empty = '—'): string
    {
        if ($value === null || $value === '') {
            return $empty;
        }

        $time = $value instanceof DateTimeInterface
            ? CarbonImmutable::instance($value)
            : CarbonImmutable::parse($value, 'UTC');

        return $time->setTimezone(self::ZONE)->format($format);
    }

    public static function now(): CarbonImmutable
    {
        return CarbonImmutable::now(self::ZONE);
    }
}
