<?php

namespace Aternos\Creabit\Enums;

/**
 * How Minecraft writes the generator of a dimension into the level.dat, which differs in where the seed is written
 *
 * Each case is named after the first release version that writes this format.
 */
enum DimensionFormat
{
    /**
     * Writes the seed in the generator and in every biome source
     */
    case MINECRAFT_1_16;

    /**
     * Writes the seed in the generator and in the biome source of the end
     */
    case MINECRAFT_1_18;

    /**
     * Writes no seed in the dimensions, only in "WorldGenSettings"
     */
    case MINECRAFT_1_19;

    /**
     * The data version of Minecraft 1.18
     */
    protected const int DATA_VERSION_1_18 = 2860;

    /**
     * The data version of Minecraft 1.19
     */
    protected const int DATA_VERSION_1_19 = 3105;

    /**
     * Gets the format that the Minecraft version with this data version writes
     *
     * Without a data version, the newest format is used.
     *
     * @param int|null $dataVersion the "DataVersion" of the level.dat
     * @return self
     */
    public static function fromDataVersion(?int $dataVersion): self
    {
        if ($dataVersion === null || $dataVersion >= self::DATA_VERSION_1_19) {
            return self::MINECRAFT_1_19;
        }
        if ($dataVersion >= self::DATA_VERSION_1_18) {
            return self::MINECRAFT_1_18;
        }
        return self::MINECRAFT_1_16;
    }

    /**
     * @return bool whether the seed is written in the generator of a dimension
     */
    public function writesGeneratorSeed(): bool
    {
        return $this !== self::MINECRAFT_1_19;
    }

    /**
     * @param BiomeSourceType $biomeSourceType
     * @return bool whether the seed is written in a biome source of this type
     */
    public function writesBiomeSourceSeed(BiomeSourceType $biomeSourceType): bool
    {
        return match ($this) {
            self::MINECRAFT_1_16 => true,
            self::MINECRAFT_1_18 => $biomeSourceType === BiomeSourceType::END,
            self::MINECRAFT_1_19 => false,
        };
    }
}
