<?php

namespace Aternos\Creabit\Tests\Support;

use Aternos\Nbt\IO\Reader\GZipCompressedStringReader;
use Aternos\Nbt\IO\Writer\GZipCompressedStringWriter;
use Aternos\Nbt\IO\Writer\StringWriter;
use Aternos\Nbt\NbtFormat;
use Aternos\Nbt\Tag\CompoundTag;
use Aternos\Nbt\Tag\LongTag;
use Aternos\Nbt\Tag\StringTag;
use Aternos\Nbt\Tag\Tag;
use Exception;
use ReflectionClass;
use UnexpectedValueException;

/**
 * Builds, reads, writes and compares NBT tags in memory, independent of what a level.dat contains
 */
class Nbt
{
    /**
     * Reads the root tag of gzip compressed NBT data
     *
     * @param string $content
     * @return CompoundTag
     * @throws Exception
     */
    public static function read(string $content): CompoundTag
    {
        $tag = Tag::load(new GZipCompressedStringReader($content, NbtFormat::JAVA_EDITION));
        if (!$tag instanceof CompoundTag) {
            throw new UnexpectedValueException("The root tag of the NBT data is not a compound tag");
        }
        return $tag;
    }

    /**
     * Writes a root tag as gzip compressed NBT data, with an empty name as Minecraft writes it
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
        $type = new ReflectionClass($tag)->getShortName();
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
