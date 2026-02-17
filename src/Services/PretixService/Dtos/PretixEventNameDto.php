<?php

declare(strict_types=1);

namespace PretixVoucherReminder\Services\PretixService\Dtos;

class PretixEventNameDto
{
    public function __construct(private readonly array $event)
    {}

    public function getDeInformal(): ?string
    {
        return $this->event['de_informal'] ?? null;
    }
}