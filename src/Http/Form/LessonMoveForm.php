<?php

declare(strict_types=1);

namespace App\Http\Form;

use App\Core\Http\Request;
use App\Core\Validation\Rule\Date;
use App\Core\Validation\Rule\InList;
use App\Core\Validation\Rule\Required;
use App\Core\Validation\Rule\Time;
use App\Core\Validation\ValidationResult;
use App\Core\Validation\Validator;
use App\Domain\Scheduling\Lesson;
use App\Domain\Scheduling\Room;
use App\Repository\RoomRepositoryInterface;
use DateTimeImmutable;

/** "Move this lesson" form: new date, start, end and room. */
final class LessonMoveForm
{
    public function __construct(
        private readonly Validator $validator,
        private readonly RoomRepositoryInterface $rooms,
    ) {
    }

    /** @return array<int, string> room id => "Sala 1 (12 miejsc)" */
    public function roomOptions(): array
    {
        $options = [];
        foreach ($this->rooms->all() as $room) {
            $options[$room->id] = sprintf('%s (%d miejsc)', $room->name, $room->capacity);
        }

        return $options;
    }

    /** @return array<string, string> the lesson's current values, to fill the form the first time */
    public function defaults(Lesson $lesson): array
    {
        return [
            'date' => $lesson->startsAt->format('Y-m-d'),
            'starts_at' => $lesson->startsAt->format('H:i'),
            'ends_at' => $lesson->endsAt->format('H:i'),
            'room_id' => (string) $lesson->roomId,
        ];
    }

    public function validate(Request $request, DateTimeImmutable $today): ValidationResult
    {
        $rules = [
            'date' => [new Required(), new Date(earliest: $today)],
            'starts_at' => [new Required(), new Time()],
            'ends_at' => [new Required(), new Time()],
            'room_id' => [new Required('Wybierz salę.'), new InList(array_map(static fn (Room $room): int => $room->id, $this->rooms->all()))],
        ];

        $input = [];
        foreach (array_keys($rules) as $field) {
            $input[$field] = $request->input($field);
        }

        $result = $this->validator->validate($input, $rules);
        $errors = $result->errors;

        // "HH:MM" strings compare correctly as text, so no date maths is needed here.
        if (!isset($errors['starts_at']) && !isset($errors['ends_at']) && $result->values['ends_at'] <= $result->values['starts_at']) {
            $errors['ends_at'] = 'Koniec musi być później niż początek.';
        }

        return new ValidationResult($result->values, $errors);
    }

    /** @param array<string, string> $values */
    public function startsAt(array $values): DateTimeImmutable
    {
        return new DateTimeImmutable($values['date'] . ' ' . $values['starts_at']);
    }

    /** @param array<string, string> $values */
    public function endsAt(array $values): DateTimeImmutable
    {
        return new DateTimeImmutable($values['date'] . ' ' . $values['ends_at']);
    }
}
