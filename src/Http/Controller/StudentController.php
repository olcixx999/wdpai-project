<?php

declare(strict_types=1);

namespace App\Http\Controller;

use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\View;
use App\Repository\GroupRepositoryInterface;
use App\Repository\StudentRepositoryInterface;
use DateTimeImmutable;

final class StudentController extends AppController
{
    public function __construct(
        View $view,
        private readonly StudentRepositoryInterface $students,
        private readonly GroupRepositoryInterface $groups,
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

    /**
     * GET /students/new — the empty form.
     * Saving (POST /students with validation) comes in lab 6, live parent search in lab 11.
     */
    public function create(Request $request): Response
    {
        $groupOptions = [];
        foreach ($this->groups->search() as $group) {
            // Full groups are not offered at all, so nobody can pick one by mistake.
            if ($group->freeSeats() > 0) {
                $groupOptions[$group->id] = sprintf('%s (wolne miejsca: %d)', $group->name, $group->freeSeats());
            }
        }

        return $this->render('students/create', [
            'pageTitle' => 'Dodaj ucznia',
            'groupOptions' => $groupOptions,
            // Keys match the CHECK constraint on guardianship.relation.
            'relations' => [
                'mother' => 'Matka',
                'father' => 'Ojciec',
                'legal_guardian' => 'Opiekun prawny',
                'other' => 'Inna osoba',
            ],
            'old' => [],
            'errors' => [],
        ]);
    }
}
