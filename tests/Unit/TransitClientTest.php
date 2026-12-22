<?php declare(strict_types=1);

namespace AlinPop\NasaTransit\Tests\Unit;

use AlinPop\NasaTransits\QueryParameterUriBuilder;
use AlinPop\NasaTransits\TransitClient;
use AlinPop\NasaTransits\Exception\HorizonsApiException;
use AlinPop\NasaTransits\Exception\HorizonsResponseException;
use AlinPop\NasaTransits\Exception\InvalidTransitRequestException;
use DateTimeImmutable;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\HttpFactory;
use GuzzleHttp\Psr7\Response;
use GuzzleHttp\Psr7\Utils;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\UriInterface;

final class TransitClientTest extends TestCase
{
    public function testBuildsRequestUriWithRfc3986EncodedParameters(): void
    {
        $uri = (new QueryParameterUriBuilder(new HttpFactory()))->build(
            'https://example.test/horizons.api',
            [
                'CENTER' => 'site & observatory/+',
                'QUANTITIES' => '1,9&31',
            ],
        );

        self::assertSame(
            'https://example.test/horizons.api?CENTER=site%20%26%20observatory%2F%2B&QUANTITIES=1%2C9%2631',
            (string) $uri,
        );
    }

    public function testMergesExistingQueryParametersAndPreservesFragment(): void
    {
        $uri = (new QueryParameterUriBuilder(new HttpFactory()))->build(
            'https://example.test/horizons.api?token=keep&CENTER=old#section',
            ['CENTER' => 'new value', 'format' => 'json'],
        );

        self::assertSame(
            'https://example.test/horizons.api?token=keep&CENTER=new%20value&format=json#section',
            (string) $uri,
        );
    }

    public function testSendsLibraryUserAgentByDefault(): void
    {
        $requestFactory = $this->createStub(RequestFactoryInterface::class);
        $requestFactory
            ->method('createRequest')
            ->willReturnCallback(
                static fn (string $method, UriInterface $uri): RequestInterface => new Request($method, $uri),
            );

        $httpClient = $this->createMock(ClientInterface::class);
        $httpClient
            ->expects(self::once())
            ->method('sendRequest')
            ->with(self::callback(static function (RequestInterface $request): bool {
                self::assertSame('AlinPop/NasaTransits library', $request->getHeaderLine('User-Agent'));

                return true;
            }))
            ->willReturn(new Response(200, [], Utils::streamFor('{"result":"ephemeris"}')));

        $client = new TransitClient($httpClient, $requestFactory, new HttpFactory());
        $client->getRawTransits(
            new DateTimeImmutable('2026-01-01'),
            new DateTimeImmutable('2026-01-02'),
            'Sun',
            '1 day',
        );
    }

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
                self::callback(function (UriInterface $uri): bool {
                    $uri = (string) $uri;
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
                static fn (string $method, UriInterface $uri): RequestInterface => new Request($method, $uri),
            );

        $httpClient = $this->createMock(ClientInterface::class);
        $httpClient
            ->expects(self::once())
            ->method('sendRequest')
            ->with(self::callback(static function (RequestInterface $request): bool {
                self::assertSame('ExampleApp/2.4 (+mailto:ops@example.org)', $request->getHeaderLine('User-Agent'));

                return true;
            }))
            ->willReturn($response);

        $client = new TransitClient(
            $httpClient,
            $requestFactory,
            new HttpFactory(),
            userAgent: 'ExampleApp/2.4 (+mailto:ops@example.org)',
        );
        $result = $client->getRawTransits(
            new DateTimeImmutable('2026-01-15T12:30:45+02:00'),
            new DateTimeImmutable('2026-01-15T14:30:45+02:00'),
            'Mercury',
            '1 hour',
        );
        $resultArray = json_decode($body, true);

        self::assertSame($resultArray['result'], $result);
    }

    public function testRejectsUnsupportedTargetBodyNames(): void
    {
        $client = $this->createTransitClient(new Response(200));

        $this->expectException(InvalidTransitRequestException::class);

        $client->getRawTransits(
            new DateTimeImmutable('2026-01-01'),
            new DateTimeImmutable('2026-01-02'),
            'Earth',
            '1 day',
        );
    }

    public function testRejectsInvalidPeriod(): void
    {
        $client = $this->createTransitClient(new Response(200));

        $this->expectException(InvalidTransitRequestException::class);

        $client->getRawTransits(
            new DateTimeImmutable('2026-01-01'),
            new DateTimeImmutable('2026-01-02'),
            'Sun',
            '0 hours',
        );
    }

    public function testRejectsAnEqualOrReversedTimeRange(): void
    {
        $client = $this->createTransitClient(new Response(200));
        $time = new DateTimeImmutable('2026-01-01');

        $this->expectException(InvalidTransitRequestException::class);
        $this->expectExceptionMessageIsOrContains('start time must be before');

        $client->getRawTransits(
            $time,
            $time,
            'Sun',
            '1 day',
        );
    }

