<?php

namespace Tests\Unit;

use App\Support\EventOccurrences;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\TestCase;

class EventOccurrencesTest extends TestCase
{
    private function dates(array $nights): array
    {
        return array_map(fn ($d) => $d->format('D Y-m-d H:i'), $nights);
    }

    public function test_a_one_off_event_appears_only_while_it_is_still_to_come(): void
    {
        $start = Carbon::parse('2026-12-11 20:00');

        $this->assertSame(['Fri 2026-12-11 20:00'], $this->dates(EventOccurrences::between($start, 'none', Carbon::parse('2026-12-04 09:00'), 5)));
        $this->assertSame([], EventOccurrences::between($start, 'none', Carbon::parse('2026-12-12 09:00'), 5));
    }

    public function test_a_third_thursday_quiz_stays_on_the_third_thursday(): void
    {
        $nights = EventOccurrences::between(Carbon::parse('2026-12-17 19:30'), 'monthly_same_weekday', Carbon::parse('2026-12-04'), 4);

        $this->assertSame([
            'Thu 2026-12-17 19:30',
            'Thu 2027-01-21 19:30',
            'Thu 2027-02-18 19:30',
            'Thu 2027-03-18 19:30',
        ], $this->dates($nights));
    }

    public function test_a_first_sunday_session_stays_on_the_first_sunday(): void
    {
        $nights = EventOccurrences::between(Carbon::parse('2027-01-03 16:00'), 'monthly_same_weekday', Carbon::parse('2026-12-04'), 3);

        $this->assertSame(['Sun 2027-01-03 16:00', 'Sun 2027-02-07 16:00', 'Sun 2027-03-07 16:00'], $this->dates($nights));
    }

    public function test_nights_before_the_start_and_skipped_nights_are_left_out(): void
    {
        $nights = EventOccurrences::between(
            Carbon::parse('2026-12-17 19:30'),
            'monthly_same_weekday',
            Carbon::parse('2026-01-01'),
            3,
            null,
            ['2027-01-21'],
        );

        $this->assertSame(['Thu 2026-12-17 19:30', 'Thu 2027-02-18 19:30', 'Thu 2027-03-18 19:30'], $this->dates($nights));
    }

    public function test_repeat_until_stops_the_series(): void
    {
        $nights = EventOccurrences::between(
            Carbon::parse('2026-12-17 19:30'),
            'monthly_same_weekday',
            Carbon::parse('2026-12-01'),
            10,
            Carbon::parse('2027-02-01'),
        );

        $this->assertSame(['Thu 2026-12-17 19:30', 'Thu 2027-01-21 19:30'], $this->dates($nights));
    }

    public function test_a_fifth_weekday_is_skipped_in_months_without_one(): void
    {
        // 2026-12-31 is the fifth Thursday of December; January to March 2027 have no fifth Thursday.
        $nights = EventOccurrences::between(Carbon::parse('2026-12-31 19:00'), 'monthly_same_weekday', Carbon::parse('2026-12-01'), 2);

        $this->assertSame(['Thu 2026-12-31 19:00', 'Thu 2027-04-29 19:00'], $this->dates($nights));
    }
}
