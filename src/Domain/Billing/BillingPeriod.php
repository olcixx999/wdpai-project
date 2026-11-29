<?php

declare(strict_types=1);

namespace App\Domain\Billing;

use DateTimeImmutable;
use InvalidArgumentException;

/** One calendar month that is billed, e.g. October 2026. Always starts on the 1st. */
final class BillingPeriod
{
    /** Charges are due on this day of the month after the billed one. */
    public const DUE_DAY = 10;

    private function __construct(public readonly DateTimeImmutable $firstDay)
    {
    }

    /** @throws InvalidArgumentException unless the text is "YYYY-MM" */
    public static function fromString(string $yearMonth): self
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m', $yearMonth);

        if ($date === false || $date->format('Y-m') !== $yearMonth) {
            throw new InvalidArgumentException("Not a month: \"{$yearMonth}\".");
        }

        return new self($date);
    }

    public static function containing(DateTimeImmutable $day): self
    {
        return new self($day->modify('first day of this month')->setTime(0, 0));
    }

    public function lastDay(): DateTimeImmutable
    {
        return $this->firstDay->modify('last day of this month');
    }

    public function next(): self
    {
        return new self($this->firstDay->modify('+1 month'));
    }

    public function previous(): self
    {
        return new self($this->firstDay->modify('-1 month'));
    }

    public function contains(DateTimeImmutable $day): bool
    {
        $date = $day->format('Y-m-d');

        return $date >= $this->firstDay->format('Y-m-d') && $date <= $this->lastDay()->format('Y-m-d');
    }

    /** A month can be billed only when it is over: before that, its lessons are not all held. */
    public function isOver(DateTimeImmutable $today): bool
    {
        return $today->format('Y-m-d') > $this->lastDay()->format('Y-m-d');
    }

    public function dueDate(): DateTimeImmutable
    {
        return $this->next()->firstDay->modify('+' . (self::DUE_DAY - 1) . ' days');
    }

    /** "2026-10", used in URLs and forms. */
    public function key(): string
    {
        return $this->firstDay->format('Y-m');
    }
}
