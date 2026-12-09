<?php

namespace Aternos\Creabit\Tests;

use Aternos\Creabit\Enums\BiomeSourceType;
use Aternos\Creabit\Enums\DimensionFormat;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class DimensionFormatTest extends TestCase
{
    /**
     * @return array<string, array{?int, DimensionFormat}>
     */
    public static function dataVersions(): array
    {
        return [
            "1.16" => [2566, DimensionFormat::MINECRAFT_1_16],
            "1.17.1" => [2730, DimensionFormat::MINECRAFT_1_16],
            "last before 1.18" => [2859, DimensionFormat::MINECRAFT_1_16],
            "1.18" => [2860, DimensionFormat::MINECRAFT_1_18],
            "1.18.2" => [2975, DimensionFormat::MINECRAFT_1_18],
            "last before 1.19" => [3104, DimensionFormat::MINECRAFT_1_18],
            "1.19" => [3105, DimensionFormat::MINECRAFT_1_19],
            "1.21.11" => [4671, DimensionFormat::MINECRAFT_1_19],
            "no data version" => [null, DimensionFormat::MINECRAFT_1_19],
        ];
    }

    #[DataProvider("dataVersions")]
    public function testFromDataVersion(?int $dataVersion, DimensionFormat $expected): void
    {
        $this->assertSame($expected, DimensionFormat::fromDataVersion($dataVersion));
    }

    public function testMinecraft1_16WritesAllSeeds(): void
    {
        $this->assertTrue(DimensionFormat::MINECRAFT_1_16->writesGeneratorSeed());
        $this->assertTrue(DimensionFormat::MINECRAFT_1_16->writesBiomeSourceSeed(BiomeSourceType::MULTI_NOISE));
        $this->assertTrue(DimensionFormat::MINECRAFT_1_16->writesBiomeSourceSeed(BiomeSourceType::END));
    }

    public function testMinecraft1_18WritesBiomeSourceSeedOnlyForTheEnd(): void
    {
        $this->assertTrue(DimensionFormat::MINECRAFT_1_18->writesGeneratorSeed());
        $this->assertFalse(DimensionFormat::MINECRAFT_1_18->writesBiomeSourceSeed(BiomeSourceType::MULTI_NOISE));
        $this->assertTrue(DimensionFormat::MINECRAFT_1_18->writesBiomeSourceSeed(BiomeSourceType::END));
    }

    public function testMinecraft1_19WritesNoSeeds(): void
    {
        $this->assertFalse(DimensionFormat::MINECRAFT_1_19->writesGeneratorSeed());
        $this->assertFalse(DimensionFormat::MINECRAFT_1_19->writesBiomeSourceSeed(BiomeSourceType::MULTI_NOISE));
        $this->assertFalse(DimensionFormat::MINECRAFT_1_19->writesBiomeSourceSeed(BiomeSourceType::END));
    }
}
