<?php

namespace Aternos\Creabit\Tests\Unit;

use Aternos\Creabit\Creabit;
use Aternos\Creabit\Enums\DimensionName;
use Aternos\Creabit\Exception\NothingToRepairException;
use Aternos\Creabit\Tests\Support\LevelDat;
use Aternos\Creabit\Tests\Support\Nbt;
use Aternos\Creabit\Tests\Support\NbtAssertions;
use Exception;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

class CreabitRepairTest extends TestCase
{
    use NbtAssertions;

    /**
     * The existing dimensions stay first, the missing ones are added after them
     *
     * @param DimensionName[] $existingDimensions
     * @param DimensionName[] $expectedDimensions
     * @throws Exception
     */
    #[TestDox('Repair adds the missing $_dataName')]
    #[TestWith([
        [DimensionName::OVERWORLD],
        [DimensionName::OVERWORLD, DimensionName::NETHER, DimensionName::END],
    ], "nether and end")]
    #[TestWith([
        [DimensionName::OVERWORLD, DimensionName::END],
        [DimensionName::OVERWORLD, DimensionName::END, DimensionName::NETHER],
    ], "nether")]
    #[TestWith([
        [DimensionName::OVERWORLD, DimensionName::NETHER],
        [DimensionName::OVERWORLD, DimensionName::NETHER, DimensionName::END],
    ], "end")]
    public function testRepairAddsMissingDimensions(array $existingDimensions, array $expectedDimensions): void
    {
        $levelDat = LevelDat::withVanillaDimensions(...$existingDimensions);

        $repaired = new Creabit($levelDat)->repair();

        $this->assertDimensionNames(
            array_map(fn(DimensionName $name) => $name->value, $expectedDimensions),
            $repaired
        );
    }

    /**
     * A level.dat without "DataVersion" gets the dimensions as the newest Minecraft versions write them
     *
     * @param DimensionName $dimension
     * @throws Exception
     */
    #[TestDox('Added $_dataName without data version has no seed')]
    #[TestWith([DimensionName::NETHER], "nether")]
    #[TestWith([DimensionName::END], "end")]
    public function testAddedDimensionWithoutDataVersionHasNoSeed(DimensionName $dimension): void
    {
        $levelDat = LevelDat::withVanillaDimensions(DimensionName::OVERWORLD);

        $added = LevelDat::readDimensions(new Creabit($levelDat)->repair())->getCompound($dimension->value);

        $this->assertSameTag(LevelDat::vanillaDimension($dimension), $added);
    }

    /**
     * @throws Exception
     */
    public function testRepairKeepsExistingOverworld(): void
    {
        $levelDat = LevelDat::withVanillaDimensions(DimensionName::OVERWORLD);

        $overworld = LevelDat::readDimensions(new Creabit($levelDat)->repair())
            ->getCompound(DimensionName::OVERWORLD->value);

        $this->assertSameTag(LevelDat::overworld(), $overworld);
    }

    /**
     * @throws Exception
     */
    public function testRepairKeepsFieldsOfExistingDimensionsThatCreabitDoesNotKnow(): void
    {
        $flatOverworld = Nbt::compound([
            "type" => "minecraft:overworld",
            "generator" => [
                "type" => "minecraft:flat",
                "settings" => [
                    "biome" => "minecraft:plains",
                    "features" => 0,
                    "lakes" => 0,
                ],
            ],
        ]);
        $miningDimension = Nbt::compound([
            "type" => "minecraft:overworld",
            "generator" => [
                "type" => "example:caves",
                "depth" => 512,
            ],
        ]);
        $levelDat = LevelDat::build([
            DimensionName::OVERWORLD->value => $flatOverworld,
            "example:mining" => $miningDimension,
        ]);

        $dimensions = LevelDat::readDimensions(new Creabit($levelDat)->repair());

        $this->assertSameTag($flatOverworld, $dimensions->getCompound(DimensionName::OVERWORLD->value));
        $this->assertSameTag($miningDimension, $dimensions->getCompound("example:mining"));
    }

    /**
     * @throws Exception
     */
    public function testRepairKeepsOtherLevelData(): void
    {
        $levelDat = LevelDat::withVanillaDimensions(DimensionName::OVERWORLD);

        $data = Nbt::read(new Creabit($levelDat)->repair())->getCompound("Data");

        $this->assertSame("Creabit test world", $data->getString("LevelName")->getValue());
        $this->assertSame(LevelDat::SEED, $data->getCompound("WorldGenSettings")->getLong("seed")->getValue());
    }

    /**
     * @throws Exception
     */
    #[TestDox("Repaired level.dat has nothing left to repair")]
    public function testRepairedLevelDatHasNothingLeftToRepair(): void
    {
        $levelDat = LevelDat::withVanillaDimensions(DimensionName::OVERWORLD);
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
        $levelDat = LevelDat::withVanillaDimensions(
            DimensionName::OVERWORLD,
            DimensionName::NETHER,
            DimensionName::END
        );

        $this->expectException(NothingToRepairException::class);
        $this->expectExceptionMessage("The level.dat already contains the nether and the end dimension");

        new Creabit($levelDat)->repair();
    }

    /**
     * @throws Exception
     */
    #[TestDox("Second repair of the same level.dat throws")]
    public function testSecondRepairOfTheSameLevelDatThrows(): void
    {
        $creabit = new Creabit(LevelDat::withVanillaDimensions(DimensionName::OVERWORLD));
        $creabit->repair();

        $this->expectException(NothingToRepairException::class);

        $creabit->repair();
    }

    /**
     * @throws Exception
     */
    public function testRepairAddsNetherAndEndToEmptyDimensionList(): void
    {
        $creabit = new Creabit(LevelDat::withVanillaDimensions());

        $this->assertSame([], $creabit->getDimensions());

        $this->assertDimensionNames([DimensionName::NETHER->value, DimensionName::END->value], $creabit->repair());
    }
}
