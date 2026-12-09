<?php

namespace Aternos\Creabit\Tests\Unit;

use Aternos\Creabit\Creabit;
use Aternos\Creabit\Enums\DimensionName;
use Aternos\Creabit\Enums\WorldGenSettingsFile;
use Aternos\Creabit\Exception\InvalidLevelDatException;
use Aternos\Creabit\Tests\Support\LevelDat;
use Aternos\Creabit\Tests\Support\Nbt;
use Exception;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

class CreabitValidationTest extends TestCase
{
    /**
     * @throws Exception
     */
    #[TestDox('Constructor throws on data that is no NBT file')]
    public function testConstructorThrowsOnDataThatIsNoNbtFile(): void
    {
        $this->expectException(InvalidLevelDatException::class);
        $this->expectExceptionMessage(
            "The level.dat or world_gen_settings.dat cannot be read as GZip compressed NBT data"
        );

        new Creabit("not a level.dat");
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function levelDatsWithMissingTags(): array
    {
        $dimensions = [DimensionName::OVERWORLD->value => ["type" => "minecraft:overworld"]];
        return [
            "no Data and no data" => [
                ["LevelName" => "Creabit test world"],
                'The file has neither a "Data" compound tag like a level.dat '
                . 'nor a "data" compound tag with "seed" or "dimensions" like a world_gen_settings.dat',
            ],
            "data without seed and dimensions like other files in data/minecraft" => [
                ["data" => ["Objectives" => ["example" => "dummy"]]],
                'The file has neither a "Data" compound tag like a level.dat '
                . 'nor a "data" compound tag with "seed" or "dimensions" like a world_gen_settings.dat',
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
    #[TestDox('Constructor throws on level.dat with $_dataName')]
    public function testConstructorThrowsOnLevelDatWithMissingTag(array $root, string $expectedMessage): void
    {
        $levelDat = Nbt::write(Nbt::compound($root));

        $this->expectException(InvalidLevelDatException::class);
        $this->expectExceptionMessage($expectedMessage);

        new Creabit($levelDat);
    }

    /**
     * @param WorldGenSettingsFile $expected
     * @throws Exception
     */
    #[TestDox('Get file recognizes $expected')]
    #[TestWith([WorldGenSettingsFile::LEVEL_DAT])]
    #[TestWith([WorldGenSettingsFile::WORLD_GEN_SETTINGS_DAT])]
    public function testGetFileRecognizesTheFileThatWasRead(WorldGenSettingsFile $expected): void
    {
        $dimensions = [DimensionName::OVERWORLD->value => LevelDat::overworld()];
        $content = match ($expected) {
            WorldGenSettingsFile::LEVEL_DAT => LevelDat::build($dimensions),
            WorldGenSettingsFile::WORLD_GEN_SETTINGS_DAT => LevelDat::buildWorldGenSettingsDat($dimensions),
        };

        $this->assertSame($expected, new Creabit($content)->getFile());
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function worldGenSettingsDatsWithMissingTags(): array
    {
        $dimensions = [DimensionName::OVERWORLD->value => ["type" => "minecraft:overworld"]];
        return [
            "no seed" => [
                ["data" => ["dimensions" => $dimensions]],
                'The world_gen_settings.dat has no "seed" long tag in "data"',
            ],
            "no dimensions" => [
                ["data" => ["seed" => LevelDat::SEED]],
                'The world_gen_settings.dat has no "dimensions" compound tag in "data"',
            ],
            "dimensions of the wrong type" => [
                ["data" => ["seed" => LevelDat::SEED, "dimensions" => "minecraft:overworld"]],
                'The world_gen_settings.dat has no "dimensions" compound tag in "data"',
            ],
            "dimension of the wrong type" => [
                ["data" => ["seed" => LevelDat::SEED, "dimensions" => ["example:broken" => "minecraft:overworld"]]],
                'The dimension "example:broken" in "dimensions" of the world_gen_settings.dat is no compound tag',
            ],
        ];
    }

    /**
     * @param array<string, mixed> $root
     * @param string $expectedMessage
     * @throws Exception
     */
    #[DataProvider("worldGenSettingsDatsWithMissingTags")]
    #[TestDox('Constructor throws on world_gen_settings.dat with $_dataName')]
    public function testConstructorThrowsOnWorldGenSettingsDatWithMissingTag(array $root, string $expectedMessage): void
    {
        $worldGenSettingsDat = Nbt::write(Nbt::compound($root));

        $this->expectException(InvalidLevelDatException::class);
        $this->expectExceptionMessage($expectedMessage);

        new Creabit($worldGenSettingsDat);
    }
}
