<?php

declare(strict_types=1);

namespace App\Http\Controller\Api;

use App\Core\Exception\ValidationException;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Validation\Rule\MaxLength;
use App\Core\Validation\Rule\MinLength;
use App\Core\Validation\Rule\Required;
use App\Core\Validation\Validator;
use App\Domain\People\GuardianMatch;
use App\Repository\PersonRepositoryInterface;

/**
 * GET /api/guardians?q=... — JSON for the live parent search in the "add student" form.
 * The first step of the guardian-centric flow: look for the parent before creating one.
 */
final class GuardianSearchController
{
    private const LIMIT = 8;

    public function __construct(
        private readonly Validator $validator,
        private readonly PersonRepositoryInterface $people,
    ) {
    }

    public function search(Request $request): Response
    {
        $result = $this->validator->validate(
            ['q' => $request->query('q')],
            ['q' => [new Required('Wpisz e-mail, telefon lub nazwisko.'), new MinLength(3), new MaxLength(100)]],
        );

        if (!$result->isValid()) {
            throw ValidationException::fromResult($result); // → 422 with the message as JSON
        }

        $matches = $this->people->searchGuardians($result->values['q'], self::LIMIT);

        return Response::json([
            'results' => array_map(static fn (GuardianMatch $match): array => $match->toArray(), $matches),
        ]);
    }
}
