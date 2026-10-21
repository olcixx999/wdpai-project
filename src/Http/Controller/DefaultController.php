<?php

declare(strict_types=1);

namespace App\Http\Controller;

use App\Core\Http\Request;
use App\Core\Http\Response;

final class DefaultController extends AppController
{
    public function index(Request $request): Response
    {
        return $this->render('home', ['pageTitle' => 'Strona główna']);
    }
}
