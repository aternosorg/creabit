<?php

namespace Aternos\Creabit\Tests\Support;

use Aternos\Creabit\Enums\DimensionName;
use Aternos\Nbt\Tag\CompoundTag;
use Exception;

/**
 * Builds level.dat files in memory and reads or removes their dimensions
 */
class LevelDat
{
    public const int SEED = 4815162342;

    /**
     * The overworld dimension as Minecraft 1.19 writes it
     *
     * @return CompoundTag
     * @throws Exception
     */
    public static function overworld(): CompoundTag
    {
        return Nbt::compound([
            "type" => "minecraft:overworld",
            "generator" => [
                "type" => "minecraft:noise",
                "settings" => "minecraft:overworld",
                "biome_source" => [
                    "type" => "minecraft:multi_noise",
                    "preset" => "minecraft:overworld",
                ],
            ],
        ]);
    }

    /**
     * The nether dimension as Minecraft 1.19 writes it
     *
     * @return CompoundTag
     * @throws Exception
     */
    public static function nether(): CompoundTag
    {
        return Nbt::compound([
            "type" => "minecraft:the_nether",
            "generator" => [
                "type" => "minecraft:noise",
                "settings" => "minecraft:nether",
                "biome_source" => [
                    "type" => "minecraft:multi_noise",
                    "preset" => "minecraft:nether",
                ],
            ],
        ]);
    }

    /**
     * The end dimension as Minecraft 1.19 writes it
     *
     * @return CompoundTag
     * @throws Exception
     */
    public static function end(): CompoundTag
    {
        return Nbt::compound([
            "type" => "minecraft:the_end",
            "generator" => [
                "type" => "minecraft:noise",
                "settings" => "minecraft:end",
                "biome_source" => [
                    "type" => "minecraft:the_end",
                ],
            ],
        ]);
    }

    /**
     * Gets a dimension as Minecraft 1.19 writes it
     *
     * @param DimensionName $name
     * @return CompoundTag
     * @throws Exception
     */
    public static function vanillaDimension(DimensionName $name): CompoundTag
    {
        return match ($name) {
            DimensionName::OVERWORLD => static::overworld(),
            DimensionName::NETHER => static::nether(),
            DimensionName::END => static::end(),
        };
    }

    /**
     * Builds the content of a level.dat file with dimensions as Minecraft 1.19 writes them
     *
     * @param DimensionName ...$names
     * @return string
     * @throws Exception
     */
    public static function withVanillaDimensions(DimensionName ...$names): string
    {
        $dimensions = [];
        foreach ($names as $name) {
            $dimensions[$name->value] = static::vanillaDimension($name);
        }
        return static::build($dimensions);
    }

    /**
     * Builds the content of a level.dat file
     *
     * @param array<string, CompoundTag> $dimensions dimension tags by dimension name, e.g. "minecraft:overworld"
     * @return string
     * @throws Exception
     */
    public static function build(array $dimensions): string
    {
        return Nbt::write(Nbt::compound([
            "Data" => [
                "LevelName" => "Creabit test world",
                "WorldGenSettings" => [
                    "seed" => static::SEED,
                    "dimensions" => $dimensions,
                ],
            ],
        ]));
    }

    /**
     * Reads the "dimensions" tag of the content of a level.dat file
     *
     * @param string $content
     * @return CompoundTag
     * @throws Exception
     */
    public static function readDimensions(string $content): CompoundTag
    {
        return static::dimensions(Nbt::read($content));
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
        $root = Nbt::read($content);
        static::removeDimensions($root, $dimensionNames);
        return Nbt::write($root);
    }

    /**
     * Removes dimensions from the "dimensions" tag of the root tag of a level.dat
     *
     * @param CompoundTag $root
     * @param string[] $dimensionNames e.g. ["minecraft:the_nether"]
     * @return void
     */
    public static function removeDimensions(CompoundTag $root, array $dimensionNames): void
    {
        $dimensions = static::dimensions($root);
        foreach ($dimensionNames as $dimensionName) {
            $dimensions->delete($dimensionName);
        }
    }

    /**
     * Gets the "dimensions" tag of the root tag of a level.dat
     *
     * @param CompoundTag $root
     * @return CompoundTag
     */
    protected static function dimensions(CompoundTag $root): CompoundTag
    {
        return $root->getCompound("Data")->getCompound("WorldGenSettings")->getCompound("dimensions");
    }
}
