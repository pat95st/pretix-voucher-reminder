<?php

declare(strict_types=1);

namespace PretixVoucherReminder\Services\PretixService\Dtos;

use DateTimeImmutable;

class PretixWaitingListEntryDto
{
    public function __construct(
        public DateTimeImmutable $createdAt,
        public string $email,
        public string $eventSlug,
        public string $name,
        public string $phone,
        public ?int $voucherId,
    ) {}
}