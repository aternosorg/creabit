<?php

namespace Aternos\Creabit;

use Aternos\Creabit\Exception\InvalidLevelDatException;
use Aternos\Nbt\Tag\CompoundTag;

class WorldGenSettings
{
    protected Seed $seed;

    protected DimensionList $dimensionList;

    /**
     * @param CompoundTag $tag
     * @throws InvalidLevelDatException
     */
    public function __construct(CompoundTag $tag)
    {
        $seedTag = $tag->getLong("seed");
        if ($seedTag === null) {
            throw new InvalidLevelDatException('The level.dat has no "seed" long tag in "WorldGenSettings"');
        }
        $dimensionsTag = $tag->getCompound("dimensions");
        if ($dimensionsTag === null) {
            throw new InvalidLevelDatException('The level.dat has no "dimensions" compound tag in "WorldGenSettings"');
        }
        $this->seed = new Seed($seedTag->getValue());
        $this->dimensionList = new DimensionList($dimensionsTag);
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