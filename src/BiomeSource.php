<?php

namespace Aternos\Creabit;

use Aternos\Nbt\Exception\NbtException;
use Aternos\Nbt\Tag\CompoundTag;
use Aternos\Nbt\Tag\StringTag;
use Aternos\Creabit\Enums\BiomeSourceType;

class BiomeSource
{
    protected ?Preset $preset = null;

    protected ?Seed $seed = null;

    protected ?Type $type = null;

    /**
     * Overloaded
     */
    protected function __construct()
    {
    }

    /**
     * Constructor
     *
     * @param CompoundTag $tag
     * @return static
     */
    public static function newFromTag(CompoundTag $tag): static
    {
        $biomeSource = new static();
        $type = $tag->getString("type");
        if ($type !== null) {
            $biomeSource->type = Type::newFromTag($type);
        }

        $preset = $tag->getString("preset");
        if ($preset !== null) {
            $biomeSource->preset = Preset::newFromTag($preset);
        }

        $seed = $tag->getLong("seed");
        if ($seed !== null) {
            $biomeSource->seed = new Seed($seed->getValue());
        }

        return $biomeSource;
    }

    /**
     * Constructor
     *
     * @param BiomeSourceType $type
     * @param Seed|null $seed
     * @param Preset|null $preset
     * @return static
     */
    public static function new(BiomeSourceType $type, ?Seed $seed = null, ?Preset $preset = null): static
    {
        $biomeSource = new static();
        $biomeSource->type = Type::newBiomeSourceType($type);
        $biomeSource->seed = $seed;
        $biomeSource->preset = $preset;
        return $biomeSource;
    }

    /**
     * @return Preset|null
     */
    public function getPreset(): ?Preset
    {
        return $this->preset;
    }

    /**
     * @return Type|null
     */
    public function getType(): ?Type
    {
        return $this->type;
    }

    /**
     * @return Seed|null
     */
    public function getSeed(): ?Seed
    {
        return $this->seed;
    }

    /**
     * Creates "biome_source" tag
     *
     * @return CompoundTag
     * @throws NbtException
     */
    public function createTag(): CompoundTag
    {
        $tag = new CompoundTag();
        if ($this->getType() !== null) {
            $tag["type"] = $this->getType()->createTag();
        }
        if ($this->getSeed() !== null) {
            $tag["seed"] = $this->getSeed()->createTag();
        }
        if ($this->getPreset() !== null) {
            $tag["preset"] = new StringTag()->setValue($this->getPreset()->getName());
        }
        return $tag;
    }
}