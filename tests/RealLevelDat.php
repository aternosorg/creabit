<?php

namespace Aternos\Creabit\Tests;

use Aternos\Nbt\IO\Writer\GZipCompressedStringWriter;
use Aternos\Nbt\IO\Writer\StringWriter;
use Aternos\Nbt\NbtFormat;
use Aternos\Nbt\Tag\CompoundTag;
use Aternos\Nbt\Tag\Tag;
use Exception;

/**
 * Reads the level.dat files that Minecraft servers wrote, see tests/Fixtures/README.md
 */
class RealLevelDat
{
    /**
     * The first Minecraft version that stores the dimensions in "WorldGenSettings" of the level.dat
     */
    public const string FIRST_VERSION_WITH_WORLD_GEN_SETTINGS = "1.16";

    /**
     * The first Minecraft version that stores the dimensions in data/minecraft/world_gen_settings.dat
     */
    public const string FIRST_VERSION_WITH_WORLD_GEN_SETTINGS_DAT = "26.1";

    /**
     * Gets the Minecraft versions of all fixtures, oldest first
     *
     * @return string[] e.g. ["1.15.2", "1.16", "1.16.1"]
     */
    public static function versions(): array
    {
        $versions = [];
        foreach (scandir(__DIR__ . "/Fixtures") as $name) {
            if (is_file(__DIR__ . "/Fixtures/" . $name . "/level.dat")) {
                $versions[] = $name;
            }
        }
        usort($versions, version_compare(...));
        return $versions;
    }

    /**
     * Gets the Minecraft versions of the fixtures that store the dimensions in the level.dat, so creabit can repair them
     *
     * @return string[]
     */
    public static function repairableVersions(): array
    {
        return array_values(array_filter(
            static::versions(),
            fn(string $version) => version_compare($version, static::FIRST_VERSION_WITH_WORLD_GEN_SETTINGS, ">=")
                && version_compare($version, static::FIRST_VERSION_WITH_WORLD_GEN_SETTINGS_DAT, "<")
        ));
    }

    /**
     * Gets the Minecraft versions of the fixtures from before 1.16, which have no "WorldGenSettings"
     *
     * @return string[]
     */
    public static function versionsBeforeWorldGenSettings(): array
    {
        return array_values(array_filter(
            static::versions(),
            fn(string $version) => version_compare($version, static::FIRST_VERSION_WITH_WORLD_GEN_SETTINGS, "<")
        ));
    }

    /**
     * Gets the Minecraft versions of the fixtures from 26.1 on, which store the dimensions in world_gen_settings.dat
     *
     * @return string[]
     */
    public static function versionsWithWorldGenSettingsDat(): array
    {
        return array_values(array_filter(
            static::versions(),
            fn(string $version) => version_compare($version, static::FIRST_VERSION_WITH_WORLD_GEN_SETTINGS_DAT, ">=")
        ));
    }

    /**
     * Wraps versions for a data provider, keyed by the version
     *
     * @param string[] $versions
     * @return array<string, array{string}>
     */
    public static function asDataSets(array $versions): array
    {
        $dataSets = [];
        foreach ($versions as $version) {
            $dataSets[$version] = [$version];
        }
        return $dataSets;
    }

    /**
     * Reads the content of the level.dat file of a Minecraft version
     *
     * @param string $version e.g. "1.21.11"
     * @return string
     */
    public static function content(string $version): string
    {
        return file_get_contents(__DIR__ . "/Fixtures/" . $version . "/level.dat");
    }

    /**
     * Removes dimensions from the content of a level.dat file
     *
     * @param string $content
     * @param string[] $dimensionNames e.g. ["minecraft:the_nether"]
     * @return string
     * @throws Exception
     */
    public static function withoutDimensions(string $content, array $dimensionNames): string
    {
        $root = LevelDat::read($content);
        static::removeDimensions($root, $dimensionNames);

        $writer = new GZipCompressedStringWriter()->setFormat(NbtFormat::JAVA_EDITION);
        $root->write($writer);
        return $writer->getStringData();
    }

    /**
     * Removes dimensions from the "dimensions" tag of a root tag
     *
     * @param CompoundTag $root
     * @param string[] $dimensionNames e.g. ["minecraft:the_nether"]
     * @return void
     */
    public static function removeDimensions(CompoundTag $root, array $dimensionNames): void
    {
        $dimensions = $root->getCompound("Data")->getCompound("WorldGenSettings")->getCompound("dimensions");
        foreach ($dimensionNames as $dimensionName) {
            $dimensions->delete($dimensionName);
        }
    }

    /**
     * Writes a tag as uncompressed NBT, so tests can compare tags including the type and order of all children
     *
     * @param CompoundTag $tag
     * @return string
     * @throws Exception
     */
    public static function uncompressed(CompoundTag $tag): string
    {
        $writer = new StringWriter()->setFormat(NbtFormat::JAVA_EDITION);
        $tag->write($writer);
        return $writer->getStringData();
    }

    /**
     * Converts a tag into nested arrays that keep the type of every tag, sorted by name,
     * so tests can compare tags regardless of the order of their children, which Minecraft ignores
     *
     * A string tag "minecraft:noise" becomes ["StringTag" => "minecraft:noise"],
     * a compound tag becomes ["CompoundTag" => [name => converted child, ...]].
     *
     * @param Tag $tag
     * @return array<string, mixed>
     */
    public static function typedValues(Tag $tag): array
    {
        $type = new \ReflectionClass($tag)->getShortName();
        if (!($tag instanceof CompoundTag)) {
            return [$type => $tag->getValue()];
        }
        $children = [];
        foreach ($tag as $name => $child) {
            $children[$name] = static::typedValues($child);
        }
        ksort($children);
        return [$type => $children];
    }
}
