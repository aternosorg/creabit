<?php

namespace Aternos\Creabit\Tests\Unit;

use Aternos\Creabit\Enums\BiomeSourceType;
use Aternos\Creabit\Enums\DimensionFormat;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\Attributes\TestWith;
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
    #[TestDox('Data version $dataVersion ($_dataName) leads to $expected')]
    public function testFromDataVersion(?int $dataVersion, DimensionFormat $expected): void
    {
        $this->assertSame($expected, DimensionFormat::fromDataVersion($dataVersion));
    }

    #[TestDox('$format writes generator seed: $expected')]
    #[TestWith([DimensionFormat::MINECRAFT_1_16, true])]
    #[TestWith([DimensionFormat::MINECRAFT_1_18, true])]
    #[TestWith([DimensionFormat::MINECRAFT_1_19, false])]
    public function testWritesGeneratorSeed(DimensionFormat $format, bool $expected): void
    {
        $this->assertSame($expected, $format->writesGeneratorSeed());
    }

    #[TestDox('$format writes biome source seed for $biomeSourceType: $expected')]
    #[TestWith([DimensionFormat::MINECRAFT_1_16, BiomeSourceType::MULTI_NOISE, true])]
    #[TestWith([DimensionFormat::MINECRAFT_1_16, BiomeSourceType::END, true])]
    #[TestWith([DimensionFormat::MINECRAFT_1_18, BiomeSourceType::MULTI_NOISE, false])]
    #[TestWith([DimensionFormat::MINECRAFT_1_18, BiomeSourceType::END, true])]
    #[TestWith([DimensionFormat::MINECRAFT_1_19, BiomeSourceType::MULTI_NOISE, false])]
    #[TestWith([DimensionFormat::MINECRAFT_1_19, BiomeSourceType::END, false])]
    public function testWritesBiomeSourceSeed(
        DimensionFormat $format,
        BiomeSourceType $biomeSourceType,
        bool $expected
    ): void {
        $this->assertSame($expected, $format->writesBiomeSourceSeed($biomeSourceType));
    }
}
