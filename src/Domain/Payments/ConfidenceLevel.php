<?php

declare(strict_types=1);

namespace App\Domain\Payments;

/**
 * How sure the allocation engine is about a proposed split of a bank transfer.
 *
 * Only High is applied automatically. Everything else goes to the review queue,
 * because a wrong automatic allocation is worse than one more case for a human.
 */
enum ConfidenceLevel: string
{
    case High = 'high';
    case Medium = 'medium';
    case Low = 'low';

    /** At or above this percentage a proposal is applied without review. */
    public const AUTO_APPLY_FROM = 90;

    private const MEDIUM_FROM = 60;

    public static function fromPercent(int $percent): self
    {
        return match (true) {
            $percent >= self::AUTO_APPLY_FROM => self::High,
            $percent >= self::MEDIUM_FROM => self::Medium,
            default => self::Low,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::High => 'wysoka',
            self::Medium => 'średnia',
            self::Low => 'niska',
        };
    }
}
