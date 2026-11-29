<?php

declare(strict_types=1);

namespace App\Http\Controller;

use App\Core\Exception\NotFoundException;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\View;
use App\Repository\GroupRepositoryInterface;
use App\Repository\LessonRepositoryInterface;
use DateTimeImmutable;

final class GroupController extends AppController
{
    public function __construct(
        View $view,
        private readonly GroupRepositoryInterface $groups,
        private readonly LessonRepositoryInterface $lessons,
    ) {
        parent::__construct($view);
    }

    /** GET /groups?search=... */
    public function index(Request $request): Response
    {
        $search = $request->query('search', '');

        return $this->render('groups/index', [
            'pageTitle' => 'Grupy',
            'search' => $search,
            'groups' => $this->groups->search($search),
        ]);
    }

    /** GET /groups/{id} */
    public function show(Request $request, int $id): Response
    {
        $group = $this->groups->find($id) ?? throw new NotFoundException();

        return $this->render('groups/show', [
            'pageTitle' => $group->name,
            'group' => $group,
            'rules' => $this->lessons->rulesForGroup($id),
            // From Monday, so this week's lessons that still need attendance are on the list.
            'upcoming' => $this->lessons->upcomingForGroup($id, new DateTimeImmutable('monday this week'), 8),
        ]);
    }
}
