<?php

declare(strict_types=1);

namespace App\Service;

use App\Domain\Payments\ConfidenceLevel;
use DateTimeImmutable;

/**
 * The review queue: bank transfers the allocation engine could not apply on its own.
 *
 * Sample data until the CSV import and the allocator exist. The transfers use the
 * families from database/seed.sql and show the typical cases: siblings paid in one
 * transfer, a grandparent paying, an amount that matches no combination of charges,
 * and a company payer recognised only by name. All amounts are integer cents.
 */
final class PaymentReviewService
{
    /**
     * @return list<array{
     *     id: int, payer: string, account: string, bookedAt: DateTimeImmutable, amountCents: int,
     *     title: string, confidence: int, level: ConfidenceLevel, rule: string, note: string|null,
     *     allocations: list<array{student: string, group: string, charge: string, amountCents: int}>,
     *     unallocatedCents: int
     * }>
     */
    public function pending(DateTimeImmutable $today, ?ConfidenceLevel $level = null): array
    {
        $items = array_map($this->withDerivedFields(...), $this->sampleTransfers($today));

        return array_values(array_filter(
            $items,
            static fn (array $item): bool => $level === null || $item['level'] === $level,
        ));
    }

    /** @return array{totalCents: int, medium: int, low: int, confirmedToday: int} */
    public function summary(DateTimeImmutable $today): array
    {
        $items = $this->pending($today);
        $count = static fn (ConfidenceLevel $level): int => count(array_filter(
            $items,
            static fn (array $item): bool => $item['level'] === $level,
        ));

        return [
            'totalCents' => array_sum(array_column($items, 'amountCents')),
            'medium' => $count(ConfidenceLevel::Medium),
            'low' => $count(ConfidenceLevel::Low),
            'confirmedToday' => 1,
        ];
    }

    /** Level and the not-yet-allocated rest are computed, never typed in by hand. */
    private function withDerivedFields(array $item): array
    {
        $allocated = array_sum(array_column($item['allocations'], 'amountCents'));

        return [
            ...$item,
            'level' => ConfidenceLevel::fromPercent($item['confidence']),
            'unallocatedCents' => $item['amountCents'] - $allocated,
        ];
    }

    private function sampleTransfers(DateTimeImmutable $today): array
    {
        $yesterday = $today->modify('-1 day');

        return [
            [
                'id' => 1,
                'payer' => 'Ewa Testowa',
                'account' => 'PL•• •••• 0011',
                'bookedAt' => $yesterday->setTime(9, 14),
                'amountCents' => 70000,
                'title' => 'Opłata listopad Kasia i Tomek angielski',
                'confidence' => 84,
                'rule' => 'Znany rachunek + imiona dzieci w tytule',
                'note' => 'Kwota pasuje do dwóch kombinacji opłat, dlatego przelew czeka na potwierdzenie.',
                'allocations' => [
                    ['student' => 'Kasia Testowa', 'group' => 'Angielski A1 – dzieci', 'charge' => 'Czesne listopad', 'amountCents' => 35000],
                    ['student' => 'Tomek Testowy', 'group' => 'Angielski A1 – dzieci', 'charge' => 'Czesne listopad', 'amountCents' => 35000],
                ],
            ],
            [
                'id' => 2,
                'payer' => 'Halina Przykładowa',
                'account' => 'PL•• •••• 0023',
                'bookedAt' => $yesterday->setTime(17, 40),
                'amountCents' => 35000,
                'title' => 'za wnuczkę Zosię',
                'confidence' => 78,
                'rule' => 'Znany rachunek płatnika (babcia)',
                'note' => 'Płatnik nie jest rodzicem, ale jest przypisany do profilu rozliczeniowego rodziny.',
                'allocations' => [
                    ['student' => 'Zosia Przykładowa', 'group' => 'Angielski B1 – młodzież', 'charge' => 'Czesne listopad', 'amountCents' => 35000],
                ],
            ],
            [
                'id' => 3,
                'payer' => 'Agnieszka Fikcyjna',
                'account' => 'PL•• •••• 0031',
                'bookedAt' => $today->setTime(8, 5),
                'amountCents' => 50000,
                'title' => 'czesne',
                'confidence' => 45,
                'rule' => 'Najstarsze opłaty najpierw (częściowo)',
                'note' => 'Kwota nie pasuje do żadnej kombinacji otwartych opłat. Reszta trafi na nadpłatę rodziny.',
                'allocations' => [
                    ['student' => 'Ola Fikcyjna', 'group' => 'Angielski A1 – dzieci', 'charge' => 'Czesne październik', 'amountCents' => 35000],
                    ['student' => 'Agnieszka Fikcyjna', 'group' => 'Niemiecki A2 – dorośli', 'charge' => 'Czesne listopad (część)', 'amountCents' => 10000],
                ],
            ],
            [
                'id' => 4,
                'payer' => 'Firma Testowa Sp. z o.o.',
                'account' => 'PL•• •••• 0099',
                'bookedAt' => $today->setTime(7, 12),
                'amountCents' => 40000,
                'title' => 'Faktura szkolenie językowe pracownika',
                'confidence' => 42,
                'rule' => 'Podobieństwo nazwy płatnika',
                'note' => 'Nieznany rachunek. Nazwa przypomina profil rozliczeniowy Bartka Firmowego — sprawdź przed zatwierdzeniem.',
                'allocations' => [
                    ['student' => 'Bartek Firmowy', 'group' => 'Hiszpański A1 – dorośli', 'charge' => 'Czesne listopad', 'amountCents' => 40000],
                ],
            ],
        ];
    }
}
