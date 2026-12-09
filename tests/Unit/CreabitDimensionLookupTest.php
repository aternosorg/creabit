<?php

namespace Aternos\Creabit\Tests\Unit;

use Aternos\Creabit\Creabit;
use Aternos\Creabit\Dimension;
use Aternos\Creabit\Enums\DimensionFormat;
use Aternos\Creabit\Enums\DimensionName;
use Aternos\Creabit\Enums\DimensionType;
use Aternos\Creabit\Seed;
use Aternos\Creabit\Tests\Support\LevelDat;
use Aternos\Creabit\Tests\Support\Nbt;
use Exception;
use PHPUnit\Framework\TestCase;

class CreabitDimensionLookupTest extends TestCase
{
    /**
     * @throws Exception
     */
    public function testAddedDimensionCanBeFoundByName(): void
    {
        $creabit = new Creabit(LevelDat::withVanillaDimensions(DimensionName::OVERWORLD));
        $nether = Dimension::newNether(new Seed(LevelDat::SEED), DimensionFormat::MINECRAFT_1_19);

        $creabit->addDimension($nether);

        $this->assertTrue($creabit->hasDimension(DimensionName::NETHER));
        $this->assertSame($nether, $creabit->getDimensionByName(DimensionName::NETHER));
    }

    /**
     * Minecraft allows the type of a dimension to be an inline compound instead of the name of a dimension type,
     * creabit only reads the name
     *
     * @throws Exception
     */
    public function testGetDimensionByTypeSkipsDimensionsWithoutTypeName(): void
    {
        $creabit = new Creabit(LevelDat::build([
            "example:void" => Nbt::compound([
                "type" => [
                    "height" => 384,
                    "min_y" => -64,
                ],
                "generator" => [
                    "type" => "minecraft:flat",
                ],
            ]),
            DimensionName::OVERWORLD->value => LevelDat::overworld(),
        ]));

        $this->assertNull($creabit->getDimensionByType(DimensionType::END));
        $this->assertSame(
            DimensionName::OVERWORLD->value,
            $creabit->getDimensionByType(DimensionType::OVERWORLD)?->getName()
        );
    }
}
