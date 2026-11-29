<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Billing;

use App\Domain\Billing\Money;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MoneyTest extends TestCase
{
    /** @return iterable<string, array{string, int}> */
    public static function validAmounts(): iterable
    {
        yield 'decimal comma' => ['123,45', 12345];
        yield 'decimal point' => ['123.45', 12345];
        yield 'one decimal digit' => ['80,5', 8050];
        yield 'whole złoty' => ['80', 8000];
        yield 'thousands with a space' => ['1 234,50', 123450];
        yield 'non-breaking space' => ["1\u{00A0}234,50", 123450];
        yield 'currency suffix' => ['80,00 zł', 8000];
        yield 'negative' => ['-15,99', -1599];
        yield 'zero' => ['0,00', 0];
    }

    #[DataProvider('validAmounts')]
    public function testParsesBankAmounts(string $text, int $expectedCents): void
    {
        self::assertSame($expectedCents, Money::parse($text)->cents);
    }

    /** @return iterable<string, array{string}> */
    public static function invalidAmounts(): iterable
    {
        yield 'empty' => [''];
        yield 'letters' => ['abc'];
        yield 'three decimals' => ['1,234'];
        yield 'two separators' => ['1.234,50'];
        yield 'only a sign' => ['-'];
    }

    #[DataProvider('invalidAmounts')]
    public function testRejectsTextThatIsNotAnAmount(string $text): void
    {
        $this->expectException(InvalidArgumentException::class);

        Money::parse($text);
    }

    public function testFloatTrapDoesNotHappen(): void
    {
        // 0.1 + 0.2 !== 0.3 with floats; in grosze it is exact.
        self::assertTrue(Money::parse('0,10')->add(Money::parse('0,20'))->equals(Money::parse('0,30')));
    }

    public function testArithmeticReturnsNewObjects(): void
    {
        $price = Money::ofCents(8000);

        self::assertSame(24000, $price->multiply(3)->cents);
        self::assertSame(5000, $price->subtract(Money::ofCents(3000))->cents);
        self::assertSame(8000, $price->cents, 'the original amount is unchanged');
    }

    public function testPercentRoundsHalfUpToTheNearestGrosz(): void
    {
        self::assertSame(18, Money::ofCents(123)->percent(15)->cents);   // 18.45 → 18
        self::assertSame(1, Money::ofCents(5)->percent(10)->cents);      // 0.5 → 1
        self::assertSame(-18, Money::ofCents(-123)->percent(15)->cents); // symmetric for negatives
    }

    public function testNegativePercentIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Money::ofCents(100)->percent(-5);
    }

    public function testSumAndComparisons(): void
    {
        $total = Money::sum([Money::ofCents(100), Money::ofCents(250), Money::ofCents(-50)]);

        self::assertSame(300, $total->cents);
        self::assertTrue($total->greaterThan(Money::zero()));
        self::assertFalse(Money::zero()->isNegative());
        self::assertTrue(Money::sum([])->isZero());
    }
}
