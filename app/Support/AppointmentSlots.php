<?php

namespace App\Support;

use App\Models\Profile;
use App\Models\ProfileHour;
use Carbon\CarbonImmutable;

/**
 * When a card owner can be booked.
 *
 * Availability is read from the opening hours already on the profile rather
 * than a separate calendar: the hours are what the owner published, so a slot
 * offered here is one they said they would be there for.
 */
final class AppointmentSlots
{
    /**
     * How long one appointment runs, in minutes.
     */
    public const LENGTH = 30;

    public function __construct(private readonly Profile $profile) {}

    /**
     * The time on the owner's clock: slots are their wall-clock times, so
     * "already gone" is judged where they are, not where the server is.
     */
    public function now(): CarbonImmutable
    {
        return $this->profile->localNow();
    }

    /**
     * The owner's today.
     */
    public function today(): CarbonImmutable
    {
        return $this->now()->startOfDay();
    }

    /**
     * The weeks of a month, padded out to whole Sunday-to-Saturday rows.
     *
     * @return array<int, array{date: string, day: int, inMonth: bool, isToday: bool, available: bool}>
     */
    public function month(CarbonImmutable $month): array
    {
        $start = $month->startOfMonth()->startOfWeek(CarbonImmutable::SUNDAY);
        $end = $month->endOfMonth()->endOfWeek(CarbonImmutable::SATURDAY);

        $booked = $this->bookedBetween($start, $end->endOfDay());
        $today = $this->today();

        $days = [];

        for ($date = $start; $date <= $end; $date = $date->addDay()) {
            $days[] = [
                'date' => $date->toDateString(),
                'day' => $date->day,
                'inMonth' => $date->month === $month->month,
                'isToday' => $date->isSameDay($today),
                'available' => $date->month === $month->month
                    && $this->hasFreeSlot($date, $booked),
            ];
        }

        return $days;
    }

    /**
     * Every slot on a day, with the ones already gone marked.
     *
     * @return array<int, array{time: string, label: string, available: bool}>
     */
    public function on(CarbonImmutable $date): array
    {
        $booked = $this->bookedBetween($date->startOfDay(), $date->endOfDay());

        return array_map(fn (CarbonImmutable $slot): array => [
            'time' => $slot->format('H:i'),
            'label' => $slot->translatedFormat(__('g:i A')),
            'available' => $this->isFree($slot, $booked),
        ], $this->slots($date));
    }

    /**
     * Whether a slot can still be taken.
     *
     * @param  array<int, string>  $booked
     */
    private function isFree(CarbonImmutable $slot, array $booked): bool
    {
        return $slot->greaterThan($this->now())
            && ! in_array($slot->format('Y-m-d H:i'), $booked, true);
    }

    /**
     * Whether a single moment is a slot that can still be taken.
     */
    public function isOpen(CarbonImmutable $moment): bool
    {
        if (! $moment->greaterThan($this->now()) || ! $this->offers($moment)) {
            return false;
        }

        return $this->isFree($moment, $this->bookedBetween(
            $moment->startOfDay(),
            $moment->endOfDay(),
        ));
    }

    /**
     * Whether the given moment is a slot this profile offers at all.
     */
    private function offers(CarbonImmutable $slot): bool
    {
        foreach ($this->slots($slot) as $candidate) {
            if ($candidate->equalTo($slot)) {
                return true;
            }
        }

        return false;
    }

    /**
     * The times this profile opens on a given day.
     *
     * @return array<int, CarbonImmutable>
     */
    private function slots(CarbonImmutable $date): array
    {
        $hour = $this->hoursFor($date);

        if ($hour === null || $hour->is_closed) {
            return [];
        }

        if ($hour->opens_at === null || $hour->closes_at === null) {
            return [];
        }

        $opens = $this->at($date, $hour->opens_at);
        $closes = $this->at($date, $hour->closes_at);

        $slots = [];

        // The last slot has to finish by closing time, so a span ending at
        // 17:00 offers 16:30 and stops there.
        for ($slot = $opens; $slot->addMinutes(self::LENGTH) <= $closes; $slot = $slot->addMinutes(self::LENGTH)) {
            $slots[] = $slot;
        }

        return $slots;
    }

    /**
     * The opening hours row covering a date, if there is one.
     */
    private function hoursFor(CarbonImmutable $date): ?ProfileHour
    {
        // The stored week runs Monday first; Carbon's runs Sunday first.
        $day = ($date->dayOfWeek + 6) % 7;

        return $this->profile->hours->firstWhere('day', $day);
    }

    /**
     * Whether any slot on a day is still open.
     *
     * @param  array<int, string>  $booked
     */
    private function hasFreeSlot(CarbonImmutable $date, array $booked): bool
    {
        foreach ($this->slots($date) as $slot) {
            if ($this->isFree($slot, $booked)) {
                return true;
            }
        }

        return false;
    }

    /**
     * The slots already taken in a span, as "Y-m-d H:i" strings.
     *
     * @return array<int, string>
     */
    private function bookedBetween(CarbonImmutable $from, CarbonImmutable $to): array
    {
        return $this->profile->appointments()
            ->whereBetween('scheduled_at', [$from, $to])
            ->pluck('scheduled_at')
            ->map(fn ($moment): string => CarbonImmutable::parse($moment)->format('Y-m-d H:i'))
            ->values()
            ->all();
    }

    /**
     * Put a stored "H:i:s" time onto a date.
     */
    private function at(CarbonImmutable $date, string $time): CarbonImmutable
    {
        [$hours, $minutes] = explode(':', $time);

        return $date->startOfDay()->setTime((int) $hours, (int) $minutes);
    }
}
