<?php

namespace Aternos\Creabit\Tests\RealWorld;

use Aternos\Creabit\Creabit;
use Aternos\Creabit\Enums\DimensionFormat;
use Aternos\Creabit\Enums\DimensionName;
use Aternos\Creabit\Exception\InvalidLevelDatException;
use Aternos\Creabit\Exception\NothingToRepairException;
use Aternos\Creabit\Tests\Support\Fixtures;
use Aternos\Creabit\Tests\Support\LevelDat;
use Aternos\Creabit\Tests\Support\Nbt;
use Aternos\Creabit\Tests\Support\NbtAssertions;
use Exception;
use Generator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * Repairs level.dat files that Minecraft servers wrote, see tests/Fixtures/README.md
 *
 * The versions are listed in Fixtures, a new version needs a new folder and an entry there.
 */
class RealLevelDatTest extends TestCase
{
    use NbtAssertions;

    /**
     * @return Generator<string, array{string, string[]}>
     */
    public static function repairableVersionsAndMissingDimensions(): Generator
    {
        $missingDimensions = [
            "nether and end" => [DimensionName::NETHER->value, DimensionName::END->value],
            "nether" => [DimensionName::NETHER->value],
            "end" => [DimensionName::END->value],
        ];
        foreach (Fixtures::repairable() as $version) {
            foreach ($missingDimensions as $description => $dimensionNames) {
                yield $version . " without " . $description => [$version, $dimensionNames];
            }
        }
    }

    /**
     * Every folder in tests/Fixtures must be listed in Fixtures, so its tests run,
     * and every listed version needs a folder
     */
    #[TestDox('Every fixture folder is listed once in Fixtures')]
    public function testEveryFixtureFolderIsListedOnce(): void
    {
        $folders = [];
        foreach (scandir(Fixtures::directory()) as $name) {
            if (is_file(Fixtures::directory() . "/" . $name . "/level.dat")) {
                $folders[] = $name;
            }
        }
        $listed = Fixtures::all();

        $this->assertSame(
            [],
            array_values(array_diff($folders, $listed)),
            "Folders in tests/Fixtures that are not listed in Fixtures"
        );
        $this->assertSame(
            [],
            array_values(array_diff($listed, $folders)),
            "Versions listed in Fixtures without a folder in tests/Fixtures"
        );
        $this->assertSame(array_unique($listed), $listed, "Versions listed more than once in Fixtures");
        $repairable = Fixtures::repairable();
        $this->assertSame(end($repairable), Fixtures::NEWEST_REPAIRABLE, "The newest repairable version in Fixtures");
    }

    /**
     * The format in which creabit writes the dimensions depends on "DataVersion",
     * the data version of every repairable fixture must lead to the format of its list in Fixtures
     *
     * @param string $version
     * @param DimensionFormat $expectedFormat
     * @throws Exception
     */
    #[DataProviderExternal(Fixtures::class, "repairableVersionsWithFormat")]
    #[TestDox('Data version of $version leads to $expectedFormat')]
    public function testDataVersionOfFixtureLeadsToTheFormatOfItsList(
        string $version,
        DimensionFormat $expectedFormat
    ): void
    {
        $dataVersion = Nbt::read(Fixtures::content($version))->getCompound("Data")->getInt("DataVersion")->getValue();

        $this->assertSame($expectedFormat, DimensionFormat::fromDataVersion($dataVersion));
    }

    /**
     * Protects against a fixture in the wrong folder, Minecraft writes its version name since 1.9
     *
     * @param string $version
     * @throws Exception
     */
    #[DataProviderExternal(Fixtures::class, "allVersions")]
    #[TestDox('Fixture of $version is written by Minecraft $version')]
    public function testFixtureIsWrittenByTheVersionOfItsFolder(string $version): void
    {
        $data = Nbt::read(Fixtures::content($version))->getCompound("Data");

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
    #[TestDox('Repair adds missing dimensions to level.dat of $_dataName')]
    public function testRepairAddsMissingDimensionsToRealLevelDat(string $version, array $missingDimensions): void
    {
        $broken = LevelDat::withoutDimensions(Fixtures::content($version), $missingDimensions);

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
    #[TestDox('Repair keeps everything else in level.dat of $_dataName')]
    public function testRepairOfRealLevelDatKeepsEverythingElse(string $version, array $missingDimensions): void
    {
        $broken = LevelDat::withoutDimensions(Fixtures::content($version), $missingDimensions);

        $repaired = Nbt::read(new Creabit($broken)->repair());
        LevelDat::removeDimensions($repaired, $missingDimensions);

        $this->assertSameNbt(Nbt::read($broken), $repaired);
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
    #[TestDox('Repair adds dimensions as Minecraft writes them to level.dat of $_dataName')]
    public function testRepairAddsDimensionsAsMinecraftWritesThem(string $version, array $missingDimensions): void
    {
        $original = Fixtures::content($version);
        $broken = LevelDat::withoutDimensions($original, $missingDimensions);

        $repairedDimensions = LevelDat::readDimensions(new Creabit($broken)->repair());

        $originalDimensions = LevelDat::readDimensions($original);
        foreach ($missingDimensions as $dimensionName) {
            $this->assertSameTag(
                $originalDimensions->getCompound($dimensionName),
                $repairedDimensions->getCompound($dimensionName),
                $dimensionName
            );
        }
    }

    /**
     * @param string $version
     * @throws Exception
     */
    #[DataProviderExternal(Fixtures::class, "repairableVersions")]
    #[TestDox('Repaired level.dat of $version has nothing left to repair')]
    public function testRepairedRealLevelDatHasNothingLeftToRepair(string $version): void
    {
        $broken = LevelDat::withoutDimensions(
            Fixtures::content($version),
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
    #[DataProviderExternal(Fixtures::class, "repairableVersions")]
    #[TestDox('Level.dat of $version with all dimensions has nothing to repair')]
    public function testRealLevelDatWithAllDimensionsHasNothingToRepair(string $version): void
    {
        $creabit = new Creabit(Fixtures::content($version));

        $this->expectException(NothingToRepairException::class);

        $creabit->repair();
    }

    /**
     * @param string $version
     * @throws Exception
     */
    #[DataProviderExternal(Fixtures::class, "versionsBeforeWorldGenSettings")]
    #[TestDox('Constructor throws for level.dat of $version from before Minecraft 1.16')]
    public function testConstructorThrowsForRealLevelDatFromBeforeMinecraft1_16(string $version): void
    {
        $levelDat = Fixtures::content($version);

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
    #[DataProviderExternal(Fixtures::class, "versionsWithWorldGenSettingsDat")]
    #[TestDox('Constructor throws for level.dat of $version from Minecraft 26.1 on')]
    public function testConstructorThrowsForRealLevelDatFromMinecraft26_1On(string $version): void
    {
        $levelDat = Fixtures::content($version);

        $this->expectException(InvalidLevelDatException::class);
        $this->expectExceptionMessage(
            'The level.dat has no "WorldGenSettings" compound tag in "Data", '
            . 'Minecraft 26.1 and newer store the world generation settings in data/minecraft/world_gen_settings.dat, '
            . 'which creabit cannot repair yet'
        );

        new Creabit($levelDat);
    }
}
