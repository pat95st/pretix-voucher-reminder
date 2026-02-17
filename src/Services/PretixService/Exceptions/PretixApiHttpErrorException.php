<?php

declare(strict_types=1);

namespace PretixVoucherReminder\Services\PretixService\Exceptions;

use PretixVoucherReminder\PvrException;
use Throwable;

class PretixApiHttpErrorException extends PvrException
{
    public function __construct(
        int $httpCode,
        string $method,
        string $url,
        ?Throwable $previous = null,
    ) {
        parent::__construct(
           "Received pretix api error (HTTP code: {$httpCode}): {$method} {$url}",
            previous: $previous,
        );
    }
}