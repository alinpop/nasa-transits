<?php declare(strict_types=1);

namespace AlinPop\NasaTransits\Client;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use InvalidArgumentException;
use JsonException;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use RuntimeException;
use UnexpectedValueException;

class TransitClient
{
    private const API_URL = 'https://ssd.jpl.nasa.gov/api/horizons.api';

    private const PLANET_IDS = [
        'sun' => '10',
        'moon' => '301',
        'mercury' => '199',
        'venus' => '299',
        'mars' => '499',
        'jupiter' => '599',
        'saturn' => '699',
        'uranus' => '799',
        'neptune' => '899',
        'pluto' => '999',
    ];

    public function __construct(
        private readonly ClientInterface $httpClient,
        private readonly RequestFactoryInterface $requestFactory,
    ) {
    }

    public function getPositions(
        DateTimeInterface $startTime,
        DateTimeInterface $endTime,
        string $planetName,
        string $period,
    ): string {
        if ($startTime >= $endTime) {
            throw new InvalidArgumentException('The start time must be before the end time.');
        }

        $planetId = self::PLANET_IDS[strtolower(trim($planetName))] ?? null;

        if ($planetId === null) {
            throw new InvalidArgumentException("Unsupported planet name: {$planetName}.");
        }

        $parameters = [
            'format' => 'json',
            'COMMAND' => $planetId,
            'OBJ_DATA' => 'NO',
            'MAKE_EPHEM' => 'YES',
            'EPHEM_TYPE' => 'OBSERVER',
            'CENTER' => '500@399',
            'START_TIME' => $this->formatTime($startTime),
            'STOP_TIME' => $this->formatTime($endTime),
            'STEP_SIZE' => $this->formatPeriod($period),
            'TIME_TYPE' => 'UT',
            'TIME_DIGITS' => 'SECONDS',
            'QUANTITIES' => '31',
        ];

        $uri = self::API_URL . '?' . http_build_query($parameters, '', '&', PHP_QUERY_RFC3986);
        $request = $this->requestFactory->createRequest('GET', $uri);
        $response = $this->httpClient->sendRequest($request);
        $statusCode = $response->getStatusCode();

        if ($statusCode < 200 || $statusCode >= 300) {
            throw new RuntimeException("Horizons API returned HTTP status {$statusCode}.");
        }

        $body = (string) $response->getBody();

        try {
            $payload = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new UnexpectedValueException('Horizons API returned invalid JSON.', previous: $exception);
        }

        if (!is_array($payload)) {
            throw new UnexpectedValueException('Horizons API returned an unexpected JSON response.');
        }

        if (array_key_exists('error', $payload)) {
            if (!is_string($payload['error'])) {
                throw new UnexpectedValueException('Horizons API returned an invalid error response.');
            }

            throw new RuntimeException(sprintf('Horizons API error: %s', $payload['error']));
        }

        if (!isset($payload['result']) || !is_string($payload['result'])) {
            throw new UnexpectedValueException('Horizons API returned an unexpected JSON response.');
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
            throw new InvalidArgumentException(
                'The period must be a positive whole number of minutes, hours, days, months, or years.',
            );
        }

        $unit = strtolower($matches[2]);
        $horizonsUnit = match (true) {
            str_starts_with($unit, 'min') => 'min',
            in_array($unit, ['hour', 'hours', 'hr', 'hrs'], true) => 'hour',
            in_array($unit, ['day', 'days'], true) => 'day',
            in_array($unit, ['month', 'months'], true) => 'month',
            in_array($unit, ['year', 'years'], true) => 'year',
            default => throw new \InvalidArgumentException("Period cannot be processed"),
        };

        return $matches[1] . ' ' . $horizonsUnit;
    }
}
