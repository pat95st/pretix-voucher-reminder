<?php

declare(strict_types=1);

namespace PretixVoucherReminder\Helper;

use DateInterval;
use DateTimeImmutable;
use PretixVoucherReminder\Helper\Dtos\PretixVoucherWaitingListDto;
use PretixVoucherReminder\Services\PretixService\Dtos\PretixEventDto;
use PretixVoucherReminder\Services\PretixService\Dtos\PretixVoucherDto;
use PretixVoucherReminder\Services\PretixService\Dtos\PretixWaitingListEntryDto;
use PretixVoucherReminder\Services\PretixService\Exceptions\PretixApiHttpErrorException;
use PretixVoucherReminder\Services\PretixService\Exceptions\PretixApiInvalidResponseBodyException;
use PretixVoucherReminder\Services\PretixService\PretixApiService;

class PretixHelper
{
    public function __construct(
        private readonly PretixApiService $pretixApiService,
    ) {}

    /**
     * @return array<PretixVoucherWaitingListDto>
     *
     * @throws PretixApiInvalidResponseBodyException|PretixApiHttpErrorException
     */
    public function getExpiringVouchers(DateInterval $intervalToExpire): array
    {
        $organizers = $this->pretixApiService->getOrganizers();
        $events = $this->pretixApiService->getEvents($organizers[0]);

        $eventVouchers = [];
        $eventWaitingListEntries = [];
        $expiringVoucherWaitingListDtos = [];

        foreach ($events as $event) {
            $unusedVouchers = $this->getEventUnusedVouchers($event);
            $eventVouchers[$event->slug] = [];

            foreach ($unusedVouchers as $unusedVoucher) {
                $eventVouchers[$event->slug][$unusedVoucher->id] = $unusedVoucher;
            }

            $eventWaitingListEntries[$event->slug] = $this->getEventWaitingListEntriesWithVouchers($event);


            $expiringVoucherWaitingListEntries = $this->filterForExpiringVouchers(
                $eventWaitingListEntries,
                $eventVouchers,
                $intervalToExpire,
            );

            foreach ($expiringVoucherWaitingListEntries as $expiringVoucherWaitingListEntry) {
                $expiringVoucherWaitingListDtos[] = new PretixVoucherWaitingListDto(
                    $eventVouchers[$expiringVoucherWaitingListEntry->voucherId],
                    $expiringVoucherWaitingListEntry,
                );
            }

        }

        return $expiringVoucherWaitingListDtos;
    }

    /**
     * @return array<PretixVoucherDto>
     *
     * @throws PretixApiHttpErrorException|PretixApiInvalidResponseBodyException
     */
    private function getEventUnusedVouchers(PretixEventDto $event): array
    {
        $vouchers = $this->pretixApiService->getVouchers($event);

        return $this->filterForUnusedVouchers($vouchers);
    }

    /**
     * @return array<PretixWaitingListEntryDto>
     *
     * @throws PretixApiHttpErrorException|PretixApiInvalidResponseBodyException
     */
    private function getEventWaitingListEntriesWithVouchers(PretixEventDto $event): array
    {
        $waitingListEntries = $this->pretixApiService->getWaitingListEntries($event);

        return $this->filterForWaitingListEntriesWithVouchers($waitingListEntries);
    }

    /**
     * @param array<PretixWaitingListEntryDto> $waitingListEntries
     * @param array<string, array<int, PretixVoucherDto>> $vouchers
     *
     * @return array<PretixWaitingListEntryDto>
     */
    private function filterForExpiringVouchers(
        array $waitingListEntries,
        array $vouchers,
        DateInterval $intervalToExpire,
    ): array {
        $expiringVouchers = [];
        $expiryDateTimeImmutable = new DateTimeImmutable();
        $expiryDateTimeImmutable = $expiryDateTimeImmutable->add($intervalToExpire);

        foreach ($waitingListEntries as $waitingListEntry) {
            if ($vouchers[$waitingListEntry->eventSlug][$waitingListEntry->voucherId]->validUntil <= $expiryDateTimeImmutable) {
                $expiringVouchers[] = $waitingListEntry;
            }
        }

        return $expiringVouchers;
    }

    /**
     * @param array<PretixVoucherDto> $vouchers
     * @return array<PretixVoucherDto>
     */
    private function filterForUnusedVouchers(array $vouchers): array
    {
        $unusedVouchers = [];

        foreach ($vouchers as $voucher) {
            if ($voucher->redeemed < $voucher->maxUsages) {
                $unusedVouchers[] = $voucher;
            }
        }

        return $unusedVouchers;
    }

    /**
     * @param array<PretixWaitingListEntryDto> $waitingListEntries
     * @return array<PretixWaitingListEntryDto>
     */
    private function filterForWaitingListEntriesWithVouchers(array $waitingListEntries): array
    {
        $waitingListEntriesWithVouchers = [];

        foreach ($waitingListEntries as $waitingListEntry) {
            if (!is_null($waitingListEntry->voucherId)) {
                $waitingListEntriesWithVouchers[] = $waitingListEntry;
            }
        }

        return $waitingListEntriesWithVouchers;
    }
}