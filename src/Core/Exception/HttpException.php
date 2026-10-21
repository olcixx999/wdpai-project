<?php

declare(strict_types=1);

namespace App\Core\Exception;

use RuntimeException;

/**
 * An error that maps directly to an HTTP status code.
 * Thrown anywhere in the request; turned into an error page in one place (public/index.php).
 */
class HttpException extends RuntimeException
{
    public function __construct(private readonly int $status, string $message = '')
    {
        parent::__construct($message, $status);
    }

    public function status(): int
    {
        return $this->status;
    }
}
