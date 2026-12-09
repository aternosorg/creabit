<?php

namespace Aternos\Creabit\Tests\Support;

use Aternos\Creabit\Enums\DimensionFormat;

/**
 * Lists and reads the level.dat and world_gen_settings.dat files that Minecraft servers wrote,
 * see tests/Fixtures/README.md
 *
 * Every folder in tests/Fixtures must be listed in exactly one of the lists below,
 * RealLevelDatTest fails for a folder that is missing in the lists and for a listed version without a folder.
 */
class Fixtures
{
    /**
     * Versions before 1.16, which have no "WorldGenSettings" and no dimensions in the level.dat
     */
    public const array BEFORE_WORLD_GEN_SETTINGS = [
        "1.7.10", "1.8.9", "1.9.4", "1.10.2", "1.11.2", "1.12.2", "1.13.2", "1.14.4", "1.15", "1.15.2",
    ];

    /**
     * Versions that write a "seed" in the generator and in the "biome_source" of all dimensions
     */
    public const array SEEDS_IN_ALL_DIMENSIONS = [
        "1.16", "1.16.1", "1.16.2", "1.16.3", "1.16.4", "1.16.5", "1.17", "1.17.1",
    ];

    /**
     * Versions that write a "seed" in the generator of all dimensions, but in the "biome_source" only of the end
     */
    public const array SEED_IN_END_BIOME_SOURCE = [
        "1.18", "1.18.1", "1.18.2",
    ];

    /**
     * Versions that write no "seed" in the dimensions, only in "WorldGenSettings"
     */
    public const array NO_SEEDS_IN_DIMENSIONS = [
        "1.19", "1.19.1", "1.19.2", "1.19.3", "1.19.4",
        "1.20", "1.20.1", "1.20.2", "1.20.3", "1.20.4", "1.20.5", "1.20.6",
        "1.21", "1.21.1", "1.21.2", "1.21.3", "1.21.4", "1.21.5", "1.21.6", "1.21.7", "1.21.8", "1.21.9",
        "1.21.10", "1.21.11",
    ];

    /**
     * Versions from 26.1 on, which store the dimensions in data/minecraft/world_gen_settings.dat
     *
     * They write the dimensions like the versions in NO_SEEDS_IN_DIMENSIONS.
     */
    public const array WORLD_GEN_SETTINGS_DAT = [
        "26.1", "26.1.1", "26.1.2", "26.2", "26.3", "26.4",
    ];

    /**
     * The newest version that creabit can repair
     */
    public const string NEWEST_REPAIRABLE = "26.4";

    /**
     * The newest version that stores the dimensions in the level.dat
     */
    public const string NEWEST_WITH_DIMENSIONS_IN_LEVEL_DAT = "1.21.11";

    /**
     * Gets all listed versions, oldest first
     *
     * @return string[]
     */
    public static function all(): array
    {
        return array_merge(static::BEFORE_WORLD_GEN_SETTINGS, static::repairable());
    }

    /**
     * Gets the versions that store the dimensions in the level.dat or in the world_gen_settings.dat,
     * so creabit can repair them, oldest first
     *
     * @return string[]
     */
    public static function repairable(): array
    {
        return array_merge(
            static::SEEDS_IN_ALL_DIMENSIONS,
            static::SEED_IN_END_BIOME_SOURCE,
            static::NO_SEEDS_IN_DIMENSIONS,
            static::WORLD_GEN_SETTINGS_DAT
        );
    }

    /**
     * Data provider with all listed versions
     *
     * @return array<string, array{string}>
     */
    public static function allVersions(): array
    {
        return static::asDataSets(static::all());
    }

    /**
     * Data provider with the versions that creabit can repair
     *
     * @return array<string, array{string}>
     */
    public static function repairableVersions(): array
    {
        return static::asDataSets(static::repairable());
    }

    /**
     * Data provider with the versions that creabit can repair and the format in which they write the dimensions
     *
     * @return array<string, array{string, DimensionFormat}>
     */
    public static function repairableVersionsWithFormat(): array
    {
        $versionsByFormat = [
            [DimensionFormat::MINECRAFT_1_16, static::SEEDS_IN_ALL_DIMENSIONS],
            [DimensionFormat::MINECRAFT_1_18, static::SEED_IN_END_BIOME_SOURCE],
            [DimensionFormat::MINECRAFT_1_19, static::NO_SEEDS_IN_DIMENSIONS],
            [DimensionFormat::MINECRAFT_1_19, static::WORLD_GEN_SETTINGS_DAT],
        ];
        $dataSets = [];
        foreach ($versionsByFormat as [$format, $versions]) {
            foreach ($versions as $version) {
                $dataSets[$version] = [$version, $format];
            }
        }
        return $dataSets;
    }

    /**
     * Data provider with the versions before 1.16
     *
     * @return array<string, array{string}>
     */
    public static function versionsBeforeWorldGenSettings(): array
    {
        return static::asDataSets(static::BEFORE_WORLD_GEN_SETTINGS);
    }

    /**
     * Data provider with the versions from 26.1 on
     *
     * @return array<string, array{string}>
     */
    public static function versionsWithWorldGenSettingsDat(): array
    {
        return static::asDataSets(static::WORLD_GEN_SETTINGS_DAT);
    }

    /**
     * Gets the path of the folder that holds a folder with a level.dat for every version,
     * from 26.1 on with a world_gen_settings.dat next to it
     *
     * @return string
     */
    public static function directory(): string
    {
        return dirname(__DIR__) . "/Fixtures";
    }

    /**
     * Reads the content of the level.dat file of a Minecraft version
     *
     * @param string $version e.g. "1.21.11"
     * @return string
     */
    public static function content(string $version): string
    {
        return file_get_contents(static::directory() . "/" . $version . "/level.dat");
    }

    /**
     * Reads the content of the world_gen_settings.dat file of a Minecraft version from 26.1 on
     *
     * @param string $version e.g. "26.1"
     * @return string
     */
    public static function worldGenSettingsDatContent(string $version): string
    {
        return file_get_contents(static::worldGenSettingsDatPath($version));
    }

    /**
     * Gets the path of the world_gen_settings.dat file of a Minecraft version from 26.1 on
     *
     * @param string $version e.g. "26.1"
     * @return string
     */
    public static function worldGenSettingsDatPath(string $version): string
    {
        return static::directory() . "/" . $version . "/world_gen_settings.dat";
    }

    /**
     * Reads the content of the file that holds the dimensions of a Minecraft version, which creabit repairs:
     * the world_gen_settings.dat from 26.1 on, the level.dat before
     *
     * @param string $version e.g. "1.21.11" or "26.1"
     * @return string
     */
    public static function contentWithDimensions(string $version): string
    {
        if (in_array($version, static::WORLD_GEN_SETTINGS_DAT, true)) {
            return static::worldGenSettingsDatContent($version);
        }
        return static::content($version);
    }

    /**
     * Wraps versions for a data provider, keyed by the version
     *
     * @param string[] $versions
     * @return array<string, array{string}>
     */
    protected static function asDataSets(array $versions): array
    {
        $dataSets = [];
        foreach ($versions as $version) {
            $dataSets[$version] = [$version];
        }
        return $dataSets;
    }
}
