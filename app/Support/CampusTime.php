<?php

namespace App\Support;

use Carbon\Carbon;

final class CampusTime
{
    // Existing timestamps are stored in UTC. The UI uses local campus dates.
    public const ZONE = 'Asia/Makassar';

    public static function day(?string $value): ?Carbon
    {
        if (! $value || ! preg_match('/^([0-9]{4})-([0-9]{2})-([0-9]{2})$/D', $value, $m)
            || ! checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return null;
        }

        return Carbon::parse($value, self::ZONE)->startOfDay();
    }

    /** @return array{Carbon, Carbon} Local boundaries in chronological order. */
    public static function range(?string $from, ?string $to): array
    {
        $today = Carbon::now(self::ZONE)->startOfDay();
        $start = self::day($from) ?? $today->copy()->subDays(30);
        $end = self::day($to) ?? $today;
        if ($start->greaterThan($end)) {
            [$start, $end] = [$end, $start];
        }

        return [$start, $end->endOfDay()];
    }
}
