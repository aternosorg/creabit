<?php

namespace Aternos\Creabit;

use Aternos\Nbt\Exception\NbtException;
use Aternos\Nbt\IO\Reader\GZipCompressedStringReader;
use Aternos\Nbt\IO\Writer\GZipCompressedStringWriter;
use Aternos\Nbt\NbtFormat;
use Aternos\Nbt\Tag\CompoundTag;
use Aternos\Nbt\Tag\Tag;
use Aternos\Creabit\Enums\DimensionName;
use Aternos\Creabit\Enums\DimensionType;
use Aternos\Creabit\Exception\InvalidLevelDatException;
use Aternos\Creabit\Exception\NothingToRepairException;


class Creabit
{
    protected CompoundTag $rootTag;

    protected Data $data;

    /**
     * @param string $fileContent
     * @throws InvalidLevelDatException
     */
    public function __construct(string $fileContent)
    {
        try {
            $reader = new GZipCompressedStringReader($fileContent, NbtFormat::JAVA_EDITION);
            $tag = Tag::load($reader);
        } catch (NbtException $exception) {
            throw new InvalidLevelDatException(
                "The level.dat cannot be read as GZip compressed NBT data: " . $exception->getMessage(),
                previous: $exception
            );
        }
        if (!($tag instanceof CompoundTag)) {
            throw new InvalidLevelDatException("The root tag of the level.dat must be a compound tag, but is a " . $tag->getType()->getName());
        }
        $this->rootTag = $tag;
        $this->data = new Data($this->rootTag->getCompound("Data"));
    }

    /**
     * @return void
     * @throws NbtException
     */
    protected function updateDimensionsTag(): void
    {
        $this->rootTag->getCompound("Data")
            ->getCompound("WorldGenSettings")
            ->set("dimensions", $this->data->getWorldGenSettings()->getDimensionList()->createTag());
    }

    /**
     * @param DimensionType $type
     * @return Dimension|null
     */
    public function getDimensionByType(DimensionType $type): ?Dimension
    {
        return $this->data->getWorldGenSettings()->getDimensionList()->getDimensionByType($type);
    }


    /**
     * @param DimensionName $name
     * @return Dimension|null
     */
    public function getDimensionByName(DimensionName $name): ?Dimension
    {
        return $this->data->getWorldGenSettings()->getDimensionList()->getDimensionByName($name);
    }

    /**
     * @param DimensionName $name
     * @return bool
     */
    public function hasDimension(DimensionName $name): bool
    {
        return $this->data->getWorldGenSettings()->getDimensionList()->hasDimension($name);
    }

    /**
     * @return Dimension[]
     */
    public function getDimensions(): array
    {
        return $this->data->getWorldGenSettings()->getDimensionList()->getDimensions();
    }

    /**
     * @param Dimension $dimension
     * @return void
     */
    public function addDimension(Dimension $dimension): void
    {
        $this->data->getWorldGenSettings()->getDimensionList()->addDimension($dimension);
    }

    /**
     * @return string
     * @throws NothingToRepairException
     * @throws NbtException
     */
    public function repair(): string
    {
        if ($this->hasDimension(DimensionName::NETHER) && $this->hasDimension(DimensionName::END)){
            throw new NothingToRepairException("The level.dat already contains the nether and the end dimension");
        }
        if (!$this->hasDimension(DimensionName::NETHER)) {
            $this->addDimension(Dimension::newNether($this->data->getWorldGenSettings()->getSeed()));
        }
        if (!$this->hasDimension(DimensionName::END)) {
            $this->addDimension(Dimension::newEnd($this->data->getWorldGenSettings()->getSeed()));
        }
        $this->updateDimensionsTag();
        $writer = new GZipCompressedStringWriter()->setFormat(NbtFormat::JAVA_EDITION);
        $this->rootTag->write($writer);
        return $writer->getStringData();
    }
}
