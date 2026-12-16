<?php declare(strict_types=1);

namespace AlinPop\NasaTransit\Tests\Unit\Client;

use AlinPop\NasaTransits\Client\TransitClient;
use DateTimeImmutable;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use GuzzleHttp\Psr7\Utils;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\RequestInterface;
use RuntimeException;
use UnexpectedValueException;

final class TransitClientTest extends TestCase
{
    public function testReturnsHorizonsEphemerisResultForGeocentricEclipticPositions(): void
    {
        $body = '{"signature":{"version":"1"},"result":"ephemeris"}';
        $response = new Response(200, [], Utils::streamFor($body));
        $requestFactory = $this->createMock(RequestFactoryInterface::class);
        $requestFactory
            ->expects(self::once())
            ->method('createRequest')
            ->with(
                'GET',
                self::callback(function (string $uri): bool {
                    parse_str((string) parse_url($uri, PHP_URL_QUERY), $parameters);

                    self::assertSame(
                        'https://ssd.jpl.nasa.gov/api/horizons.api',
                        strtok($uri, '?'),
                    );
                    self::assertSame('199', $parameters['COMMAND']);
                    self::assertSame('500@399', $parameters['CENTER']);
                    self::assertSame('2026-01-15 10:30:45', $parameters['START_TIME']);
                    self::assertSame('2026-01-15 12:30:45', $parameters['STOP_TIME']);
                    self::assertSame('1 hour', $parameters['STEP_SIZE']);
                    self::assertSame('31', $parameters['QUANTITIES']);
                    self::assertSame('UT', $parameters['TIME_TYPE']);
                    self::assertSame('json', $parameters['format']);

                    return true;
                }),
            )
            ->willReturnCallback(
                static fn (string $method, string $uri): RequestInterface => new Request($method, $uri),
            );

        $httpClient = $this->createMock(ClientInterface::class);
        $httpClient
            ->expects(self::once())
            ->method('sendRequest')
            ->with(self::isInstanceOf(RequestInterface::class))
            ->willReturn($response);

        $client = new TransitClient($httpClient, $requestFactory);
        $result = $client->getPositions(
            new DateTimeImmutable('2026-01-15T12:30:45+02:00'),
            new DateTimeImmutable('2026-01-15T14:30:45+02:00'),
            'Mercury',
            '1 hour',
        );
        $resultArray = json_decode($body, true);

        self::assertSame($resultArray['result'], $result);
    }

    public function testRejectsUnsupportedPlanetNames(): void
    {
        $client = $this->createTransitClient(new Response(200));

        $this->expectException(InvalidArgumentException::class);

        $client->getPositions(
            new DateTimeImmutable('2026-01-01'),
            new DateTimeImmutable('2026-01-02'),
            'Earth',
            '1 day',
        );
    }

    public function testRejectsInvalidPeriod(): void
    {
        $client = $this->createTransitClient(new Response(200));

        $this->expectException(InvalidArgumentException::class);

        $client->getPositions(
            new DateTimeImmutable('2026-01-01'),
            new DateTimeImmutable('2026-01-02'),
            'Sun',
            '0 hours',
        );
    }

    public function testThrowsForHttpErrors(): void
    {
        $client = $this->createTransitClient(new Response(503));

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('HTTP status 503');

        $client->getPositions(
            new DateTimeImmutable('2026-01-01'),
            new DateTimeImmutable('2026-01-02'),
            'Moon',
            '1 day',
        );
    }

    public function testThrowsForHorizonsApiErrors(): void
    {
        $client = $this->createTransitClient(new Response(
            200,
            [],
            Utils::streamFor('{"error":"invalid request"}'),
        ));

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Horizons API error: invalid request');

        $client->getPositions(
            new DateTimeImmutable('2026-01-01'),
            new DateTimeImmutable('2026-01-02'),
            'Pluto',
            '1 day',
        );
    }

    public function testThrowsForInvalidJsonResponses(): void
    {
        $client = $this->createTransitClient(new Response(200, [], Utils::streamFor('not JSON')));

        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage('invalid JSON');

        $client->getPositions(
            new DateTimeImmutable('2026-01-01'),
            new DateTimeImmutable('2026-01-02'),
            'Pluto',
            '1 day',
        );
    }

    public function testThrowsForUnexpectedJsonShapes(): void
    {
        $client = $this->createTransitClient(new Response(
            200,
            [],
            Utils::streamFor('{"signature":{"version":"1"}}'),
        ));

        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage('unexpected JSON response');

        $client->getPositions(
            new DateTimeImmutable('2026-01-01'),
            new DateTimeImmutable('2026-01-02'),
            'Pluto',
            '1 day',
        );
    }

    private function createTransitClient(Response $response): TransitClient
    {
        $requestFactory = $this->createStub(RequestFactoryInterface::class);
        $requestFactory
            ->method('createRequest')
            ->willReturnCallback(
                static fn (string $method, string $uri): RequestInterface => new Request($method, $uri),
            );

        $httpClient = $this->createStub(ClientInterface::class);
        $httpClient->method('sendRequest')->willReturn($response);

        return new TransitClient($httpClient, $requestFactory);
    }
}
