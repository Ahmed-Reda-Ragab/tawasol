<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * Repeatable random numbers for the demo data: the same seed always gives the same accounts and
 * pictures. Never for anything secret.
 */
final class DemoRandom
{
    private static ?Randomizer $randomizer = null;

    public static function seed(int $seed): void
    {
        self::$randomizer = new Randomizer(new Mt19937($seed));
    }

    public static function between(int $min, int $max): int
    {
        self::$randomizer ??= new Randomizer(new Mt19937(2027));

        return self::$randomizer->getInt($min, $max);
    }
}
