<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\People\StudentSummary;
use DateTimeImmutable;

final class PdoStudentRepository extends PdoRepository implements StudentRepositoryInterface
{
    /**
     * One row per student. The lists that belong to a student (active groups, current
     * guardians) are built inside the query with json aggregates, so there is no
     * "1 query per student" problem (N+1).
     */
    private const SEARCH = <<<'SQL'
        SELECT p.id, p.first_name, p.last_name, p.date_of_birth, p.email,
               bp.name AS payer,
               COALESCE((
                   SELECT json_object_agg(g.id, g.name ORDER BY g.name)
                   FROM enrollment e
                   JOIN study_group g ON g.id = e.group_id
                   WHERE e.student_id = s.person_id AND e.left_on IS NULL
               ), '{}') AS groups,
               COALESCE((
                   SELECT json_agg(gp.first_name || ' ' || gp.last_name ORDER BY gp.last_name, gp.first_name)
                   FROM guardianship gs
                   JOIN person gp ON gp.id = gs.guardian_id
                   WHERE gs.student_id = s.person_id AND (gs.valid_to IS NULL OR gs.valid_to >= CURRENT_DATE)
               ), '[]') AS guardians,
               -- Contact: a guardian's phone for children, the student's own phone for adults.
               COALESCE((
                   SELECT gp.phone
                   FROM guardianship gs
                   JOIN person gp ON gp.id = gs.guardian_id
                   WHERE gs.student_id = s.person_id AND gp.phone IS NOT NULL
                     AND (gs.valid_to IS NULL OR gs.valid_to >= CURRENT_DATE)
                   ORDER BY gp.last_name, gp.first_name
                   LIMIT 1
               ), p.phone) AS contact_phone,
               -- Owed for this student: charges (payments are subtracted once allocation exists).
               -COALESCE((SELECT sum(c.amount_cents) FROM charge c WHERE c.student_id = s.person_id), 0) AS balance_cents
        FROM student s
        JOIN person p ON p.id = s.person_id
        JOIN billing_profile bp ON bp.id = s.billing_profile_id
        WHERE (CAST(:group_id AS integer) IS NULL OR EXISTS (
                  SELECT 1 FROM enrollment e
                  WHERE e.student_id = s.person_id AND e.group_id = :group_id AND e.left_on IS NULL))
          AND (p.first_name || ' ' || p.last_name ILIKE :pattern
               OR p.email ILIKE :pattern
               OR EXISTS (
                  SELECT 1 FROM guardianship gs
                  JOIN person gp ON gp.id = gs.guardian_id
                  WHERE gs.student_id = s.person_id
                    AND gp.first_name || ' ' || gp.last_name ILIKE :pattern))
        ORDER BY lower(p.last_name), lower(p.first_name)
        SQL;

    public function search(?string $search = null, ?int $groupId = null): array
    {
        $rows = $this->fetchAll(self::SEARCH, [
            'group_id' => $groupId,
            // An empty search becomes "%%", which matches every name.
            'pattern' => self::containsPattern(trim((string) $search)),
        ]);

        return array_map($this->toSummary(...), $rows);
    }

    public function add(int $personId, int $billingProfileId, DateTimeImmutable $enrolledAt): void
    {
        $this->execute(
            'INSERT INTO student (person_id, billing_profile_id, enrolled_at) VALUES (:person, :profile, :enrolled_at)',
            ['person' => $personId, 'profile' => $billingProfileId, 'enrolled_at' => $enrolledAt->format('Y-m-d')],
        );
    }

    public function addGuardian(int $studentId, int $guardianId, string $relation, DateTimeImmutable $validFrom): void
    {
        $this->execute(
            'INSERT INTO guardianship (guardian_id, student_id, relation, valid_from)
             VALUES (:guardian, :student, :relation, :valid_from)',
            [
                'guardian' => $guardianId,
                'student' => $studentId,
                'relation' => $relation,
                'valid_from' => $validFrom->format('Y-m-d'),
            ],
        );
    }

    /** @param array<string, mixed> $row */
    private function toSummary(array $row): StudentSummary
    {
        return new StudentSummary(
            id: (int) $row['id'],
            firstName: $row['first_name'],
            lastName: $row['last_name'],
            dateOfBirth: $row['date_of_birth'] === null ? null : new DateTimeImmutable($row['date_of_birth']),
            email: $row['email'],
            groups: json_decode($row['groups'], true, flags: JSON_THROW_ON_ERROR),
            guardians: json_decode($row['guardians'], true, flags: JSON_THROW_ON_ERROR),
            contactPhone: $row['contact_phone'],
            payer: $row['payer'],
            balanceCents: (int) $row['balance_cents'],
        );
    }
}
