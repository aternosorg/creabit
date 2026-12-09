<?php

namespace Aternos\Creabit\Tests;

use Aternos\Creabit\Creabit;
use Aternos\Creabit\Enums\DimensionName;
use Aternos\Creabit\Exception\InvalidLevelDatException;
use Aternos\Creabit\Exception\NothingToRepairException;
use Exception;
use PHPUnit\Framework\TestCase;

class CreabitTest extends TestCase
{
    /**
     * @throws Exception
     */
    public function testRepairAddsMissingNetherAndEnd(): void
    {
        $levelDat = LevelDat::build([
            DimensionName::OVERWORLD->value => LevelDat::overworld(),
        ]);

        $dimensions = LevelDat::readDimensions(new Creabit($levelDat)->repair());

        $this->assertSame(
            [DimensionName::OVERWORLD->value, DimensionName::NETHER->value, DimensionName::END->value],
            array_keys(iterator_to_array($dimensions))
        );
    }

    /**
     * @throws Exception
     */
    public function testRepairAddsMissingNether(): void
    {
        $levelDat = LevelDat::build([
            DimensionName::OVERWORLD->value => LevelDat::overworld(),
            DimensionName::END->value => LevelDat::end(),
        ]);

        $dimensions = LevelDat::readDimensions(new Creabit($levelDat)->repair());

        $this->assertNotNull($dimensions->getCompound(DimensionName::NETHER->value));
        $this->assertCount(3, $dimensions);
    }

    /**
     * @throws Exception
     */
    public function testRepairAddsMissingEnd(): void
    {
        $levelDat = LevelDat::build([
            DimensionName::OVERWORLD->value => LevelDat::overworld(),
            DimensionName::NETHER->value => LevelDat::nether(),
        ]);

        $dimensions = LevelDat::readDimensions(new Creabit($levelDat)->repair());

        $this->assertNotNull($dimensions->getCompound(DimensionName::END->value));
        $this->assertCount(3, $dimensions);
    }

    /**
     * @throws Exception
     */
    public function testAddedNetherUsesNoiseGeneratorWithWorldSeed(): void
    {
        $levelDat = LevelDat::build([
            DimensionName::OVERWORLD->value => LevelDat::overworld(),
        ]);

        $nether = LevelDat::readDimensions(new Creabit($levelDat)->repair())
            ->getCompound(DimensionName::NETHER->value);

        $expected = LevelDat::compound([
            "generator" => [
                "seed" => LevelDat::SEED,
                "settings" => "minecraft:nether",
                "type" => "minecraft:noise",
                "biome_source" => [
                    "type" => "minecraft:multi_noise",
                    "preset" => "minecraft:nether",
                ],
            ],
            "type" => "minecraft:the_nether",
        ]);
        $this->assertEquals(LevelDat::toArray($expected), LevelDat::toArray($nether));
    }

    /**
     * @throws Exception
     */
    public function testAddedEndUsesNoiseGeneratorWithWorldSeed(): void
    {
        $levelDat = LevelDat::build([
            DimensionName::OVERWORLD->value => LevelDat::overworld(),
        ]);

        $end = LevelDat::readDimensions(new Creabit($levelDat)->repair())
            ->getCompound(DimensionName::END->value);

        $expected = LevelDat::compound([
            "generator" => [
                "seed" => LevelDat::SEED,
                "settings" => "minecraft:end",
                "type" => "minecraft:noise",
                "biome_source" => [
                    "type" => "minecraft:the_end",
                    "seed" => LevelDat::SEED,
                ],
            ],
            "type" => "minecraft:the_end",
        ]);
        $this->assertEquals(LevelDat::toArray($expected), LevelDat::toArray($end));
    }

    /**
     * @throws Exception
     */
    public function testRepairKeepsExistingOverworld(): void
    {
        $levelDat = LevelDat::build([
            DimensionName::OVERWORLD->value => LevelDat::overworld(),
        ]);

        $overworld = LevelDat::readDimensions(new Creabit($levelDat)->repair())
            ->getCompound(DimensionName::OVERWORLD->value);

        $this->assertEquals(LevelDat::toArray(LevelDat::overworld()), LevelDat::toArray($overworld));
    }

    /**
     * @throws Exception
     */
    public function testRepairKeepsOtherLevelData(): void
    {
        $levelDat = LevelDat::build([
            DimensionName::OVERWORLD->value => LevelDat::overworld(),
        ]);

        $data = LevelDat::read(new Creabit($levelDat)->repair())->getCompound("Data");

        $this->assertSame("Creabit test world", $data->getString("LevelName")->getValue());
        $this->assertSame(LevelDat::SEED, $data->getCompound("WorldGenSettings")->getLong("seed")->getValue());
    }

    /**
     * @throws Exception
     */
    public function testRepairedLevelDatHasNothingLeftToRepair(): void
    {
        $levelDat = LevelDat::build([
            DimensionName::OVERWORLD->value => LevelDat::overworld(),
        ]);
        $repaired = new Creabit($levelDat)->repair();

        $creabit = new Creabit($repaired);

        $this->assertTrue($creabit->hasDimension(DimensionName::NETHER));
        $this->assertTrue($creabit->hasDimension(DimensionName::END));
    }

    /**
     * @throws Exception
     */
    public function testRepairThrowsWhenNetherAndEndExist(): void
    {
        $levelDat = LevelDat::build([
            DimensionName::OVERWORLD->value => LevelDat::overworld(),
            DimensionName::NETHER->value => LevelDat::nether(),
            DimensionName::END->value => LevelDat::end(),
        ]);

        $this->expectException(NothingToRepairException::class);
        $this->expectExceptionMessage("The level.dat already contains the nether and the end dimension");

        new Creabit($levelDat)->repair();
    }

    /**
     * @throws Exception
     */
    public function testConstructorThrowsOnDataThatIsNoLevelDat(): void
    {
        $this->expectException(InvalidLevelDatException::class);
        $this->expectExceptionMessage("The level.dat cannot be read as GZip compressed NBT data");

        new Creabit("not a level.dat");
    }
}
