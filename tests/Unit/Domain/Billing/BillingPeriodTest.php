<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Billing;

use App\Domain\Billing\BillingPeriod;
use DateTimeImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class BillingPeriodTest extends TestCase
{
    public function testMonthBoundariesAndDueDate(): void
    {
        $february = BillingPeriod::fromString('2027-02');

        self::assertSame('2027-02-01', $february->firstDay->format('Y-m-d'));
        self::assertSame('2027-02-28', $february->lastDay()->format('Y-m-d'));
        self::assertSame('2027-03-10', $february->dueDate()->format('Y-m-d'));
        self::assertSame('2027-01', $february->previous()->key());
    }

    public function testDecemberRollsOverToNextYear(): void
    {
        $december = BillingPeriod::fromString('2026-12');

        self::assertSame('2027-01', $december->next()->key());
        self::assertSame('2027-01-10', $december->dueDate()->format('Y-m-d'));
    }

    public function testContainsAndIsOver(): void
    {
        $october = BillingPeriod::containing(new DateTimeImmutable('2026-10-17 18:30'));

        self::assertSame('2026-10', $october->key());
        self::assertTrue($october->contains(new DateTimeImmutable('2026-10-31 23:00')));
        self::assertFalse($october->contains(new DateTimeImmutable('2026-11-01 00:00')));
        self::assertFalse($october->isOver(new DateTimeImmutable('2026-10-31')));
        self::assertTrue($october->isOver(new DateTimeImmutable('2026-11-01')));
    }

    /** @return iterable<string, array{string}> */
    public static function invalidMonths(): iterable
    {
        yield 'empty' => [''];
        yield 'month 13' => ['2026-13'];
        yield 'full date' => ['2026-10-01'];
        yield 'no leading zero' => ['2026-1'];
        yield 'words' => ['październik'];
    }

    #[DataProvider('invalidMonths')]
    public function testRejectsInvalidMonth(string $text): void
    {
        $this->expectException(InvalidArgumentException::class);

        BillingPeriod::fromString($text);
    }
}
