<?php

namespace Aternos\Creabit\Tests;

use Aternos\Creabit\Creabit;
use Aternos\Creabit\Dimension;
use Aternos\Creabit\Enums\DimensionName;
use Aternos\Creabit\Enums\DimensionType;
use Aternos\Creabit\Exception\InvalidLevelDatException;
use Aternos\Creabit\Exception\NothingToRepairException;
use Aternos\Creabit\Seed;
use Exception;
use PHPUnit\Framework\Attributes\DataProvider;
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
    public function testRepairKeepsFieldsOfExistingDimensionsThatCreabitDoesNotKnow(): void
    {
        $flatOverworld = LevelDat::compound([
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
        $levelDat = LevelDat::build([
            DimensionName::OVERWORLD->value => $flatOverworld,
            "example:mining" => LevelDat::compound([
                "type" => "minecraft:overworld",
                "generator" => [
                    "type" => "example:caves",
                    "depth" => 512,
                ],
            ]),
        ]);

        $dimensions = LevelDat::readDimensions(new Creabit($levelDat)->repair());

        $this->assertEquals(
            LevelDat::toArray($flatOverworld),
            LevelDat::toArray($dimensions->getCompound(DimensionName::OVERWORLD->value))
        );
        $this->assertEquals(
            [
                "type" => "minecraft:overworld",
                "generator" => [
                    "type" => "example:caves",
                    "depth" => 512,
                ],
            ],
            LevelDat::toArray($dimensions->getCompound("example:mining"))
        );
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

    /**
     * @throws Exception
     */
    public function testAddedDimensionCanBeFoundByName(): void
    {
        $creabit = new Creabit(LevelDat::build([
            DimensionName::OVERWORLD->value => LevelDat::overworld(),
        ]));
        $nether = Dimension::newNether(new Seed(LevelDat::SEED));

        $creabit->addDimension($nether);

        $this->assertTrue($creabit->hasDimension(DimensionName::NETHER));
        $this->assertSame($nether, $creabit->getDimensionByName(DimensionName::NETHER));
    }

    /**
     * @throws Exception
     */
    public function testSecondRepairOfTheSameLevelDatThrows(): void
    {
        $creabit = new Creabit(LevelDat::build([
            DimensionName::OVERWORLD->value => LevelDat::overworld(),
        ]));
        $creabit->repair();

        $this->expectException(NothingToRepairException::class);

        $creabit->repair();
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
            "example:void" => LevelDat::compound([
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

    /**
     * @throws Exception
     */
    public function testRepairAddsNetherAndEndToEmptyDimensionList(): void
    {
        $creabit = new Creabit(LevelDat::build([]));

        $this->assertSame([], $creabit->getDimensions());

        $dimensions = LevelDat::readDimensions($creabit->repair());

        $this->assertSame(
            [DimensionName::NETHER->value, DimensionName::END->value],
            array_keys(iterator_to_array($dimensions))
        );
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function levelDatsWithMissingTags(): array
    {
        $dimensions = [DimensionName::OVERWORLD->value => ["type" => "minecraft:overworld"]];
        return [
            "no Data" => [
                ["LevelName" => "Creabit test world"],
                'The level.dat has no "Data" compound tag',
            ],
            "no WorldGenSettings" => [
                ["Data" => ["LevelName" => "Creabit test world"]],
                'The level.dat has no "WorldGenSettings" compound tag in "Data", worlds from Minecraft versions before 1.16 cannot be repaired',
            ],
            "no seed" => [
                ["Data" => ["WorldGenSettings" => ["dimensions" => $dimensions]]],
                'The level.dat has no "seed" long tag in "WorldGenSettings"',
            ],
            "no dimensions" => [
                ["Data" => ["WorldGenSettings" => ["seed" => LevelDat::SEED]]],
                'The level.dat has no "dimensions" compound tag in "WorldGenSettings"',
            ],
            "dimensions of the wrong type" => [
                ["Data" => ["WorldGenSettings" => ["seed" => LevelDat::SEED, "dimensions" => "minecraft:overworld"]]],
                'The level.dat has no "dimensions" compound tag in "WorldGenSettings"',
            ],
            "dimension of the wrong type" => [
                ["Data" => ["WorldGenSettings" => ["seed" => LevelDat::SEED, "dimensions" => ["example:broken" => "minecraft:overworld"]]]],
                'The dimension "example:broken" in "dimensions" of the level.dat is no compound tag',
            ],
        ];
    }

    /**
     * @param array<string, mixed> $root
     * @param string $expectedMessage
     * @throws Exception
     */
    #[DataProvider("levelDatsWithMissingTags")]
    public function testConstructorThrowsOnLevelDatWithMissingTag(array $root, string $expectedMessage): void
    {
        $levelDat = LevelDat::write(LevelDat::compound($root));

        $this->expectException(InvalidLevelDatException::class);
        $this->expectExceptionMessage($expectedMessage);

        new Creabit($levelDat);
    }

    /**
     * @throws Exception
     */
    public function testConstructorThrowsForRealLevelDatFromBeforeMinecraft1_16(): void
    {
        $levelDat = file_get_contents(__DIR__ . "/Fixtures/1.15.2/level.dat");

        $this->expectException(InvalidLevelDatException::class);
        $this->expectExceptionMessage(
            'The level.dat has no "WorldGenSettings" compound tag in "Data", '
            . 'worlds from Minecraft versions before 1.16 cannot be repaired'
        );

        new Creabit($levelDat);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function versionsWithWorldGenSettingsDat(): array
    {
        return [
            "26.1" => ["26.1"],
            "26.4" => ["26.4"],
        ];
    }

    /**
     * Minecraft 26.1 and newer store the world generation settings in data/minecraft/world_gen_settings.dat
     *
     * @param string $version
     * @throws Exception
     */
    #[DataProvider("versionsWithWorldGenSettingsDat")]
    public function testConstructorThrowsForRealLevelDatFromMinecraft26_1OnWithoutWorldGenSettings(string $version): void
    {
        $levelDat = file_get_contents(__DIR__ . "/Fixtures/" . $version . "/level.dat");

        $this->expectException(InvalidLevelDatException::class);
        $this->expectExceptionMessage(
            'The level.dat has no "WorldGenSettings" compound tag in "Data", '
            . 'Minecraft 26.1 and newer store the world generation settings in data/minecraft/world_gen_settings.dat, '
            . 'which creabit cannot repair yet'
        );

        new Creabit($levelDat);
    }
}
