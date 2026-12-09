<?php

namespace Aternos\Creabit\Tests\Unit;

use Aternos\Creabit\Creabit;
use Aternos\Creabit\Enums\DimensionName;
use Aternos\Creabit\Tests\Support\LevelDat;
use Aternos\Creabit\Tests\Support\Nbt;
use Exception;
use PHPUnit\Framework\TestCase;

class DimensionTest extends TestCase
{
    /**
     * @throws Exception
     */
    public function testDimensionWithoutGeneratorHasNoSeed(): void
    {
        $creabit = new Creabit(LevelDat::build([
            DimensionName::OVERWORLD->value => Nbt::compound([
                "type" => "minecraft:overworld",
            ]),
        ]));

        $this->assertNull($creabit->getDimensionByName(DimensionName::OVERWORLD)->getSeed());
    }

    /**
     * @throws Exception
     */
    public function testDimensionWithoutGeneratorSeedHasNoSeed(): void
    {
        $creabit = new Creabit(LevelDat::withVanillaDimensions(DimensionName::OVERWORLD));

        $this->assertNull($creabit->getDimensionByName(DimensionName::OVERWORLD)->getSeed());
    }
}
