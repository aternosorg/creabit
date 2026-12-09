<?php

namespace Aternos\Creabit;

use Aternos\Creabit\Enums\WorldGenSettingsFile;
use Aternos\Creabit\Exception\InvalidLevelDatException;
use Aternos\Nbt\Tag\CompoundTag;

class WorldGenSettings
{
    protected Seed $seed;

    protected DimensionList $dimensionList;

    /**
     * @param CompoundTag $tag "WorldGenSettings" of a level.dat or "data" of a world_gen_settings.dat
     * @param WorldGenSettingsFile $file the file that the tag is from, which the error messages name
     * @throws InvalidLevelDatException
     */
    public function __construct(CompoundTag $tag, WorldGenSettingsFile $file = WorldGenSettingsFile::LEVEL_DAT)
    {
        $seedTag = $tag->getLong("seed");
        if ($seedTag === null) {
            throw new InvalidLevelDatException(
                'The ' . $file->getFileName() . ' has no "seed" long tag in "' . $file->getCompoundName() . '"'
            );
        }
        $dimensionsTag = $tag->getCompound("dimensions");
        if ($dimensionsTag === null) {
            throw new InvalidLevelDatException(
                'The ' . $file->getFileName() . ' has no "dimensions" compound tag'
                . ' in "' . $file->getCompoundName() . '"'
            );
        }
        $this->seed = new Seed($seedTag->getValue());
        $this->dimensionList = new DimensionList($dimensionsTag, $file);
    }

    /**
     * @return DimensionList
     */
    public function getDimensionList(): DimensionList
    {
        return $this->dimensionList;
    }

    /**
     * @return Seed
     */
    public function getSeed(): Seed
    {
        return $this->seed;
    }
}