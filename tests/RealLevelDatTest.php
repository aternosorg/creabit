<?php

namespace Aternos\Creabit\Tests;

use Aternos\Creabit\Creabit;
use Aternos\Creabit\Enums\DimensionName;
use Aternos\Creabit\Exception\InvalidLevelDatException;
use Aternos\Creabit\Exception\NothingToRepairException;
use Exception;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Repairs level.dat files that Minecraft servers wrote, see tests/Fixtures/README.md
 *
 * The versions come from the folders in tests/Fixtures, a new version only needs a new folder.
 */
class RealLevelDatTest extends TestCase
{
    /**
     * @return array<string, array{string}>
     */
    public static function versions(): array
    {
        return RealLevelDat::asDataSets(RealLevelDat::versions());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function repairableVersions(): array
    {
        return RealLevelDat::asDataSets(RealLevelDat::repairableVersions());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function versionsBeforeWorldGenSettings(): array
    {
        return RealLevelDat::asDataSets(RealLevelDat::versionsBeforeWorldGenSettings());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function versionsWithWorldGenSettingsDat(): array
    {
        return RealLevelDat::asDataSets(RealLevelDat::versionsWithWorldGenSettingsDat());
    }

    /**
     * @return array<string, array{string, string[]}>
     */
    public static function repairableVersionsAndMissingDimensions(): array
    {
        $missingDimensions = [
            "nether and end" => [DimensionName::NETHER->value, DimensionName::END->value],
            "nether" => [DimensionName::NETHER->value],
            "end" => [DimensionName::END->value],
        ];
        $cases = [];
        foreach (RealLevelDat::repairableVersions() as $version) {
            foreach ($missingDimensions as $description => $dimensionNames) {
                $cases[$version . " without " . $description] = [$version, $dimensionNames];
            }
        }
        return $cases;
    }

    /**
     * Protects against a fixture in the wrong folder, Minecraft writes its version name since 1.9
     *
     * @param string $version
     * @throws Exception
     */
    #[DataProvider("versions")]
    public function testFixtureIsWrittenByTheVersionOfItsFolder(string $version): void
    {
        $data = LevelDat::read(RealLevelDat::content($version))->getCompound("Data");

        $versionName = $data->getCompound("Version")?->getString("Name")?->getValue();
        if ($versionName === null) {
            $this->assertTrue(version_compare($version, "1.9", "<"), "Only versions before 1.9 write no version name");
            $this->assertNull($data->getInt("DataVersion"), "Only versions before 1.9 write no data version");
            return;
        }
        $this->assertSame($version, $versionName);
    }

    /**
     * @param string $version
     * @param string[] $missingDimensions
     * @throws Exception
     */
    #[DataProvider("repairableVersionsAndMissingDimensions")]
    public function testRepairAddsMissingDimensionsToRealLevelDat(string $version, array $missingDimensions): void
    {
        $broken = RealLevelDat::withoutDimensions(RealLevelDat::content($version), $missingDimensions);

        $dimensions = LevelDat::readDimensions(new Creabit($broken)->repair());

        $this->assertEqualsCanonicalizing(
            [DimensionName::OVERWORLD->value, DimensionName::NETHER->value, DimensionName::END->value],
            array_keys(iterator_to_array($dimensions))
        );
    }

    /**
     * Everything but the added dimensions must stay exactly as Minecraft wrote it,
     * including the type and order of all tags, e.g. game rules, data packs and existing dimensions
     *
     * @param string $version
     * @param string[] $missingDimensions
     * @throws Exception
     */
    #[DataProvider("repairableVersionsAndMissingDimensions")]
    public function testRepairOfRealLevelDatKeepsEverythingElse(string $version, array $missingDimensions): void
    {
        $broken = RealLevelDat::withoutDimensions(RealLevelDat::content($version), $missingDimensions);

        $repaired = LevelDat::read(new Creabit($broken)->repair());
        RealLevelDat::removeDimensions($repaired, $missingDimensions);

        $this->assertSame(
            RealLevelDat::uncompressed(LevelDat::read($broken)),
            RealLevelDat::uncompressed($repaired)
        );
    }

    /**
     * The added dimensions must be what Minecraft of the version of the level.dat writes itself,
     * the versions differ in where they write the seed
     *
     * @param string $version
     * @param string[] $missingDimensions
     * @throws Exception
     */
    #[DataProvider("repairableVersionsAndMissingDimensions")]
    public function testRepairAddsDimensionsAsMinecraftWritesThem(string $version, array $missingDimensions): void
    {
        $original = RealLevelDat::content($version);
        $broken = RealLevelDat::withoutDimensions($original, $missingDimensions);

        $repairedDimensions = LevelDat::readDimensions(new Creabit($broken)->repair());

        $originalDimensions = LevelDat::readDimensions($original);
        foreach ($missingDimensions as $dimensionName) {
            $this->assertSame(
                RealLevelDat::typedValues($originalDimensions->getCompound($dimensionName)),
                RealLevelDat::typedValues($repairedDimensions->getCompound($dimensionName)),
                $dimensionName
            );
        }
    }

    /**
     * @param string $version
     * @throws Exception
     */
    #[DataProvider("repairableVersions")]
    public function testRepairedRealLevelDatHasNothingLeftToRepair(string $version): void
    {
        $broken = RealLevelDat::withoutDimensions(
            RealLevelDat::content($version),
            [DimensionName::NETHER->value, DimensionName::END->value]
        );
        $repaired = new Creabit(new Creabit($broken)->repair());

        $this->expectException(NothingToRepairException::class);

        $repaired->repair();
    }

    /**
     * @param string $version
     * @throws Exception
     */
    #[DataProvider("repairableVersions")]
    public function testRealLevelDatWithAllDimensionsHasNothingToRepair(string $version): void
    {
        $creabit = new Creabit(RealLevelDat::content($version));

        $this->expectException(NothingToRepairException::class);

        $creabit->repair();
    }

    /**
     * @param string $version
     * @throws Exception
     */
    #[DataProvider("versionsBeforeWorldGenSettings")]
    public function testConstructorThrowsForRealLevelDatFromBeforeMinecraft1_16(string $version): void
    {
        $levelDat = RealLevelDat::content($version);

        $this->expectException(InvalidLevelDatException::class);
        $this->expectExceptionMessage(
            'The level.dat has no "WorldGenSettings" compound tag in "Data", '
            . 'worlds from Minecraft versions before 1.16 cannot be repaired'
        );

        new Creabit($levelDat);
    }

    /**
     * Minecraft 26.1 and newer store the world generation settings in data/minecraft/world_gen_settings.dat
     *
     * @param string $version
     * @throws Exception
     */
    #[DataProvider("versionsWithWorldGenSettingsDat")]
    public function testConstructorThrowsForRealLevelDatFromMinecraft26_1On(string $version): void
    {
        $levelDat = RealLevelDat::content($version);

        $this->expectException(InvalidLevelDatException::class);
        $this->expectExceptionMessage(
            'The level.dat has no "WorldGenSettings" compound tag in "Data", '
            . 'Minecraft 26.1 and newer store the world generation settings in data/minecraft/world_gen_settings.dat, '
            . 'which creabit cannot repair yet'
        );

        new Creabit($levelDat);
    }
}
