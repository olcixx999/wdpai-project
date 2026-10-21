<?php

declare(strict_types=1);

namespace App\Core\Exception;

final class MethodNotAllowedException extends HttpException
{
    public function __construct(string $message = 'Method Not Allowed')
    {
        parent::__construct(405, $message);
    }
}
