<?php

declare(strict_types=1);

namespace App\Http\Controller;

use App\Core\Exception\NotFoundException;
use App\Core\Exception\UnauthorizedException;
use App\Core\Flash;
use App\Core\Formatter;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\View;
use App\Domain\Attendance\AttendanceNotAllowedException;
use App\Domain\Auth\User;
use App\Domain\Scheduling\Lesson;
use App\Http\Form\AttendanceForm;
use App\Repository\LessonRepositoryInterface;
use App\Service\AttendanceService;
use App\Service\AuthService;
use DateTimeImmutable;

/** GET and POST /lessons/{id}/attendance */
final class AttendanceController extends AppController
{
    public function __construct(
        View $view,
        private readonly LessonRepositoryInterface $lessons,
        private readonly AttendanceService $attendance,
        private readonly AttendanceForm $form,
        private readonly AuthService $auth,
        private readonly Flash $flash,
        private readonly Formatter $format,
    ) {
        parent::__construct($view);
    }

    public function edit(Request $request, int $id): Response
    {
        $lesson = $this->findOr404($id);
        $entries = $this->attendance->entries($lesson, $this->user());
        $old = $this->flash->recall('old');

        return $this->render('lessons/attendance', [
            'pageTitle' => 'Obecność',
            'lesson' => $lesson,
            'entries' => $entries,
            'statuses' => $this->attendance->statuses(),
            'old' => $old !== [] ? $old : $this->form->defaults($entries),
            'errors' => $this->flash->recall('errors'),
            'blockedReason' => $this->attendance->blockedReason($lesson, new DateTimeImmutable()),
            'backUrl' => $this->user()->isStaff() ? "/groups/{$lesson->groupId}" : '/',
        ]);
    }

    public function store(Request $request, int $id): Response
    {
        $lesson = $this->findOr404($id);
        $user = $this->user();
        $entries = $this->attendance->entries($lesson, $user);
        $result = $this->form->validate($request, $entries, $this->attendance->statuses());

        if (!$result->isValid()) {
            $this->flash->error('Nie zapisano obecności. Wybierz status przy każdym uczniu.');
            $this->flash->remember('old', $result->values);
            $this->flash->remember('errors', $result->errors);

            return Response::redirect("/lessons/{$id}/attendance");
        }

        try {
            $this->attendance->record($lesson, $user, $this->form->statusByStudent($result->values), new DateTimeImmutable());
            $this->flash->success(sprintf(
                'Zapisano obecność: %s, %s.',
                $lesson->groupName,
                $this->format->dayAndTime($lesson->startsAt),
            ));
        } catch (AttendanceNotAllowedException $exception) {
            $this->flash->error($exception->getMessage());
        }

        return Response::redirect("/lessons/{$id}/attendance");
    }

    /** The route requires a login, so a missing user here would be a bug in the middleware. */
    private function user(): User
    {
        return $this->auth->user() ?? throw new UnauthorizedException();
    }

    private function findOr404(int $id): Lesson
    {
        return $this->lessons->find($id) ?? throw new NotFoundException();
    }
}
