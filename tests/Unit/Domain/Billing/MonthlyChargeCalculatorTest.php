<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Billing;

use App\Domain\Billing\AttendanceMissingException;
use App\Domain\Billing\BillableLesson;
use App\Domain\Billing\BillingPeriod;
use App\Domain\Billing\ChargeBasis;
use App\Domain\Billing\MonthlyChargeCalculator;
use App\Domain\Billing\Money;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

/**
 * October 2026, a group meeting on Mondays: 5, 12, 19 and 26 October.
 * Price 60 zł per lesson unless a test says otherwise.
 */
final class MonthlyChargeCalculatorTest extends TestCase
{
    private const MONDAYS = ['2026-10-05', '2026-10-12', '2026-10-19', '2026-10-26'];

    private MonthlyChargeCalculator $calculator;
    private BillingPeriod $october;

    protected function setUp(): void
    {
        $this->calculator = new MonthlyChargeCalculator();
        $this->october = BillingPeriod::fromString('2026-10');
    }

    public function testFullMonthAllPresent(): void
    {
        $charge = $this->calculator->calculate($this->basis(), $this->october);

        self::assertNotNull($charge);
        self::assertSame(4, $charge->lessonsBilled);
        self::assertSame(24000, $charge->amount->cents);
        self::assertSame(0, $charge->discount->cents);
        self::assertSame('2026-11-10', $charge->dueDate->format('Y-m-d'));
    }

    public function testExcusedAbsenceIsFreeButUnexcusedIsPaid(): void
    {
        // false = excused absence (not billable); true covers present, late and unexcused absence.
        $charge = $this->calculator->calculate($this->basis(statuses: [true, false, true, true]), $this->october);

        self::assertSame(3, $charge?->lessonsBilled);
        self::assertSame(18000, $charge?->amount->cents);
    }

    public function testLateJoinerPaysOnlyFromTheEnrolmentDay(): void
    {
        // Joined on Tuesday 13th: the lessons on the 5th and 12th are not theirs. They have no
        // attendance for those days (they were not on the list), which must not block billing.
        $charge = $this->calculator->calculate(
            $this->basis(statuses: [null, null, true, true], enrolledOn: '2026-10-13'),
            $this->october,
        );

        self::assertSame(2, $charge?->lessonsBilled);
        self::assertSame(12000, $charge?->amount->cents);
    }

    public function testJoiningOnALessonDayIncludesThatLesson(): void
    {
        $charge = $this->calculator->calculate(
            $this->basis(statuses: [null, true, true, true], enrolledOn: '2026-10-12'),
            $this->october,
        );

        self::assertSame(3, $charge?->lessonsBilled);
    }

    public function testLeaverPaysUntilTheLastDayIncluded(): void
    {
        $charge = $this->calculator->calculate(
            $this->basis(statuses: [true, true, null, null], leftOn: '2026-10-12'),
            $this->october,
        );

        self::assertSame(2, $charge?->lessonsBilled);
    }

    public function testLessonsOutsideTheMonthAreIgnored(): void
    {
        $basis = $this->basis(extraLessons: [
            new BillableLesson(new DateTimeImmutable('2026-09-28'), true),
            new BillableLesson(new DateTimeImmutable('2026-11-02'), null),
        ]);

        self::assertSame(4, $this->calculator->calculate($basis, $this->october)?->lessonsBilled);
    }

    public function testFamilyDiscountIsTakenFromTheTotal(): void
    {
        // 4 × 60 zł = 240 zł, 10% = 24 zł.
        $charge = $this->calculator->calculate($this->basis(discountPercent: 10), $this->october);

        self::assertSame(2400, $charge?->discount->cents);
        self::assertSame(21600, $charge?->amount->cents);
    }

    public function testDiscountIsRoundedToTheNearestGrosz(): void
    {
        // 3 × 33,33 zł = 99,99 zł; 15% = 14,9985 zł → 15,00 zł.
        $charge = $this->calculator->calculate(
            $this->basis(statuses: [true, true, true, false], price: 3333, discountPercent: 15),
            $this->october,
        );

        self::assertSame(1500, $charge?->discount->cents);
        self::assertSame(8499, $charge?->amount->cents);
    }

    public function testMissingAttendanceBlocksTheMonth(): void
    {
        try {
            $this->calculator->calculate($this->basis(statuses: [true, null, true, null]), $this->october);
            self::fail('Expected AttendanceMissingException');
        } catch (AttendanceMissingException $exception) {
            self::assertSame(2, $exception->unmarkedLessons);
        }
    }

    public function testNoChargeWhenNothingIsBillable(): void
    {
        self::assertNull($this->calculator->calculate($this->basis(statuses: [false, false, false, false]), $this->october));
    }

    public function testNoChargeWhenEnrolledAfterTheLastLesson(): void
    {
        self::assertNull($this->calculator->calculate(
            $this->basis(statuses: [null, null, null, null], enrolledOn: '2026-10-27'),
            $this->october,
        ));
    }

    public function testNoZeroChargeWithAFullDiscount(): void
    {
        self::assertNull($this->calculator->calculate($this->basis(discountPercent: 100), $this->october));
    }

    /**
     * @param list<bool|null> $statuses one per Monday: true billable, false free, null not marked
     * @param list<BillableLesson> $extraLessons
     */
    private function basis(
        array $statuses = [true, true, true, true],
        string $enrolledOn = '2026-09-01',
        ?string $leftOn = null,
        int $price = 6000,
        int $discountPercent = 0,
        array $extraLessons = [],
    ): ChargeBasis {
        $lessons = array_map(
            static fn (string $day, ?bool $billable): BillableLesson => new BillableLesson(new DateTimeImmutable($day . ' 16:00'), $billable),
            self::MONDAYS,
            $statuses,
        );

        return new ChargeBasis(
            studentId: 1,
            studentName: 'Kasia Testowa',
            groupId: 1,
            groupName: 'Angielski A1',
            billingProfileId: 1,
            enrolledOn: new DateTimeImmutable($enrolledOn),
            leftOn: $leftOn === null ? null : new DateTimeImmutable($leftOn),
            unitPrice: Money::ofCents($price),
            discountPercent: $discountPercent,
            lessons: [...$extraLessons, ...$lessons],
        );
    }
}
