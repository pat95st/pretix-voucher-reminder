<?php

declare(strict_types=1);

namespace PretixVoucherReminder\Services\PretixService\Dtos;

class PretixOrganizerDto
{
    public function __construct(
        public readonly string $name,
        public readonly array $plugins,
        public readonly string $publicUrl,
        public readonly string $slug,
    ) {}
}