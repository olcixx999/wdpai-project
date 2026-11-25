<?php

declare(strict_types=1);

namespace App\Http\Controller;

use App\Core\Flash;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\View;
use App\Domain\Academics\GroupFullException;
use App\Domain\People\DuplicateEmailException;
use App\Domain\People\UnknownGuardianException;
use App\Http\Form\NewStudentForm;
use App\Repository\GroupRepositoryInterface;
use App\Repository\StudentRepositoryInterface;
use App\Service\AuthService;
use App\Service\StudentRegistrationService;
use DateTimeImmutable;

final class StudentController extends AppController
{
    public function __construct(
        View $view,
        private readonly StudentRepositoryInterface $students,
        private readonly GroupRepositoryInterface $groups,
        private readonly NewStudentForm $form,
        private readonly Flash $flash,
        private readonly StudentRegistrationService $registration,
        private readonly AuthService $auth,
    ) {
        parent::__construct($view);
    }

    /** GET /students?search=...&group=... */
    public function index(Request $request): Response
    {
        $search = trim($request->query('search', '') ?? '');
        // Anything that is not a positive whole number means "all groups" (never trusted as-is).
        $groupId = filter_var($request->query('group'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;

        return $this->render('students/index', [
            'pageTitle' => 'Uczniowie',
            'search' => $search,
            'groupId' => $groupId,
            'groups' => $this->groups->search(),
            'students' => $this->students->search($search, $groupId),
            'today' => new DateTimeImmutable('today'),
        ]);
    }

    /** GET /students/new — the form; after a failed POST it shows the typed values and errors. */
    public function create(Request $request): Response
    {
        return $this->render('students/create', [
            'pageTitle' => 'Dodaj ucznia',
            'groupOptions' => $this->form->groupOptions(),
            'relations' => NewStudentForm::RELATIONS,
            'old' => $this->flash->recall('old'),
            'errors' => $this->flash->recall('errors'),
            'today' => (new DateTimeImmutable('today'))->format('Y-m-d'),
        ]);
    }

    /**
     * POST /students — Post/Redirect/Get: this action never renders HTML, it always redirects.
     * Refreshing the next page therefore never sends the form a second time.
     */
    public function store(Request $request): Response
    {
        $today = new DateTimeImmutable('today');
        $result = $this->form->validate($request, $today);

        if (!$result->isValid()) {
            return $this->backToForm($result->values, $result->errors);
        }

        try {
            $saved = $this->registration->register(
                $this->form->toRegistration($result->values),
                $today,
                $this->auth->user()?->id,
            );
        } catch (GroupFullException) {
            return $this->backToForm($result->values, ['group_id' => 'W tej grupie właśnie zabrakło miejsc. Wybierz inną grupę.']);
        } catch (UnknownGuardianException) {
            return $this->backToForm(
                [...$result->values, 'guardian_id' => ''],
                ['guardian_search' => 'Wybranego opiekuna nie ma w systemie. Wyszukaj go ponownie.'],
            );
        } catch (DuplicateEmailException) {
            return $this->backToForm($result->values, ['email' => 'Ten adres e-mail ma już inna osoba w systemie.']);
        }

        $name = $result->values['first_name'] . ' ' . $result->values['last_name'];
        $this->flash->success($saved->guardianReused
            ? "Zapisano ucznia {$name}. Opiekun był już w systemie, więc dziecko dopisano do jego istniejącego profilu."
            : "Zapisano ucznia {$name}.");

        return Response::redirect('/students?search=' . rawurlencode($result->values['last_name']));
    }

    /**
     * @param array<string, string> $values
     * @param array<string, string> $errors
     */
    private function backToForm(array $values, array $errors): Response
    {
        $this->flash->error('Formularz zawiera błędy. Popraw zaznaczone pola.');
        $this->flash->remember('old', $values);
        $this->flash->remember('errors', $errors);

        return Response::redirect('/students/new');
    }
}
