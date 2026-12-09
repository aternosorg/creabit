<?php

namespace Aternos\Creabit\Tests\Unit;

use Aternos\Creabit\BiomeSource;
use Aternos\Creabit\Creabit;
use Aternos\Creabit\Enums\BiomeSourceType;
use Aternos\Creabit\Enums\DimensionName;
use Aternos\Creabit\Tests\Support\LevelDat;
use Aternos\Creabit\Tests\Support\Nbt;
use Exception;
use PHPUnit\Framework\TestCase;

class BiomeSourceTest extends TestCase
{
    public function testBiomeSourceWithoutSeedAndPresetReturnsNull(): void
    {
        $biomeSource = BiomeSource::new(BiomeSourceType::END);

        $this->assertNull($biomeSource->getSeed());
        $this->assertNull($biomeSource->getPreset());
    }

    /**
     * @throws Exception
     */
    public function testBiomeSourceWithoutTypeCanBeRead(): void
    {
        $creabit = new Creabit(LevelDat::build([
            DimensionName::OVERWORLD->value => Nbt::compound([
                "type" => "minecraft:overworld",
                "generator" => [
                    "type" => "minecraft:noise",
                    "biome_source" => [
                        "preset" => "minecraft:overworld",
                    ],
                ],
            ]),
        ]));

        $biomeSource = $creabit->getDimensionByName(DimensionName::OVERWORLD)->getGenerator()->getBiomeSource();

        $this->assertNull($biomeSource->getType());
        $this->assertSame("minecraft:overworld", $biomeSource->getPreset()?->getName());
    }
}
