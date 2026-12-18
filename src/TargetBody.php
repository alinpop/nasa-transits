<?php declare(strict_types=1);

namespace AlinPop\NasaTransits;

enum TargetBody: string
{
    case Sun = '10';
    case Moon = '301';
    case Mercury = '199';
    case Venus = '299';
    case Mars = '499';
    case Jupiter = '599';
    case Saturn = '699';
    case Uranus = '799';
    case Neptune = '899';
    case Pluto = '999';

    public static function fromName(string $name): ?self
    {
        $normalizedName = strtolower(trim($name));

        foreach (self::cases() as $targetBody) {
            if (strtolower($targetBody->name) === $normalizedName) {
                return $targetBody;
            }
        }

        return null;
    }
}
