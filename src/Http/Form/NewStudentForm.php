<?php

declare(strict_types=1);

namespace App\Http\Form;

use App\Core\Http\Request;
use App\Core\Validation\Rule\Date;
use App\Core\Validation\Rule\Email;
use App\Core\Validation\Rule\InList;
use App\Core\Validation\Rule\MaxLength;
use App\Core\Validation\Rule\Phone;
use App\Core\Validation\Rule\PositiveInteger;
use App\Core\Validation\Rule\Required;
use App\Core\Validation\Rule\Rule;
use App\Core\Validation\ValidationResult;
use App\Core\Validation\Validator;
use App\Domain\People\Adulthood;
use App\Domain\People\NewPerson;
use App\Domain\People\StudentRegistration;
use App\Repository\GroupRepositoryInterface;
use DateTimeImmutable;

/**
 * The "add student" form: which fields it has, which groups can be chosen,
 * and every rule the input must meet. The controller only asks "is it valid?".
 */
final class NewStudentForm
{
    /** Keys match the CHECK constraint on guardianship.relation. */
    public const RELATIONS = [
        'mother' => 'Matka',
        'father' => 'Ojciec',
        'legal_guardian' => 'Opiekun prawny',
        'other' => 'Inna osoba',
    ];

    private const GUARDIAN_FIELDS = [
        'guardian_id', 'guardian_first_name', 'guardian_last_name', 'guardian_email', 'guardian_phone', 'guardian_relation',
    ];

    public function __construct(
        private readonly Validator $validator,
        private readonly GroupRepositoryInterface $groups,
    ) {
    }

    /** @return array<int, string> group id => label; full groups cannot be chosen at all */
    public function groupOptions(): array
    {
        $options = [];

        foreach ($this->groups->search() as $group) {
            if ($group->freeSeats() > 0) {
                $options[$group->id] = sprintf('%s (wolne miejsca: %d)', $group->name, $group->freeSeats());
            }
        }

        return $options;
    }

    public function validate(Request $request, DateTimeImmutable $today): ValidationResult
    {
        $rules = $this->rules($today);
        $input = [];
        foreach (array_keys($rules) as $field) {
            $input[$field] = $request->input($field);
        }

        $result = $this->validator->validate($input, $rules);

        // Rules that look at several fields at once cannot be single-field Rule classes.
        return new ValidationResult($result->values, $result->errors + $this->guardianErrors($result, $today));
    }

    /**
     * Turns validated form values into a domain object. Empty optional fields become null.
     *
     * @param array<string, string> $values from a valid ValidationResult
     */
    public function toRegistration(array $values): StudentRegistration
    {
        $optional = static fn (string $field): ?string => $values[$field] !== '' ? $values[$field] : null;
        $hasGuardian = $values['guardian_last_name'] !== '' || $values['guardian_id'] !== '';

        return new StudentRegistration(
            student: new NewPerson(
                $values['first_name'],
                $values['last_name'],
                new DateTimeImmutable($values['date_of_birth']),
                $optional('email'),
            ),
            groupId: (int) $values['group_id'],
            guardian: $values['guardian_last_name'] !== '' ? new NewPerson(
                $values['guardian_first_name'],
                $values['guardian_last_name'],
                email: $optional('guardian_email'),
                phone: $optional('guardian_phone'),
            ) : null,
            relation: $hasGuardian ? $values['guardian_relation'] : null,
            existingGuardianId: $values['guardian_id'] !== '' ? (int) $values['guardian_id'] : null,
        );
    }

    /** @return array<string, list<Rule>> */
    private function rules(DateTimeImmutable $today): array
    {
        return [
            'guardian_id' => [new PositiveInteger()],
            'guardian_first_name' => [new MaxLength(100)],
            'guardian_last_name' => [new MaxLength(100)],
            'guardian_email' => [new MaxLength(254), new Email()],
            'guardian_phone' => [new MaxLength(20), new Phone()],
            'guardian_relation' => [new InList(array_keys(self::RELATIONS))],
            'first_name' => [new Required(), new MaxLength(100)],
            'last_name' => [new Required(), new MaxLength(100)],
            'date_of_birth' => [new Required(), new Date(latest: $today)],
            'email' => [new MaxLength(254), new Email()],
            'group_id' => [new Required('Wybierz grupę.'), new InList(array_keys($this->groupOptions()))],
            'consent' => [new Required('Zgoda jest wymagana, aby zapisać ucznia.')],
        ];
    }

    /**
     * A minor must have a guardian. Once any guardian field is filled in, the guardian
     * needs a name, a relation and at least one way to contact them.
     *
     * @return array<string, string>
     */
    private function guardianErrors(ValidationResult $result, DateTimeImmutable $today): array
    {
        $values = $result->values;
        $hasGuardian = implode('', array_intersect_key($values, array_flip(self::GUARDIAN_FIELDS))) !== '';
        $isMinor = !isset($result->errors['date_of_birth'])
            && !Adulthood::isAdultOn(new DateTimeImmutable($values['date_of_birth']), $today);

        if (!$hasGuardian && !$isMinor) {
            return []; // adult student without a guardian: allowed
        }

        $errors = [];
        $missing = $hasGuardian ? 'To pole jest wymagane.' : 'Uczeń niepełnoletni musi mieć opiekuna.';

        // A guardian chosen from the search already has a name and contact in the database;
        // only the relation to this child is new.
        if ($values['guardian_id'] !== '') {
            return $values['guardian_relation'] === '' ? ['guardian_relation' => $missing] : [];
        }

        foreach (['guardian_first_name', 'guardian_last_name', 'guardian_relation'] as $field) {
            if ($values[$field] === '') {
                $errors[$field] = $missing;
            }
        }

        if ($values['guardian_email'] === '' && $values['guardian_phone'] === '') {
            $errors['guardian_email'] = 'Podaj e-mail lub telefon opiekuna.';
        }

        return $errors;
    }
}