    public function testSupportsCustomCenterAndQuantities(): void
    {
        $body = '{"result":"custom ephemeris"}';
        $response = new Response(200, [], Utils::streamFor($body));
        $requestFactory = $this->createMock(RequestFactoryInterface::class);
        $requestFactory
            ->expects(self::once())
            ->method('createRequest')
            ->with(
                'GET',
                self::callback(function (UriInterface $uri): bool {
                    parse_str((string) $uri->getQuery(), $parameters);
                    self::assertSame('10', $parameters['COMMAND']);
                    self::assertSame('@sun', $parameters['CENTER']);
                    self::assertSame('1,9,31', $parameters['QUANTITIES']);
                    self::assertSame('2 day', $parameters['STEP_SIZE']);

                    return true;
                }),
            )
            ->willReturnCallback(
                static fn (string $method, UriInterface $uri): RequestInterface => new Request($method, $uri),
            );

        $httpClient = $this->createStub(ClientInterface::class);
        $httpClient->method('sendRequest')->willReturn($response);

        $client = new TransitClient($httpClient, $requestFactory, new HttpFactory());

        self::assertSame(
            'custom ephemeris',
            $client->getRawTransits(
                new DateTimeImmutable('2026-01-01'),
                new DateTimeImmutable('2026-01-05'),
                'sUn',
                '2 days',
                '@sun',
                '1,9,31',
            ),
        );
    }

    public function testNormalizesSupportedPeriodAliases(): void
    {
        $periods = [
            '2 mins' => '2 min',
            '3 hr' => '3 hour',
            '4 days' => '4 day',
            '5 month' => '5 month',
            '6 years' => '6 year',
        ];

        foreach ($periods as $input => $expected) {
            $body = '{"result":"ephemeris"}';
            $requestFactory = $this->createMock(RequestFactoryInterface::class);
            $requestFactory
                ->expects(self::once())
                ->method('createRequest')
                ->with(
                    'GET',
                    self::callback(
                        function (UriInterface $uri) use ($expected): bool {
                            parse_str((string) $uri->getQuery(), $parameters);
                            self::assertSame($expected, $parameters['STEP_SIZE']);

                            return true;
                        },
                    ),
                )
                ->willReturnCallback(
                    static fn (string $method, UriInterface $uri): RequestInterface => new Request($method, $uri),
                );

            $httpClient = $this->createStub(ClientInterface::class);
            $httpClient
                ->method('sendRequest')
                ->willReturn(new Response(200, [], Utils::streamFor($body)));

            $client = new TransitClient($httpClient, $requestFactory, new HttpFactory());
            self::assertSame(
                'ephemeris',
                $client->getRawTransits(
                    new DateTimeImmutable('2026-01-01'),
                    new DateTimeImmutable('2026-01-02'),
                    'Sun',
                    $input,
                ),
            );
        }
    }

    public function testThrowsForHttpErrors(): void
    {
        $client = $this->createTransitClient(new Response(503));

        $this->expectException(HorizonsApiException::class);
        $this->expectExceptionMessageIsOrContains('HTTP status 503');

        try {
            $client->getRawTransits(
                new DateTimeImmutable('2026-01-01'),
                new DateTimeImmutable('2026-01-02'),
                'Moon',
                '1 day',
            );
        } catch (HorizonsApiException $exception) {
            self::assertSame(503, $exception->getStatusCode());
            throw $exception;
        }
    }

    public function testThrowsForHorizonsApiErrors(): void
    {
        $client = $this->createTransitClient(new Response(
            200,
            [],
            Utils::streamFor('{"error":"invalid request"}'),
        ));

        $this->expectException(HorizonsApiException::class);
        $this->expectExceptionMessageIsOrContains('Horizons API error: invalid request');

        $client->getRawTransits(
            new DateTimeImmutable('2026-01-01'),
            new DateTimeImmutable('2026-01-02'),
            'Pluto',
            '1 day',
        );
    }

    public function testThrowsForInvalidJsonResponses(): void
    {
        $client = $this->createTransitClient(new Response(200, [], Utils::streamFor('not JSON')));

        $this->expectException(HorizonsResponseException::class);
        $this->expectExceptionMessageIsOrContains('invalid JSON');

        $client->getRawTransits(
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

        $this->expectException(HorizonsResponseException::class);
        $this->expectExceptionMessageIsOrContains('unexpected JSON response');

        $client->getRawTransits(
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
                static fn (string $method, UriInterface $uri): RequestInterface => new Request($method, $uri),
            );

        $httpClient = $this->createStub(ClientInterface::class);
        $httpClient->method('sendRequest')->willReturn($response);

        return new TransitClient($httpClient, $requestFactory, new HttpFactory());
    }
}
