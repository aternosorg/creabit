<?php

namespace Aternos\Creabit\Tests\Cli;

use Aternos\Creabit\Enums\DimensionName;
use Aternos\Creabit\Tests\Support\Fixtures;
use Aternos\Creabit\Tests\Support\LevelDat;
use Aternos\Creabit\Tests\Support\NbtAssertions;
use Exception;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

/**
 * Runs repair.php in a separate PHP process
 */
class RepairCliTest extends TestCase
{
    use NbtAssertions;

    protected string $directory;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . "/creabit-cli-test-" . bin2hex(random_bytes(8));
        mkdir($this->directory);
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->directory);
    }

    /**
     * Removes a directory with all files and directories in it
     *
     * @param string $directory
     * @return void
     */
    protected function removeDirectory(string $directory): void
    {
        foreach (glob($directory . "/*") as $path) {
            if (is_dir($path)) {
                $this->removeDirectory($path);
            } else {
                unlink($path);
            }
        }
        rmdir($directory);
    }

    /**
     * Gets the path of a file in the temporary directory of the test
     *
     * @param string $name e.g. "level.dat"
     * @return string
     */
    protected function path(string $name): string
    {
        return $this->directory . "/" . $name;
    }

    /**
     * Writes a file into the temporary directory of the test, missing directories in the name are created
     *
     * @param string $name e.g. "level.dat" or "world/level.dat"
     * @param string $content
     * @return string the path of the file
     */
    protected function writeFile(string $name, string $content): string
    {
        $path = $this->path($name);
        if (!is_dir(dirname($path))) {
            mkdir(dirname($path), recursive: true);
        }
        file_put_contents($path, $content);
        return $path;
    }

    /**
     * @param string[] $arguments
     * @param string $input written to STDIN of the process
     * @param string[] $phpOptions options for the PHP binary, e.g. ["-d", "disable_functions=readline"]
     * @return array{exitCode: int, stdout: string, stderr: string}
     */
    protected function runRepair(array $arguments, string $input = "", array $phpOptions = []): array
    {
        $command = array_merge([PHP_BINARY], $phpOptions, [dirname(__DIR__, 2) . "/repair.php"], $arguments);
        $process = proc_open($command, [0 => ["pipe", "r"], 1 => ["pipe", "w"], 2 => ["pipe", "w"]], $pipes, $this->directory);
        fwrite($pipes[0], $input);
        fclose($pipes[0]);
        $stdout = stream_get_contents($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        return ["exitCode" => proc_close($process), "stdout" => $stdout, "stderr" => $stderr];
    }

    /**
     * @throws Exception
     */
    public function testRepairWritesRepairedFile(): void
    {
        $input = $this->writeFile("level.dat", LevelDat::withVanillaDimensions(DimensionName::OVERWORLD));
        $output = $this->path("repaired.dat");

        $result = $this->runRepair([$input, $output]);

        $this->assertSame(0, $result["exitCode"], $result["stderr"]);
        $this->assertSame("", $result["stderr"]);
        $this->assertCount(3, LevelDat::readDimensions(file_get_contents($output)));
    }

    /**
     * Without an output file, the repaired file is written to the current directory as "new_" and the input file name,
     * not next to the input file
     *
     * @param string $inputPath relative to the current directory of repair.php
     * @param string $inputName
     * @throws Exception
     */
    #[TestDox('Repair without output file writes $inputPath to new_$inputName in the current directory')]
    #[TestWith(["world/level.dat", "level.dat"])]
    #[TestWith(["world/data/minecraft/world_gen_settings.dat", "world_gen_settings.dat"])]
    public function testRepairWithoutOutputFileWritesToNewFileInCurrentDirectory(
        string $inputPath,
        string $inputName
    ): void
    {
        $input = $this->writeFile($inputPath, match ($inputName) {
            "level.dat" => LevelDat::withVanillaDimensions(DimensionName::OVERWORLD),
            "world_gen_settings.dat" => LevelDat::buildWorldGenSettingsDat(
                [DimensionName::OVERWORLD->value => LevelDat::overworld()]
            ),
        });

        $result = $this->runRepair([$input]);

        $this->assertSame(0, $result["exitCode"], $result["stderr"]);
        $this->assertCount(3, LevelDat::readDimensions(file_get_contents($this->path("new_" . $inputName))));
        $this->assertFileDoesNotExist(dirname($input) . "/new_" . $inputName);
    }

    public function testRepairFailsWithoutArguments(): void
    {
        $result = $this->runRepair([]);

        $this->assertSame(1, $result["exitCode"]);
        $this->assertStringContainsString("too few params given", $result["stderr"]);
    }

    public function testRepairFailsForMissingInputFile(): void
    {
        $result = $this->runRepair([$this->path("missing.dat")]);

        $this->assertSame(1, $result["exitCode"]);
        $this->assertStringContainsString("missing.dat does not exist", $result["stderr"]);
    }

    public function testRepairFailsForInvalidInputFile(): void
    {
        $input = $this->writeFile("level.dat", "not a level.dat");

        $result = $this->runRepair([$input]);

        $this->assertSame(1, $result["exitCode"]);
        $this->assertStringContainsString(
            "cannot repair " . $input . ": "
            . "The level.dat or world_gen_settings.dat cannot be read as GZip compressed NBT data",
            $result["stderr"]
        );
        $this->assertFileDoesNotExist($this->path("new_level.dat"));
    }

    public function testRepairFailsForEmptyInputFile(): void
    {
        $input = $this->writeFile("level.dat", "");

        $result = $this->runRepair([$input]);

        $this->assertSame(1, $result["exitCode"]);
        $this->assertStringContainsString("The level.dat or world_gen_settings.dat cannot be read", $result["stderr"]);
    }

    /**
     * @throws Exception
     */
    public function testRepairFailsWhenThereIsNothingToRepair(): void
    {
        $input = $this->writeFile("level.dat", LevelDat::withVanillaDimensions(
            DimensionName::OVERWORLD,
            DimensionName::NETHER,
            DimensionName::END
        ));

        $result = $this->runRepair([$input]);

        $this->assertSame(1, $result["exitCode"]);
        $this->assertStringContainsString(
            "cannot repair " . $input . ": The level.dat already contains the nether and the end dimension",
            $result["stderr"]
        );
        $this->assertStringNotContainsString("Stack trace", $result["stderr"] . $result["stdout"]);
        $this->assertFileDoesNotExist($this->path("new_level.dat"));
    }

    /**
     * @throws Exception
     */
    public function testRepairWritesToNumberedFileIfExistingOutputFileShouldBeKept(): void
    {
        $input = $this->writeFile("level.dat", LevelDat::withVanillaDimensions(DimensionName::OVERWORLD));
        $output = $this->writeFile("repaired.dat", "existing");

        $result = $this->runRepair([$input, $output], "n\n");

        $this->assertSame(0, $result["exitCode"], $result["stderr"]);
        $this->assertSame("existing", file_get_contents($output));
        $this->assertCount(3, LevelDat::readDimensions(file_get_contents($output . "1")));
    }

    /**
     * @throws Exception
     */
    public function testRepairOverwritesExistingOutputFileIfConfirmed(): void
    {
        $input = $this->writeFile("level.dat", LevelDat::withVanillaDimensions(DimensionName::OVERWORLD));
        $output = $this->writeFile("repaired.dat", "existing");

        $result = $this->runRepair([$input, $output], "y\n");

        $this->assertSame(0, $result["exitCode"], $result["stderr"]);
        $this->assertCount(3, LevelDat::readDimensions(file_get_contents($output)));
        $this->assertFileDoesNotExist($output . "1");
    }

    /**
     * ext-readline is only suggested, so the question whether to overwrite must work without it
     *
     * @throws Exception
     */
    public function testRepairAsksWhetherToOverwriteWithoutReadline(): void
    {
        $input = $this->writeFile("level.dat", LevelDat::withVanillaDimensions(DimensionName::OVERWORLD));
        $output = $this->writeFile("repaired.dat", "existing");

        $result = $this->runRepair([$input, $output], "n\n", ["-d", "disable_functions=readline"]);

        $this->assertSame(0, $result["exitCode"], $result["stderr"] . $result["stdout"]);
        $this->assertStringContainsString("do you want to overwrite it?", $result["stdout"]);
        $this->assertSame("existing", file_get_contents($output));
        $this->assertCount(3, LevelDat::readDimensions(file_get_contents($output . "1")));
    }

    /**
     * @throws Exception
     */
    #[TestDox('Repair writes level.dat of the newest version with the dimensions in the level.dat')]
    public function testRepairWritesRealLevelDatOfNewestVersionWithDimensionsInLevelDat(): void
    {
        $original = Fixtures::content(Fixtures::NEWEST_WITH_DIMENSIONS_IN_LEVEL_DAT);
        $missingDimensions = [DimensionName::NETHER->value, DimensionName::END->value];
        $input = $this->writeFile("level.dat", LevelDat::withoutDimensions($original, $missingDimensions));
        $output = $this->path("repaired.dat");

        $result = $this->runRepair([$input, $output]);

        $this->assertSame(0, $result["exitCode"], $result["stderr"]);
        $this->assertSameTag(
            LevelDat::readDimensions($original),
            LevelDat::readDimensions(file_get_contents($output))
        );
    }

    /**
     * @throws Exception
     */
    #[TestDox('Repair writes world_gen_settings.dat of the newest repairable version')]
    public function testRepairWritesRealWorldGenSettingsDatOfNewestRepairableVersion(): void
    {
        $original = Fixtures::worldGenSettingsDatContent(Fixtures::NEWEST_REPAIRABLE);
        $missingDimensions = [DimensionName::NETHER->value, DimensionName::END->value];
        $input = $this->writeFile("world_gen_settings.dat", LevelDat::withoutDimensions($original, $missingDimensions));
        $output = $this->path("repaired.dat");

        $result = $this->runRepair([$input, $output]);

        $this->assertSame(0, $result["exitCode"], $result["stderr"]);
        $this->assertSameTag(
            LevelDat::readDimensions($original),
            LevelDat::readDimensions(file_get_contents($output))
        );
    }
}
