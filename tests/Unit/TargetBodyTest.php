<?php declare(strict_types=1);

namespace AlinPop\NasaTransit\Tests\Unit;

use AlinPop\NasaTransits\TargetBody;
use PHPUnit\Framework\TestCase;

final class TargetBodyTest extends TestCase
{
    public function testResolvesTargetBodyNameCaseInsensitively(): void
    {
        self::assertSame(TargetBody::Mercury, TargetBody::fromName('  mErCuRy  '));
        self::assertSame('199', TargetBody::Mercury->value);
    }

    public function testRejectsUnsupportedTargetBodyName(): void
    {
        self::assertNull(TargetBody::fromName('Earth'));
    }

    public function testProvidesSupportedTargetBodyMappings(): void
    {
        $expectedMappings = [
            'Sun' => '10',
            'Moon' => '301',
            'Mercury' => '199',
            'Venus' => '299',
            'Mars' => '499',
            'Jupiter' => '599',
            'Saturn' => '699',
            'Uranus' => '799',
            'Neptune' => '899',
            'Pluto' => '999',
        ];

        foreach ($expectedMappings as $name => $id) {
            self::assertSame(strtolower($name), strtolower(TargetBody::fromName($name)?->name ?? ''));
            self::assertSame($id, TargetBody::fromName(strtoupper($name))?->value);
        }
    }
}
