<?php

declare(strict_types=1);

namespace App\Service;

use App\Domain\Academics\GroupFullException;
use App\Domain\People\DuplicateEmailException;
use App\Domain\People\NewPerson;
use App\Domain\People\StudentRegistration;
use App\Infrastructure\Database;
use App\Repository\AuditLogInterface;
use App\Repository\BillingProfileRepositoryInterface;
use App\Repository\GroupRepositoryInterface;
use App\Repository\PersonRepositoryInterface;
use App\Repository\StudentRepositoryInterface;
use DateTimeImmutable;

/**
 * Registers a new student — the guardian-centric flow from CLAUDE.md:
 *
 *   1. look for the guardian by e-mail; create them only if not found,
 *   2. create the student (a person + the student row),
 *   3. reuse the payer's billing profile (siblings share one) or create it,
 *   4. link guardian ↔ student, 5. enroll the student in the group.
 *
 * All of it runs in ONE transaction: if any step fails, nothing is saved,
 * so there is never a student without a group or a guardian without a child.
 * The group row is locked first, so the free-seat check stays true until COMMIT.
 */
final class StudentRegistrationService
{
    public function __construct(
        private readonly Database $database,
        private readonly PersonRepositoryInterface $people,
        private readonly StudentRepositoryInterface $students,
        private readonly BillingProfileRepositoryInterface $billingProfiles,
        private readonly GroupRepositoryInterface $groups,
        private readonly AuditLogInterface $audit,
    ) {
    }

    /**
     * @throws GroupFullException when the group has no free seat (checked again here, not only in the form)
     * @throws DuplicateEmailException when the student's own e-mail is already taken
     */
    public function register(StudentRegistration $registration, DateTimeImmutable $today, ?int $actorUserId): RegistrationResult
    {
        return $this->database->transaction(function () use ($registration, $today, $actorUserId): RegistrationResult {
            $freeSeats = $this->groups->lockFreeSeats($registration->groupId);

            if ($freeSeats === null || $freeSeats < 1) {
                throw new GroupFullException();
            }

            $student = $registration->student;

            if ($student->email !== null && $this->people->findIdByEmail($student->email) !== null) {
                throw new DuplicateEmailException();
            }

            [$guardianId, $guardianReused] = $this->findOrCreateGuardian($registration->guardian);
            $studentId = $this->people->create($student);

            // The guardian pays for a child; an adult without a guardian pays for themselves.
            $payerId = $guardianId ?? $studentId;
            $billingProfileId = $this->billingProfiles->findIdByPayer($payerId)
                ?? $this->billingProfiles->create(
                    $registration->guardian !== null ? 'Rodzina ' . $registration->guardian->lastName : $student->fullName(),
                    $payerId,
                    $registration->guardian?->email ?? $student->email,
                );

            $this->students->add($studentId, $billingProfileId, $today);

            if ($guardianId !== null) {
                $this->students->addGuardian($studentId, $guardianId, (string) $registration->relation, $today);
            }

            $this->groups->enroll($registration->groupId, $studentId, $today);

            // Part of the same transaction: no audit entry without a saved student, and the other way round.
            $this->audit->record($actorUserId, 'student_registered', 'student', $studentId, [
                'group_id' => $registration->groupId,
                'guardian_reused' => $guardianReused,
            ]);

            return new RegistrationResult($studentId, $guardianReused);
        });
    }

    /**
     * Same e-mail = same person: a second child is linked to the parent who is already
     * in the system, instead of creating a duplicate parent.
     *
     * @return array{0: int|null, 1: bool} guardian id (null = no guardian) and whether it was reused
     */
    private function findOrCreateGuardian(?NewPerson $guardian): array
    {
        if ($guardian === null) {
            return [null, false];
        }

        $existingId = $guardian->email !== null ? $this->people->findIdByEmail($guardian->email) : null;

        return $existingId !== null ? [$existingId, true] : [$this->people->create($guardian), false];
    }
}
