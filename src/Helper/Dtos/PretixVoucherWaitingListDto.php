<?php

declare(strict_types=1);

namespace PretixVoucherReminder\Helper\Dtos;

use PretixVoucherReminder\Services\PretixService\Dtos\PretixVoucherDto;
use PretixVoucherReminder\Services\PretixService\Dtos\PretixWaitingListEntryDto;

class PretixVoucherWaitingListDto
{
    public function __construct(
        public readonly PretixVoucherDto $voucherDto,
        public readonly PretixWaitingListEntryDto $waitingListEntryDto,
    ) {}
}