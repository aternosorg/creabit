<?php

namespace Aternos\Creabit\Tests\Support;

use Aternos\Nbt\Tag\CompoundTag;
use Exception;

/**
 * Assertions for test cases that compare NBT tags and level.dat files
 */
trait NbtAssertions
{
    /**
     * Asserts that two tags have the same children with the same types and values, in any order
     *
     * @param CompoundTag $expected
     * @param CompoundTag $actual
     * @param string $message
     * @return void
     */
    public static function assertSameTag(CompoundTag $expected, CompoundTag $actual, string $message = ""): void
    {
        static::assertSame(Nbt::typedValues($expected), Nbt::typedValues($actual), $message);
    }

    /**
     * Asserts that two tags are written as exactly the same NBT data, including the order of all children
     *
     * @param CompoundTag $expected
     * @param CompoundTag $actual
     * @param string $message
     * @return void
     * @throws Exception
     */
    public static function assertSameNbt(CompoundTag $expected, CompoundTag $actual, string $message = ""): void
    {
        static::assertSame(Nbt::uncompressed($expected), Nbt::uncompressed($actual), $message);
    }

    /**
     * Asserts the names of the dimensions in the content of a level.dat or world_gen_settings.dat file, in this order
     *
     * @param string[] $expected e.g. ["minecraft:overworld", "minecraft:the_nether"]
     * @param string $levelDat
     * @return void
     * @throws Exception
     */
    public static function assertDimensionNames(array $expected, string $levelDat): void
    {
        static::assertSame($expected, array_keys(iterator_to_array(LevelDat::readDimensions($levelDat))));
    }
}
