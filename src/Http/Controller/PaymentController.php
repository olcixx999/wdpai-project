<?php

declare(strict_types=1);

namespace App\Http\Controller;

use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\View;
use App\Domain\Payments\ConfidenceLevel;
use App\Service\PaymentReviewService;
use DateTimeImmutable;

final class PaymentController extends AppController
{
    public function __construct(
        View $view,
        private readonly PaymentReviewService $reviews,
    ) {
        parent::__construct($view);
    }

    /** GET /payments/review?level=medium|low */
    public function review(Request $request): Response
    {
        $today = new DateTimeImmutable('today');
        // tryFrom() returns null for anything that is not a known level, which means "all".
        $level = ConfidenceLevel::tryFrom($request->query('level', '') ?? '');

        return $this->render('payments/review', [
            'pageTitle' => 'Płatności do sprawdzenia',
            'level' => $level,
            'summary' => $this->reviews->summary($today),
            'items' => $this->reviews->pending($today, $level),
        ]);
    }
}
