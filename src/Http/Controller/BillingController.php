<?php

declare(strict_types=1);

namespace App\Http\Controller;

use App\Core\Exception\BadRequestException;
use App\Core\Flash;
use App\Core\Formatter;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\View;
use App\Domain\Billing\BillingNotReadyException;
use App\Domain\Billing\BillingPeriod;
use App\Repository\ChargeRepositoryInterface;
use App\Service\AuthService;
use App\Service\BillingService;
use DateTimeImmutable;
use InvalidArgumentException;

/** GET /billing?month=YYYY-MM (preview + saved charges), POST /billing/generate */
final class BillingController extends AppController
{
    public function __construct(
        View $view,
        private readonly BillingService $billing,
        private readonly ChargeRepositoryInterface $charges,
        private readonly AuthService $auth,
        private readonly Flash $flash,
        private readonly Formatter $format,
    ) {
        parent::__construct($view);
    }

    public function index(Request $request): Response
    {
        $today = new DateTimeImmutable('today');
        // Without ?month= the last finished month is shown: the one usually billed next.
        $period = $this->period($request->query('month') ?? BillingPeriod::containing($today)->previous()->key());

        return $this->render('billing/index', [
            'pageTitle' => 'Rozliczenia',
            'period' => $period,
            'run' => $this->billing->preview($period, $today),
            'charges' => $this->charges->forPeriod($period),
        ]);
    }

    public function generate(Request $request): Response
    {
        $period = $this->period($request->input('month') ?? '');

        try {
            $saved = $this->billing->generate($period, new DateTimeImmutable('today'), $this->auth->user()?->id);
            $this->flash->success(sprintf('Naliczono %d opłat za %s.', $saved, $this->format->monthYear($period->firstDay)));
        } catch (BillingNotReadyException $exception) {
            $this->flash->error('Nie naliczono opłat. ' . $exception->getMessage());
        }

        return Response::redirect('/billing?month=' . $period->key());
    }

    /** @throws BadRequestException for anything that is not "YYYY-MM" */
    private function period(string $month): BillingPeriod
    {
        try {
            return BillingPeriod::fromString($month);
        } catch (InvalidArgumentException) {
            throw new BadRequestException('Invalid month');
        }
    }
}
