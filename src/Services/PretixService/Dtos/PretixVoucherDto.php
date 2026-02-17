<?php

declare(strict_types=1);

namespace PretixVoucherReminder\Services\PretixService\Dtos;

use DateTimeImmutable;

class PretixVoucherDto
{
    public function __construct(
        public string $code,
        public string $eventSlug,
        public int $id,
        public int $maxUsages,
        public int $redeemed,
        public ?DateTimeImmutable $validUntil,
    ) {}
}