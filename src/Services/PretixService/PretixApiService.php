<?php

declare(strict_types=1);

namespace PretixVoucherReminder\Services\PretixService;

use CurlHandle;
use DateTimeImmutable;
use JsonException;
use PretixVoucherReminder\Services\PretixService\Dtos\PretixEventDto;
use PretixVoucherReminder\Services\PretixService\Dtos\PretixEventNameDto;
use PretixVoucherReminder\Services\PretixService\Dtos\PretixOrganizerDto;
use PretixVoucherReminder\Services\PretixService\Dtos\PretixVoucherDto;
use PretixVoucherReminder\Services\PretixService\Dtos\PretixWaitingListEntryDto;
use PretixVoucherReminder\Services\PretixService\Exceptions\PretixApiHttpErrorException;
use PretixVoucherReminder\Services\PretixService\Exceptions\PretixApiInvalidResponseBodyException;

class PretixApiService
{
    private ?CurlHandle $curlHandle;

    public function __construct(
        private readonly string $baseUrl,
        private readonly string $apiToken,
    )
    {
        $this->curlHandle = curl_init();
    }

    public function __destruct()
    {
        $this->curlHandle = null;
    }

    /**
     * @throws PretixApiInvalidResponseBodyException|PretixApiHttpErrorException
     *
     * @return array<PretixEventDto>
     */
    public function getEvents(PretixOrganizerDto $organizerDto): array
    {
        try {
            $result = json_decode($this->get("organizers/{$organizerDto->slug}/events/"), true);
        } catch (JsonException $e) {
            throw new PretixApiInvalidResponseBodyException(
                'Invalid JSON received on getting events.',
                previous: $e,
            );
        }

        $events = [];

        foreach ($result['results'] as $event) {
            $events[] = new PretixEventDto(
                $event['live'],
                new PretixEventNameDto($event['name']),
                $organizerDto->slug,
                $event['slug'],
                $event['testmode'],
            );
        }

        return $events;
    }

    /**
     * @throws PretixApiInvalidResponseBodyException|PretixApiHttpErrorException
     */
    public function getVouchers(PretixEventDto $event): array
    {
        try {
            $result = json_decode($this->get("organizers/{$event->organizerSlug}/events/{$event->slug}/vouchers/"), true);
        } catch (JsonException $e) {
            throw new PretixApiInvalidResponseBodyException(
                'Invalid JSON received on getting vouchers.',
                previous: $e,
            );
        }

        $vouchers = [];

        foreach ($result['results'] as $voucher) {
            $vouchers[] = new PretixVoucherDto(
                $voucher['code'],
                $event->slug,
                $voucher['id'],
                $voucher['max_usages'],
                $voucher['redeemed'],
                !is_null($voucher['valid_until']) ? new DateTimeImmutable($voucher['valid_until']) : null,
            );
        }

        return $vouchers;
    }

    /**
     * @throws PretixApiInvalidResponseBodyException|PretixApiHttpErrorException
     */
    public function getWaitingListEntries(PretixEventDto $event): array
    {
        try {
            $result = json_decode($this->get("organizers/{$event->organizerSlug}/events/{$event->slug}/waitinglistentries/"), true);
        } catch (JsonException $e) {
            throw new PretixApiInvalidResponseBodyException(
                'Invalid JSON received on getting waiting list entries.',
                previous: $e,
            );
        }

        $waitingListEntries = [];

        foreach ($result['results'] as $waitingListEntry) {
            $waitingListEntries[] = new PretixWaitingListEntryDto(
                new DateTimeImmutable($waitingListEntry['created']),
                $waitingListEntry['email'],
                $event->slug,
                $waitingListEntry['name'],
                $waitingListEntry['phone'],
                $waitingListEntry['voucher'],
            );
        }

        return $waitingListEntries;
    }

    /**
     * @return array<PretixOrganizerDto>
     *
     * @throws PretixApiInvalidResponseBodyException|PretixApiHttpErrorException
     */
    public function getOrganizers(): array
    {
        try {
            $result = json_decode($this->get('organizers/'), true);
        } catch (JsonException $e) {
            throw new PretixApiInvalidResponseBodyException(
                'Invalid JSON received on getting organizers.',
                previous: $e,
            );
        }

        $organizers = [];

        foreach ($result['results'] as $entry) {
            $organizers[] = new PretixOrganizerDto(
                $entry['name'],
                $entry['plugins'],
                $entry['public_url'],
                $entry['slug'],
            );
        }

        return $organizers;
    }

    /**
     * @param array<string, string> $headers
     *
     * @throws PretixApiHttpErrorException
     */
    private function get(
        string $subUrl,
        array $headers = [],
        int $expectedHttpCode = 200,
    ): string {
        curl_setopt(
            $this->curlHandle,
            CURLOPT_URL,
            $this->baseUrl . $subUrl,
        );

        curl_setopt(
            $this->curlHandle,
            CURLOPT_RETURNTRANSFER,
            true,
        );

        $this->setHeaders($headers);
        $result = curl_exec($this->curlHandle);
        $httpCode = curl_getinfo($this->curlHandle, CURLINFO_HTTP_CODE);

        if ($expectedHttpCode !== $httpCode) {
            throw new PretixApiHttpErrorException(
                $httpCode,
                'GET',
                $subUrl,
            );
        }

        return $result;
    }

    /**
     * @param array<string, string> $headers
     */
    private function setHeaders(array $headers): void
    {
        $allHeaders = array_merge(
            $headers,
            [
                "Authorization: Token {$this->apiToken}",
            ],
        );

        curl_setopt(
            $this->curlHandle,
            CURLOPT_HTTPHEADER,
            $allHeaders,
        );
    }
}