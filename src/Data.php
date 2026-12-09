<?php

namespace Aternos\Creabit;

use Aternos\Creabit\Exception\InvalidLevelDatException;
use Aternos\Nbt\Tag\CompoundTag;

class Data
{
    /**
     * The data version of Minecraft 1.16, the first version with "WorldGenSettings" in the level.dat
     */
    protected const int DATA_VERSION_1_16 = 2566;

    protected WorldGenSettings $worldGenSettings;

    protected ?int $dataVersion;

    /**
     * @param CompoundTag $tag
     * @throws InvalidLevelDatException
     */
    public function __construct(CompoundTag $tag)
    {
        $worldGenSettingsTag = $tag->getCompound("WorldGenSettings");
        if ($worldGenSettingsTag === null) {
            throw new InvalidLevelDatException(
                'The level.dat has no "WorldGenSettings" compound tag in "Data", '
                . static::getReasonForMissingWorldGenSettings($tag)
            );
        }
        $this->worldGenSettings = new WorldGenSettings($worldGenSettingsTag);
        $this->dataVersion = $tag->getInt("DataVersion")?->getValue();
    }

    /**
     * @return int|null the "DataVersion" of the level.dat, which identifies the Minecraft version that wrote it
     */
    public function getDataVersion(): ?int
    {
        return $this->dataVersion;
    }

    /**
     * Explains a missing "WorldGenSettings" tag by the Minecraft version that wrote the level.dat
     *
     * Before 1.16 the level.dat had no "WorldGenSettings", from 26.1 on it moved into its own file,
     * which creabit repairs instead.
     * Level.dat files without a data version are from versions before 1.9.
     *
     * @param CompoundTag $tag
     * @return string
     */
    protected static function getReasonForMissingWorldGenSettings(CompoundTag $tag): string
    {
        $dataVersion = $tag->getInt("DataVersion")?->getValue();
        if ($dataVersion === null || $dataVersion < static::DATA_VERSION_1_16) {
            return "worlds from Minecraft versions before 1.16 cannot be repaired";
        }
        return "Minecraft 26.1 and newer store the world generation settings in data/minecraft/world_gen_settings.dat, "
            . "repair that file instead";
    }

    /**
     * @return WorldGenSettings
     */
    public function getWorldGenSettings(): WorldGenSettings
    {
        return $this->worldGenSettings;
    }
}