<?php

declare(strict_types=1);

namespace App\Http\Controller;

use App\Core\Exception\NotFoundException;
use App\Core\Flash;
use App\Core\Formatter;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\View;
use App\Domain\Scheduling\Lesson;
use App\Domain\Scheduling\LessonConflictException;
use App\Domain\Scheduling\LessonNotEditableException;
use App\Http\Form\LessonMoveForm;
use App\Repository\LessonRepositoryInterface;
use App\Service\AuthService;
use App\Service\LessonChangeService;
use DateTimeImmutable;

/** Changing one lesson: /lessons/{id}/edit and the three POST actions. */
final class LessonController extends AppController
{
    public function __construct(
        View $view,
        private readonly LessonRepositoryInterface $lessons,
        private readonly LessonMoveForm $form,
        private readonly LessonChangeService $changes,
        private readonly Flash $flash,
        private readonly AuthService $auth,
        private readonly Formatter $format,
    ) {
        parent::__construct($view);
    }

    /** GET /lessons/{id}/edit */
    public function edit(Request $request, int $id): Response
    {
        $lesson = $this->findOr404($id);
        $old = $this->flash->recall('old');

        return $this->render('lessons/edit', [
            'pageTitle' => 'Zmiana zajęć',
            'lesson' => $lesson,
            'roomOptions' => $this->form->roomOptions(),
            'old' => $old !== [] ? $old : $this->form->defaults($lesson),
            'errors' => $this->flash->recall('errors'),
            'today' => (new DateTimeImmutable('today'))->format('Y-m-d'),
        ]);
    }

    /** POST /lessons/{id}/move */
    public function move(Request $request, int $id): Response
    {
        $lesson = $this->findOr404($id);
        $result = $this->form->validate($request, new DateTimeImmutable('today'));

        if (!$result->isValid()) {
            return $this->backToForm($lesson, $result->values, $result->errors);
        }

        try {
            $this->changes->move(
                $lesson,
                (int) $result->values['room_id'],
                $this->form->startsAt($result->values),
                $this->form->endsAt($result->values),
                $this->auth->user()?->id,
            );
        } catch (LessonConflictException $conflict) {
            return $this->backToForm($lesson, $result->values, ['starts_at' => $this->describe($conflict)]);
        } catch (LessonNotEditableException $exception) {
            $this->flash->error($exception->getMessage());

            return Response::redirect("/lessons/{$id}/edit");
        }

        $this->flash->success('Przeniesiono zajęcia na ' . $this->format->dayAndTime($this->form->startsAt($result->values)) . '.');

        return Response::redirect("/groups/{$lesson->groupId}");
    }

    /** POST /lessons/{id}/cancel */
    public function cancel(Request $request, int $id): Response
    {
        $lesson = $this->findOr404($id);

        return $this->changeStatus($lesson, fn () => $this->changes->cancel($lesson, $this->auth->user()?->id), 'Odwołano zajęcia');
    }

    /** POST /lessons/{id}/restore */
    public function restore(Request $request, int $id): Response
    {
        $lesson = $this->findOr404($id);

        return $this->changeStatus($lesson, fn () => $this->changes->restore($lesson, $this->auth->user()?->id), 'Przywrócono zajęcia');
    }

    private function changeStatus(Lesson $lesson, callable $change, string $done): Response
    {
        try {
            $change();
            $this->flash->success($done . ' ' . $this->format->dayAndTime($lesson->startsAt) . ' (' . $lesson->groupName . ').');
        } catch (LessonConflictException $conflict) {
            $this->flash->error('Nie można przywrócić: ' . $this->describe($conflict));
        } catch (LessonNotEditableException $exception) {
            $this->flash->error($exception->getMessage());
        }

        return Response::redirect("/lessons/{$lesson->id}/edit");
    }

    /** "Termin zajęty: Sala 1 – Angielski A1 – dzieci (pon. 30.11, 16:00–16:45)." */
    private function describe(LessonConflictException $conflict): string
    {
        if ($conflict->conflicts === []) {
            return 'Termin właśnie został zajęty. Wybierz inny.';
        }

        $items = array_map(
            fn (Lesson $other): string => sprintf(
                '%s – %s (%s–%s)',
                $other->roomName,
                $other->groupName,
                $this->format->dayAndTime($other->startsAt),
                $this->format->time($other->endsAt),
            ),
            $conflict->conflicts,
        );

        return 'Termin zajęty: ' . implode('; ', $items) . '.';
    }

    /**
     * @param array<string, string> $values
     * @param array<string, string> $errors
     */
    private function backToForm(Lesson $lesson, array $values, array $errors): Response
    {
        $this->flash->error('Nie przeniesiono zajęć. Popraw zaznaczone pola.');
        $this->flash->remember('old', $values);
        $this->flash->remember('errors', $errors);

        return Response::redirect("/lessons/{$lesson->id}/edit");
    }

    private function findOr404(int $id): Lesson
    {
        return $this->lessons->find($id) ?? throw new NotFoundException();
    }
}
