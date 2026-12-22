<?php declare(strict_types=1);

namespace AlinPop\NasaTransits;

use AlinPop\NasaTransits\Exception\HorizonsApiException;
use AlinPop\NasaTransits\Exception\HorizonsConnectionException;
use AlinPop\NasaTransits\Exception\HorizonsResponseException;
use AlinPop\NasaTransits\Exception\InvalidTransitRequestException;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use JsonException;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\UriFactoryInterface;

final class TransitClient
{
    private const API_URL = 'https://ssd.jpl.nasa.gov/api/horizons.api';
    private const DEFAULT_USER_AGENT = 'AlinPop/NasaTransits library';

    public function __construct(
        private readonly ClientInterface $httpClient,
        private readonly RequestFactoryInterface $requestFactory,
        private readonly UriFactoryInterface $uriFactory,
        private readonly string $apiUrl = self::API_URL,
        private readonly string $userAgent = self::DEFAULT_USER_AGENT,
    ) {
    }

    public function getRawTransits(
        DateTimeInterface $startTime,
        DateTimeInterface $endTime,
        string $targetBodyName,
        string $period,
        string $center = '500@399',
        string $quantities = '31',
    ): string {
        if ($startTime >= $endTime) {
            throw new InvalidTransitRequestException('The start time must be before the end time.');
        }

        if (trim($center) === '') {
            throw new InvalidTransitRequestException('The observer center must not be empty.');
        }

        if (trim($quantities) === '') {
            throw new InvalidTransitRequestException('The quantities parameter must not be empty.');
        }

        $targetBody = TargetBody::fromName($targetBodyName);

        if ($targetBody === null) {
            throw new InvalidTransitRequestException("Unsupported target body name: {$targetBodyName}.");
        }

        $parameters = [
            'format' => 'json',
            'COMMAND' => $targetBody->value,
            'OBJ_DATA' => 'NO',
            'MAKE_EPHEM' => 'YES',
            'EPHEM_TYPE' => 'OBSERVER',
            'CENTER' => $center,
            'START_TIME' => $this->formatTime($startTime),
            'STOP_TIME' => $this->formatTime($endTime),
            'STEP_SIZE' => $this->formatPeriod($period),
            'TIME_TYPE' => 'UT',
            'TIME_DIGITS' => 'SECONDS',
            'QUANTITIES' => $quantities,
        ];

        $uri = (new QueryParameterUriBuilder($this->uriFactory))
            ->build($this->apiUrl, $parameters);
        $request = $this->requestFactory->createRequest('GET', $uri)
            ->withHeader('User-Agent', $this->userAgent);

        try {
            $response = $this->httpClient->sendRequest($request);
        } catch (ClientExceptionInterface $exception) {
            throw new HorizonsConnectionException('Failed to communicate with Horizons API.', previous: $exception);
        }

        $statusCode = $response->getStatusCode();
        if ($statusCode < 200 || $statusCode >= 300) {
            throw new HorizonsApiException("Horizons API returned HTTP status {$statusCode}.", $statusCode);
        }

        $body = (string) $response->getBody();

        try {
            $payload = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new HorizonsResponseException('Horizons API returned invalid JSON.', previous: $exception);
        }

        if (!is_array($payload)) {
            throw new HorizonsResponseException('Horizons API returned an unexpected JSON response.');
        }

        if (array_key_exists('error', $payload)) {
            if (!is_string($payload['error'])) {
                throw new HorizonsResponseException('Horizons API returned an invalid error response.');
            }

            throw new HorizonsApiException(sprintf('Horizons API error: %s', $payload['error']));
        }

        if (!isset($payload['result']) || !is_string($payload['result'])) {
            throw new HorizonsResponseException('Horizons API returned an unexpected JSON response.');
        }

        return $payload['result'];
    }

    private function formatTime(DateTimeInterface $dateTime): string
    {
        return DateTimeImmutable::createFromInterface($dateTime)
            ->setTimezone(new DateTimeZone('UTC'))
            ->format('Y-m-d H:i:s');
    }

    private function formatPeriod(string $period): string
    {
        if (!preg_match(
            '/^\s*([1-9]\d*)\s*(minutes?|mins?|hours?|hrs?|days?|months?|years?)\s*$/i',
            $period,
            $matches,
        )) {
            throw new InvalidTransitRequestException(
                'The period must be a positive whole number of minutes, hours, days, months or years.',
            );
        }

        $units = [
            // minutes
            'minute' => 'min', 
            'minutes' => 'min', 
            'min' => 'min', 
            'mins' => 'min',
            // hours
            'hour' => 'hour', 
            'hours' => 'hour', 
            'hr' => 'hour', 
            'hrs' => 'hour',
            // days
            'day' => 'day', 
            'days' => 'day',
            // months
            'month' => 'month', 
            'months' => 'month',
            // years
            'year' => 'year', 
            'years' => 'year',
        ];

        $unit = strtolower($matches[2]);
        if (!isset($units[$unit])) {
            throw new InvalidTransitRequestException('Unsupported period unit.');
        }

        return $matches[1] . ' ' . $units[$unit];
    }
}
