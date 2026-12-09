<?php

namespace Aternos\Creabit;

use Aternos\Creabit\Exception\InvalidLevelDatException;
use Aternos\Nbt\Tag\CompoundTag;
use Aternos\Creabit\Enums\DimensionName;
use Aternos\Creabit\Enums\DimensionType;
use Aternos\Creabit\Enums\WorldGenSettingsFile;

class DimensionList
{
    /**
     * @var Dimension[]
     */
    protected array $dimensions = [];

    /**
     * @param CompoundTag $tag the "dimensions" tag
     * @param WorldGenSettingsFile $file the file that the tag is from, which the error messages name
     * @throws InvalidLevelDatException
     */
    public function __construct(CompoundTag $tag, WorldGenSettingsFile $file = WorldGenSettingsFile::LEVEL_DAT)
    {
        foreach ($tag as $tagName => $tagValue) {
            if (!($tagValue instanceof CompoundTag)) {
                throw new InvalidLevelDatException(
                    'The dimension "' . $tagName . '" in "dimensions" of the ' . $file->getFileName()
                    . ' is no compound tag'
                );
            }
            $dimension = Dimension::newFromTag($tagName, $tagValue);
            $this->dimensions[$tagName] = $dimension;
        }
    }

    /**
     * @param DimensionName $name
     * @return bool
     */
    public function hasDimension(DimensionName $name): bool
    {
        return isset($this->dimensions[$name->value]);
    }

    /**
     * @param Dimension $dimension
     * @return void
     */
    public function addDimension(Dimension $dimension): void
    {
        $this->dimensions[$dimension->getName()] = $dimension;
    }

    /**
     * @return Dimension[]
     */
    public function getDimensions(): array
    {
        return $this->dimensions;
    }

    /**
     * @param DimensionType $type
     * @return Dimension|null
     */
    public function getDimensionByType(DimensionType $type): ?Dimension
    {
        foreach ($this->getDimensions() as $dimension) {
            if ($dimension->getType()?->getName() === $type->value) {
                return $dimension;
            }
        }
        return null;
    }

    /**
     * @param DimensionName $name
     * @return Dimension|null
     */
    public function getDimensionByName(DimensionName $name): ?Dimension
    {
        return $this->getDimensions()[$name->value] ?? null;
    }
}