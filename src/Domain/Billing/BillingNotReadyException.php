<?php

declare(strict_types=1);

namespace App\Domain\Billing;

use DomainException;

/** The month cannot be billed; the message says why. */
final class BillingNotReadyException extends DomainException
{
}
