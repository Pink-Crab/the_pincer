<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Works out when an event happens: once, or monthly on the same weekday
 * position as its start date (the third Thursday stays the third Thursday).
 */
class EventOccurrences
{
    public const REPEAT_NONE = 'none';

    public const REPEAT_MONTHLY = 'monthly_same_weekday';

    private const MAX_MONTHS = 36;

    /**
     * @param  array<int, string>  $skipDates  Y-m-d dates when the night does not run
     * @return array<int, Carbon> Occurrences at or after $from, earliest first, at most $limit
     */
    public static function between(
        CarbonInterface $startsAt,
        string $repeats,
        CarbonInterface $from,
        int $limit,
        ?CarbonInterface $until = null,
        array $skipDates = [],
    ): array {
        $start = Carbon::instance($startsAt);

        if ($repeats !== self::REPEAT_MONTHLY) {
            return $start->gte($from) && $limit > 0 ? [$start] : [];
        }

        $nth = intdiv($start->day - 1, 7) + 1;
        $found = [];
        $month = $start->copy()->startOfMonth();

        for ($i = 0; $i < self::MAX_MONTHS && count($found) < $limit; $i++, $month->addMonthNoOverflow()) {
            $candidate = self::nthWeekdayOf($month, $start->dayOfWeek, $nth, $start);

            if (! $candidate || $candidate->lt($start) || $candidate->lt($from)) {
                continue;
            }
            if ($until && $candidate->copy()->startOfDay()->gt(Carbon::instance($until)->startOfDay())) {
                break;
            }
            if (in_array($candidate->format('Y-m-d'), $skipDates, true)) {
                continue;
            }

            $found[] = $candidate;
        }

        return $found;
    }

    private static function nthWeekdayOf(Carbon $month, int $dayOfWeek, int $nth, Carbon $time): ?Carbon
    {
        $first = $month->copy()->startOfMonth();
        $offset = ($dayOfWeek - $first->dayOfWeek + 7) % 7;
        $day = $first->copy()->addDays($offset + ($nth - 1) * 7)
            ->setTime($time->hour, $time->minute);

        return $day->month === $month->month ? $day : null;
    }
}
