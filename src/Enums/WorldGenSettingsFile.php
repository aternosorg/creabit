<?php

namespace Aternos\Creabit\Enums;

/**
 * The file of a world that holds the world generation settings with the seed and the dimensions
 */
enum WorldGenSettingsFile
{
    /**
     * The level.dat up to Minecraft 1.21.11, which holds them in "Data.WorldGenSettings"
     */
    case LEVEL_DAT;

    /**
     * The data/minecraft/world_gen_settings.dat from Minecraft 26.1 on, which holds them in "data"
     */
    case WORLD_GEN_SETTINGS_DAT;

    /**
     * @return string the name of the file, e.g. "level.dat"
     */
    public function getFileName(): string
    {
        return match ($this) {
            self::LEVEL_DAT => "level.dat",
            self::WORLD_GEN_SETTINGS_DAT => "world_gen_settings.dat",
        };
    }

    /**
     * @return string the name of the compound tag that holds the seed and the dimensions, e.g. "WorldGenSettings"
     */
    public function getCompoundName(): string
    {
        return match ($this) {
            self::LEVEL_DAT => "WorldGenSettings",
            self::WORLD_GEN_SETTINGS_DAT => "data",
        };
    }
}
