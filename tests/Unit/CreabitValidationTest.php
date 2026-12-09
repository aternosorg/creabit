<?php

namespace Aternos\Creabit\Tests\Unit;

use Aternos\Creabit\Creabit;
use Aternos\Creabit\Enums\DimensionName;
use Aternos\Creabit\Exception\InvalidLevelDatException;
use Aternos\Creabit\Tests\Support\LevelDat;
use Aternos\Creabit\Tests\Support\Nbt;
use Exception;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

class CreabitValidationTest extends TestCase
{
    /**
     * @throws Exception
     */
    #[TestDox('Constructor throws on data that is no level.dat')]
    public function testConstructorThrowsOnDataThatIsNoLevelDat(): void
    {
        $this->expectException(InvalidLevelDatException::class);
        $this->expectExceptionMessage("The level.dat cannot be read as GZip compressed NBT data");

        new Creabit("not a level.dat");
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function levelDatsWithMissingTags(): array
    {
        $dimensions = [DimensionName::OVERWORLD->value => ["type" => "minecraft:overworld"]];
        return [
            "no Data" => [
                ["LevelName" => "Creabit test world"],
                'The level.dat has no "Data" compound tag',
            ],
            "no WorldGenSettings" => [
                ["Data" => ["LevelName" => "Creabit test world"]],
                'The level.dat has no "WorldGenSettings" compound tag in "Data", worlds from Minecraft versions before 1.16 cannot be repaired',
            ],
            "no seed" => [
                ["Data" => ["WorldGenSettings" => ["dimensions" => $dimensions]]],
                'The level.dat has no "seed" long tag in "WorldGenSettings"',
            ],
            "no dimensions" => [
                ["Data" => ["WorldGenSettings" => ["seed" => LevelDat::SEED]]],
                'The level.dat has no "dimensions" compound tag in "WorldGenSettings"',
            ],
            "dimensions of the wrong type" => [
                ["Data" => ["WorldGenSettings" => ["seed" => LevelDat::SEED, "dimensions" => "minecraft:overworld"]]],
                'The level.dat has no "dimensions" compound tag in "WorldGenSettings"',
            ],
            "dimension of the wrong type" => [
                ["Data" => ["WorldGenSettings" => ["seed" => LevelDat::SEED, "dimensions" => ["example:broken" => "minecraft:overworld"]]]],
                'The dimension "example:broken" in "dimensions" of the level.dat is no compound tag',
            ],
        ];
    }

    /**
     * @param array<string, mixed> $root
     * @param string $expectedMessage
     * @throws Exception
     */
    #[DataProvider("levelDatsWithMissingTags")]
    #[TestDox('Constructor throws on level.dat with $_dataName')]
    public function testConstructorThrowsOnLevelDatWithMissingTag(array $root, string $expectedMessage): void
    {
        $levelDat = Nbt::write(Nbt::compound($root));

        $this->expectException(InvalidLevelDatException::class);
        $this->expectExceptionMessage($expectedMessage);

        new Creabit($levelDat);
    }
}
