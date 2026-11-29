<?php

declare(strict_types=1);

namespace App\Http\Form;

use App\Core\Http\Request;
use App\Core\Validation\Rule\InList;
use App\Core\Validation\Rule\Required;
use App\Core\Validation\ValidationResult;
use App\Core\Validation\Validator;
use App\Domain\Attendance\AttendanceEntry;
use App\Domain\Attendance\AttendanceStatus;

/**
 * The attendance form: one radio group "status_<student id>" per expected student.
 * The fields come from the server's list of students, so a student id added to the
 * request by hand is simply never read.
 */
final class AttendanceForm
{
    private const PREFIX = 'status_';

    public function __construct(private readonly Validator $validator)
    {
    }

    public static function fieldName(int $studentId): string
    {
        return self::PREFIX . $studentId;
    }

    /**
     * Saved statuses, and "present" for students not marked yet: most students come,
     * so the teacher only changes the absent ones.
     *
     * @param list<AttendanceEntry> $entries
     * @return array<string, string>
     */
    public function defaults(array $entries): array
    {
        $values = [];
        foreach ($entries as $entry) {
            $values[self::fieldName($entry->studentId)] = $entry->statusCode ?? 'present';
        }

        return $values;
    }

    /**
     * @param list<AttendanceEntry> $entries
     * @param list<AttendanceStatus> $statuses
     */
    public function validate(Request $request, array $entries, array $statuses): ValidationResult
    {
        $allowed = new InList(array_map(static fn (AttendanceStatus $status): string => $status->code, $statuses));
        $rules = [];
        $input = [];

        foreach ($entries as $entry) {
            $field = self::fieldName($entry->studentId);
            $rules[$field] = [new Required('Wybierz status.'), $allowed];
            $input[$field] = $request->input($field);
        }

        return $this->validator->validate($input, $rules);
    }

    /**
     * @param array<string, string> $values valid form values
     * @return array<int, string> student id => status code
     */
    public function statusByStudent(array $values): array
    {
        $statuses = [];
        foreach ($values as $field => $code) {
            $statuses[(int) substr($field, strlen(self::PREFIX))] = $code;
        }

        return $statuses;
    }
}
