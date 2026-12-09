<?php

namespace Aternos\Creabit\Tests;

use Aternos\Nbt\IO\Reader\GZipCompressedStringReader;
use Aternos\Nbt\IO\Writer\GZipCompressedStringWriter;
use Aternos\Nbt\NbtFormat;
use Aternos\Nbt\Tag\CompoundTag;
use Aternos\Nbt\Tag\LongTag;
use Aternos\Nbt\Tag\StringTag;
use Aternos\Nbt\Tag\Tag;
use Exception;
use UnexpectedValueException;

/**
 * Builds and reads gzip compressed level.dat files in memory, so the tests need no binary fixtures
 */
class LevelDat
{
    public const SEED = 4815162342;

    /**
     * The overworld dimension as Minecraft 1.19 writes it
     *
     * @return CompoundTag
     * @throws Exception
     */
    public static function overworld(): CompoundTag
    {
        return static::compound([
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
        return static::compound([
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
        return static::compound([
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
     * Builds the content of a level.dat file
     *
     * @param array<string, CompoundTag> $dimensions dimension tags by dimension name, e.g. "minecraft:overworld"
     * @return string
     * @throws Exception
     */
    public static function build(array $dimensions): string
    {
        return static::write(static::compound([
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
     * Writes a root tag as the content of a level.dat file
     *
     * @param CompoundTag $root
     * @return string
     * @throws Exception
     */
    public static function write(CompoundTag $root): string
    {
        $root->setName("");

        $writer = new GZipCompressedStringWriter()->setFormat(NbtFormat::JAVA_EDITION);
        $root->write($writer);
        return $writer->getStringData();
    }

    /**
     * Reads the root tag of the content of a level.dat file
     *
     * @param string $content
     * @return CompoundTag
     * @throws Exception
     */
    public static function read(string $content): CompoundTag
    {
        $tag = Tag::load(new GZipCompressedStringReader($content, NbtFormat::JAVA_EDITION));
        if (!$tag instanceof CompoundTag) {
            throw new UnexpectedValueException("The root tag of the level.dat is not a compound tag");
        }
        return $tag;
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
        return static::read($content)
            ->getCompound("Data")
            ->getCompound("WorldGenSettings")
            ->getCompound("dimensions");
    }

    /**
     * Converts a compound tag into nested arrays of its values, so tests can compare
     * the content of tags regardless of their name and the order of their children
     *
     * @param CompoundTag $compound
     * @return array<string, mixed>
     */
    public static function toArray(CompoundTag $compound): array
    {
        $values = [];
        foreach ($compound as $name => $tag) {
            $values[$name] = $tag instanceof CompoundTag ? static::toArray($tag) : $tag->getValue();
        }
        return $values;
    }

    /**
     * Builds a compound tag from an array: strings become string tags, ints become long tags
     * and arrays become compound tags
     *
     * @param array<string, string|int|array|Tag> $values
     * @return CompoundTag
     * @throws Exception
     */
    public static function compound(array $values): CompoundTag
    {
        $compound = new CompoundTag();
        foreach ($values as $name => $value) {
            $compound->set($name, match (true) {
                $value instanceof Tag => $value,
                is_array($value) => static::compound($value),
                is_int($value) => new LongTag()->setValue($value),
                is_string($value) => new StringTag()->setValue($value),
            });
        }
        return $compound;
    }
}
