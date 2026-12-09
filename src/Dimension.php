<?php

namespace Aternos\Creabit;

use Aternos\Nbt\Exception\NbtException;
use Aternos\Nbt\Tag\CompoundTag;
use Aternos\Creabit\Enums\BiomeSourceType;
use Aternos\Creabit\Enums\DimensionFormat;
use Aternos\Creabit\Enums\DimensionType;
use Aternos\Creabit\Enums\GeneratorType;
use Aternos\Creabit\Enums\SettingsType;

class Dimension
{
    protected string $name;

    protected ?Type $type = null;

    protected ?Generator $generator = null;

    /**
     * Overloaded
     */
    protected function __construct()
    {
    }

    /**
     * Constructor
     *
     * @param string $name
     * @param DimensionType $dimensionType
     * @param GeneratorType $generatorType
     * @param SettingsType $settingsType
     * @param BiomeSourceType $biomeSourceType
     * @param Seed|null $seed the seed of the generator
     * @param Preset|null $preset
     * @param Seed|null $biomeSourceSeed the seed of the biome source
     * @return static
     */
    public static function new(
        string          $name,
        DimensionType   $dimensionType,
        GeneratorType   $generatorType,
        SettingsType    $settingsType,
        BiomeSourceType $biomeSourceType,
        ?Seed           $seed = null,
        ?Preset         $preset = null,
        ?Seed           $biomeSourceSeed = null
    ): static
    {
        $dimension = new static();
        $dimension->setName($name);
        $dimension->setGenerator(
            Generator::new(
                $generatorType,
                $settingsType,
                $biomeSourceType,
                $seed,
                $preset,
                $biomeSourceSeed
            )
        );
        $dimension->setType(Type::newDimensionType($dimensionType));
        return $dimension;
    }

    /**
     * Constructor
     *
     * @param string $name
     * @param CompoundTag $tag
     * @return static
     */
    public static function newFromTag(string $name, CompoundTag $tag): static
    {
        $dimension = new static();
        $dimension->name = $name;
        $generatorTag = $tag->getCompound("generator");
        if ($generatorTag !== null) {
            $dimension->generator = Generator::newFromTag($generatorTag);
        }
        $typeTag = $tag->getString("type");
        if ($typeTag !== null) {
            $dimension->type = Type::newFromTag($typeTag);
        }
        return $dimension;
    }

    /**
     * Constructor Nether
     *
     * @param Seed $seed the seed of the world
     * @param DimensionFormat $format the format of the Minecraft version of the world
     * @return static
     */
    public static function newNether(Seed $seed, DimensionFormat $format): static
    {
        return static::new(
            DimensionType::NETHER->value,
            DimensionType::NETHER,
            GeneratorType::NOISE,
            SettingsType::NETHER,
            BiomeSourceType::MULTI_NOISE,
            $format->writesGeneratorSeed() ? $seed : null,
            Preset::new("minecraft:nether"),
            $format->writesBiomeSourceSeed(BiomeSourceType::MULTI_NOISE) ? $seed : null
        );
    }

    /**
     * Constructor End
     *
     * @param Seed $seed the seed of the world
     * @param DimensionFormat $format the format of the Minecraft version of the world
     * @return static
     */
    public static function newEnd(Seed $seed, DimensionFormat $format): static
    {
        return static::new(
            DimensionType::END->value,
            DimensionType::END,
            GeneratorType::NOISE,
            SettingsType::END,
            BiomeSourceType::END,
            $format->writesGeneratorSeed() ? $seed : null,
            null,
            $format->writesBiomeSourceSeed(BiomeSourceType::END) ? $seed : null
        );
    }

    /**
     * @return string
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * @param string $name
     * @return void
     */
    public function setName(string $name): void
    {
        $this->name = $name;
    }

    /**
     * @return Type|null
     */
    public function getType(): ?Type
    {
        return $this->type;
    }

    /**
     * @param Type $type
     * @return void
     */
    public function setType(Type $type): void
    {
        $this->type = $type;
    }

    /**
     * @return Generator|null
     */
    public function getGenerator(): ?Generator
    {
        return $this->generator;
    }

    /**
     * @param Generator $generator
     * @return void
     */
    public function setGenerator(Generator $generator): void
    {
        $this->generator = $generator;
    }

    /**
     * @return Seed|null
     */
    public function getSeed(): ?Seed
    {
        return $this->generator?->getSeed();
    }

    /**
     * Creates "dimension" tag
     *
     * @return CompoundTag
     * @throws NbtException
     */
    public function createTag(): CompoundTag
    {
        $tag = new CompoundTag();
        if ($this->getGenerator() !== null) {
            $tag["generator"] = $this->getGenerator()->createTag();
        }
        if ($this->getType() !== null) {
            $tag["type"] = $this->getType()->createTag();
        }
        return $tag;
    }
}