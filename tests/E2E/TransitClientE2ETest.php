<?php declare(strict_types=1);

namespace AlinPop\NasaTransit\Tests\E2E;

use AlinPop\NasaTransits\TransitClient;
use DateTimeImmutable;
use DateTimeZone;
use GuzzleHttp\Client;
use GuzzleHttp\Psr7\HttpFactory;
use JsonException;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

#[Group('e2e')]
final class TransitClientE2ETest extends TestCase
{
    /**
     * @throws JsonException
     */
    public function testFetchesGeocentricEclipticPositionsFromHorizons(): void
    {
        if (getenv('NASA_HORIZONS_E2E') !== '1') {
            self::markTestSkipped('Set NASA_HORIZONS_E2E=1 to run the live Horizons test.');
        }

        $httpClient = new Client([
            'connect_timeout' => 10,
            'timeout' => 30,
        ]);
        $factory = new HttpFactory();
        $transitClient = new TransitClient($httpClient, $factory, $factory);
        $utc = new DateTimeZone('UTC');
        $startTime = new DateTimeImmutable('2025-01-01 00:00:00', $utc);
        $endTime = new DateTimeImmutable('2025-01-01 02:00:00', $utc);

        $payload = $transitClient->getRawTransits($startTime, $endTime, 'Pluto', '1 hour');

        self::assertStringContainsString('ObsEcLon', $payload);
        self::assertStringContainsString('ObsEcLat', $payload);
        self::assertStringContainsString('$$SOE', $payload);
        self::assertStringContainsString('$$EOE', $payload);
    }
}
