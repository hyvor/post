<?php

namespace App\Service\Issue;

/**
 * Sending durations are stored as ISO 8601 durations (e.g. PT30M, PT6H, P1D).
 * null means "as fast as possible".
 */
final class SendingDuration
{
    public const array ALLOWED = [
        'PT15M',
        'PT30M',
        'PT1H',
        'PT3H',
        'PT6H',
        'PT12H',
        'P1D',
        'P2D',
        'P3D',
    ];

    public static function isValid(string $duration): bool
    {
        return in_array($duration, self::ALLOWED, true);
    }

    public static function toSeconds(string $duration): int
    {
        $interval = new \DateInterval($duration);

        return $interval->d * 86400 + $interval->h * 3600 + $interval->i * 60 + $interval->s;
    }
}
