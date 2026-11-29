<?php

declare(strict_types=1);

namespace App\Domain\Billing;

use InvalidArgumentException;

/**
 * An amount of złoty kept as whole grosze (integer cents), never as a float:
 * 0.1 + 0.2 is not exactly 0.3 in floating point, but 10 + 20 is always 30.
 * Immutable: every operation returns a new object.
 */
final class Money
{
    private function __construct(public readonly int $cents)
    {
    }

    public static function ofCents(int $cents): self
    {
        return new self($cents);
    }

    public static function zero(): self
    {
        return new self(0);
    }

    /**
     * Reads "1 234,50", "1234.5", "-80" or "80 zł" (bank exports use a decimal comma
     * and spaces between thousands). Parsed as text, so no float rounding is involved.
     *
     * @throws InvalidArgumentException for anything that is not an amount
     */
    public static function parse(string $amount): self
    {
        $clean = str_replace([' ', "\u{00A0}", 'zł', 'PLN'], '', trim($amount));
        $clean = str_replace(',', '.', $clean);

        if (preg_match('/^(-?)(\d+)(?:\.(\d{1,2}))?$/', $clean, $parts) !== 1) {
            throw new InvalidArgumentException("Not an amount: \"{$amount}\".");
        }

        $cents = (int) $parts[2] * 100 + (int) str_pad($parts[3] ?? '', 2, '0');

        return new self($parts[1] === '-' ? -$cents : $cents);
    }

    public function add(self $other): self
    {
        return new self($this->cents + $other->cents);
    }

    public function subtract(self $other): self
    {
        return new self($this->cents - $other->cents);
    }

    public function multiply(int $times): self
    {
        return new self($this->cents * $times);
    }

    /**
     * A percentage of the amount, rounded to the nearest grosz (half up).
     * Done in integers: 15% of 123 grosze = (123 * 15 + 50) intdiv 100 = 18.
     */
    public function percent(int $percent): self
    {
        if ($percent < 0) {
            throw new InvalidArgumentException('Percent cannot be negative.');
        }

        $sign = $this->cents < 0 ? -1 : 1;

        return new self($sign * intdiv(abs($this->cents) * $percent + 50, 100));
    }

    public function isZero(): bool
    {
        return $this->cents === 0;
    }

    public function isNegative(): bool
    {
        return $this->cents < 0;
    }

    public function equals(self $other): bool
    {
        return $this->cents === $other->cents;
    }

    public function greaterThan(self $other): bool
    {
        return $this->cents > $other->cents;
    }

    /** @param list<self> $amounts */
    public static function sum(array $amounts): self
    {
        return new self(array_sum(array_map(static fn (self $money): int => $money->cents, $amounts)));
    }
}
