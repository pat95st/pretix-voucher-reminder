<?php

declare(strict_types=1);

namespace PretixVoucherReminder\Services\PretixService\Dtos;

class PretixEventDto
{
    public function __construct(
        public bool $live,
        public PretixEventNameDto $name,
        public string $organizerSlug,
        public string $slug,
        public bool $testMode,
    ) {}
}