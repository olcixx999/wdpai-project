<?php

declare(strict_types=1);

namespace App\Http\Controller;

use App\Core\Flash;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\View;
use App\Http\Form\NewStudentForm;
use App\Repository\GroupRepositoryInterface;
use App\Repository\StudentRepositoryInterface;
use DateTimeImmutable;

final class StudentController extends AppController
{
    public function __construct(
        View $view,
        private readonly StudentRepositoryInterface $students,
        private readonly GroupRepositoryInterface $groups,
        private readonly NewStudentForm $form,
        private readonly Flash $flash,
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
        ]);
    }

    /**
     * POST /students — Post/Redirect/Get: this action never renders HTML, it always redirects.
     * Refreshing the next page therefore never sends the form a second time.
     */
    public function store(Request $request): Response
    {
        $result = $this->form->validate($request, new DateTimeImmutable('today'));

        if (!$result->isValid()) {
            $this->flash->error('Formularz zawiera błędy. Popraw zaznaczone pola.');
            $this->flash->remember('old', $result->values);
            $this->flash->remember('errors', $result->errors);

            return Response::redirect('/students/new');
        }

        // Lab 8: a StudentService saves the guardian, the student and the enrollment
        // in one database transaction. Until then a valid form is only confirmed.
        $this->flash->success(sprintf(
            'Dane ucznia %s %s są poprawne. Zapis do bazy danych zostanie dodany w lab 8.',
            $result->values['first_name'],
            $result->values['last_name'],
        ));

        return Response::redirect('/students');
    }
}
