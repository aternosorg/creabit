<?php

namespace Aternos\Creabit;

use Aternos\Nbt\Exception\NbtException;
use Aternos\Nbt\IO\Reader\GZipCompressedStringReader;
use Aternos\Nbt\IO\Writer\GZipCompressedStringWriter;
use Aternos\Nbt\NbtFormat;
use Aternos\Nbt\Tag\CompoundTag;
use Aternos\Nbt\Tag\Tag;
use Aternos\Creabit\Enums\DimensionFormat;
use Aternos\Creabit\Enums\DimensionName;
use Aternos\Creabit\Enums\DimensionType;
use Aternos\Creabit\Enums\WorldGenSettingsFile;
use Aternos\Creabit\Exception\InvalidLevelDatException;
use Aternos\Creabit\Exception\NothingToRepairException;

/**
 * Adds missing nether and end dimensions to the file of a world that holds the dimensions
 *
 * Up to Minecraft 1.21.11 this is the level.dat, from 26.1 on data/minecraft/world_gen_settings.dat.
 * creabit recognizes the file by its content.
 */
class Creabit
{
    protected CompoundTag $rootTag;

    protected WorldGenSettingsFile $file;

    /**
     * "WorldGenSettings" of a level.dat or "data" of a world_gen_settings.dat
     */
    protected CompoundTag $worldGenSettingsTag;

    protected WorldGenSettings $worldGenSettings;

    protected ?int $dataVersion;

    /**
     * @param string $fileContent the content of a level.dat or world_gen_settings.dat file
     * @throws InvalidLevelDatException
     */
    public function __construct(string $fileContent)
    {
        try {
            $reader = new GZipCompressedStringReader($fileContent, NbtFormat::JAVA_EDITION);
            $tag = Tag::load($reader);
        } catch (NbtException $exception) {
            throw new InvalidLevelDatException(
                "The level.dat or world_gen_settings.dat cannot be read as GZip compressed NBT data: "
                . $exception->getMessage(),
                previous: $exception
            );
        }
        if (!($tag instanceof CompoundTag)) {
            throw new InvalidLevelDatException(
                "The root tag of the file must be a compound tag, but is a " . $tag->getType()->getName()
            );
        }
        $this->rootTag = $tag;

        $levelDataTag = $tag->getCompound("Data");
        if ($levelDataTag !== null) {
            $levelData = new Data($levelDataTag);
            $this->file = WorldGenSettingsFile::LEVEL_DAT;
            $this->worldGenSettingsTag = $levelDataTag->getCompound("WorldGenSettings");
            $this->worldGenSettings = $levelData->getWorldGenSettings();
            $this->dataVersion = $levelData->getDataVersion();
            return;
        }

        $worldGenSettingsTag = $tag->getCompound("data");
        if ($worldGenSettingsTag !== null && static::isWorldGenSettingsTag($worldGenSettingsTag)) {
            $this->file = WorldGenSettingsFile::WORLD_GEN_SETTINGS_DAT;
            $this->worldGenSettingsTag = $worldGenSettingsTag;
            $this->worldGenSettings = new WorldGenSettings($worldGenSettingsTag, $this->file);
            $this->dataVersion = $tag->getInt("DataVersion")?->getValue();
            return;
        }

        throw new InvalidLevelDatException(
            'The file has neither a "Data" compound tag like a level.dat '
            . 'nor a "data" compound tag with "seed" or "dimensions" like a world_gen_settings.dat'
        );
    }

    /**
     * Tells the "data" tag of a world_gen_settings.dat apart from the "data" tag of the other files
     * in data/minecraft, e.g. scoreboard.dat
     *
     * One of the two tags is enough, so a world_gen_settings.dat that lacks the other one
     * gets an error message that names the missing tag.
     *
     * @param CompoundTag $dataTag the "data" tag in the root tag of the file
     * @return bool whether the tag has "seed" or "dimensions"
     */
    protected static function isWorldGenSettingsTag(CompoundTag $dataTag): bool
    {
        return $dataTag->get("seed") !== null || $dataTag->get("dimensions") !== null;
    }

    /**
     * @return WorldGenSettingsFile the file that creabit read, which repair() writes again
     */
    public function getFile(): WorldGenSettingsFile
    {
        return $this->file;
    }

    /**
     * Adds the tag of a dimension to the "dimensions" tag of the file
     *
     * Only the new dimension is written, so the tags of existing dimensions keep fields that creabit does not know,
     * e.g. the settings of a flat world.
     *
     * @param Dimension $dimension
     * @return void
     * @throws NbtException
     */
    protected function addDimensionTag(Dimension $dimension): void
    {
        $this->worldGenSettingsTag
            ->getCompound("dimensions")
            ->set($dimension->getName(), $dimension->createTag());
    }

    /**
     * @param DimensionType $type
     * @return Dimension|null
     */
    public function getDimensionByType(DimensionType $type): ?Dimension
    {
        return $this->worldGenSettings->getDimensionList()->getDimensionByType($type);
    }


    /**
     * @param DimensionName $name
     * @return Dimension|null
     */
    public function getDimensionByName(DimensionName $name): ?Dimension
    {
        return $this->worldGenSettings->getDimensionList()->getDimensionByName($name);
    }

    /**
     * @param DimensionName $name
     * @return bool
     */
    public function hasDimension(DimensionName $name): bool
    {
        return $this->worldGenSettings->getDimensionList()->hasDimension($name);
    }

    /**
     * @return Dimension[]
     */
    public function getDimensions(): array
    {
        return $this->worldGenSettings->getDimensionList()->getDimensions();
    }

    /**
     * @param Dimension $dimension
     * @return void
     */
    public function addDimension(Dimension $dimension): void
    {
        $this->worldGenSettings->getDimensionList()->addDimension($dimension);
    }

    /**
     * Adds the missing nether and end dimensions
     *
     * @return string the repaired content of the file that was given to the constructor
     * @throws NothingToRepairException
     * @throws NbtException
     */
    public function repair(): string
    {
        if ($this->hasDimension(DimensionName::NETHER) && $this->hasDimension(DimensionName::END)){
            throw new NothingToRepairException(
                "The " . $this->file->getFileName() . " already contains the nether and the end dimension"
            );
        }
        $seed = $this->worldGenSettings->getSeed();
        $format = DimensionFormat::fromDataVersion($this->dataVersion);
        if (!$this->hasDimension(DimensionName::NETHER)) {
            $nether = Dimension::newNether($seed, $format);
            $this->addDimension($nether);
            $this->addDimensionTag($nether);
        }
        if (!$this->hasDimension(DimensionName::END)) {
            $end = Dimension::newEnd($seed, $format);
            $this->addDimension($end);
            $this->addDimensionTag($end);
        }
        $writer = new GZipCompressedStringWriter()->setFormat(NbtFormat::JAVA_EDITION);
        $this->rootTag->write($writer);
        return $writer->getStringData();
    }
}
