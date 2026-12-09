<?php

namespace Aternos\Creabit;

use Aternos\Nbt\Exception\NbtException;
use Aternos\Nbt\Tag\LongTag;

class Seed
{
    protected int $seed;

    /**
     * @param int $seed
     */
    public function __construct(int $seed)
    {
        $this->seed = $seed;
    }

    /**
     * @return int
     */
    public function getValue(): int
    {
        return $this->seed;
    }

    /**
     * Creates "seed" tag
     *
     * @return LongTag
     * @throws NbtException
     */
    public function createTag():LongTag
    {
        $tag = new LongTag();
        $tag->setValue($this->seed);
        return $tag;
    }
}