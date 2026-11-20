<?php

declare(strict_types=1);

namespace App\Core\Exception;

/** 401: nobody is logged in (used for fetch requests; pages redirect to /login instead). */
final class UnauthorizedException extends HttpException
{
    public function __construct(string $message = 'Unauthorized')
    {
        parent::__construct(401, $message);
    }
}
