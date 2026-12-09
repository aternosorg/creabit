<?php

namespace Aternos\Creabit\Tests;

use Aternos\Creabit\Enums\DimensionName;
use Exception;
use PHPUnit\Framework\TestCase;

/**
 * Runs repair.php in a separate PHP process
 */
class RepairCliTest extends TestCase
{
    protected string $directory;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . "/creabit-cli-test-" . bin2hex(random_bytes(8));
        mkdir($this->directory);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->directory . "/*") as $file) {
            unlink($file);
        }
        rmdir($this->directory);
    }

    /**
     * @param string[] $arguments
     * @param string $input written to STDIN of the process
     * @param string[] $phpOptions options for the PHP binary, e.g. ["-d", "disable_functions=readline"]
     * @return array{exitCode: int, stdout: string, stderr: string}
     */
    protected function runRepair(array $arguments, string $input = "", array $phpOptions = []): array
    {
        $command = array_merge([PHP_BINARY], $phpOptions, [dirname(__DIR__) . "/repair.php"], $arguments);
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
        $input = $this->directory . "/level.dat";
        $output = $this->directory . "/repaired.dat";
        file_put_contents($input, LevelDat::build([
            DimensionName::OVERWORLD->value => LevelDat::overworld(),
        ]));

        $result = $this->runRepair([$input, $output]);

        $this->assertSame(0, $result["exitCode"], $result["stderr"]);
        $this->assertSame("", $result["stderr"]);
        $this->assertCount(3, LevelDat::readDimensions(file_get_contents($output)));
    }

    public function testRepairFailsWithoutArguments(): void
    {
        $result = $this->runRepair([]);

        $this->assertSame(1, $result["exitCode"]);
        $this->assertStringContainsString("too few params given", $result["stderr"]);
    }

    public function testRepairFailsForMissingInputFile(): void
    {
        $result = $this->runRepair([$this->directory . "/missing.dat"]);

        $this->assertSame(1, $result["exitCode"]);
        $this->assertStringContainsString("missing.dat does not exist", $result["stderr"]);
    }

    public function testRepairFailsForInvalidInputFile(): void
    {
        $input = $this->directory . "/level.dat";
        file_put_contents($input, "not a level.dat");

        $result = $this->runRepair([$input]);

        $this->assertSame(1, $result["exitCode"]);
        $this->assertStringContainsString(
            "cannot repair " . $input . ": The level.dat cannot be read as GZip compressed NBT data",
            $result["stderr"]
        );
        $this->assertFileDoesNotExist($this->directory . "/new_level.dat");
    }

    public function testRepairFailsForEmptyInputFile(): void
    {
        $input = $this->directory . "/level.dat";
        file_put_contents($input, "");

        $result = $this->runRepair([$input]);

        $this->assertSame(1, $result["exitCode"]);
        $this->assertStringContainsString("The level.dat cannot be read", $result["stderr"]);
    }

    /**
     * @throws Exception
     */
    public function testRepairFailsWhenThereIsNothingToRepair(): void
    {
        $input = $this->directory . "/level.dat";
        file_put_contents($input, LevelDat::build([
            DimensionName::OVERWORLD->value => LevelDat::overworld(),
            DimensionName::NETHER->value => LevelDat::nether(),
            DimensionName::END->value => LevelDat::end(),
        ]));

        $result = $this->runRepair([$input]);

        $this->assertSame(1, $result["exitCode"]);
        $this->assertStringContainsString(
            "cannot repair " . $input . ": The level.dat already contains the nether and the end dimension",
            $result["stderr"]
        );
        $this->assertStringNotContainsString("Stack trace", $result["stderr"] . $result["stdout"]);
        $this->assertFileDoesNotExist($this->directory . "/new_level.dat");
    }

    /**
     * @throws Exception
     */
    public function testRepairWritesToNumberedFileIfExistingOutputFileShouldBeKept(): void
    {
        $input = $this->directory . "/level.dat";
        $output = $this->directory . "/repaired.dat";
        file_put_contents($input, LevelDat::build([
            DimensionName::OVERWORLD->value => LevelDat::overworld(),
        ]));
        file_put_contents($output, "existing");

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
        $input = $this->directory . "/level.dat";
        $output = $this->directory . "/repaired.dat";
        file_put_contents($input, LevelDat::build([
            DimensionName::OVERWORLD->value => LevelDat::overworld(),
        ]));
        file_put_contents($output, "existing");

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
        $input = $this->directory . "/level.dat";
        $output = $this->directory . "/repaired.dat";
        file_put_contents($input, LevelDat::build([
            DimensionName::OVERWORLD->value => LevelDat::overworld(),
        ]));
        file_put_contents($output, "existing");

        $result = $this->runRepair([$input, $output], "n\n", ["-d", "disable_functions=readline"]);

        $this->assertSame(0, $result["exitCode"], $result["stderr"] . $result["stdout"]);
        $this->assertStringContainsString("do you want to overwrite it?", $result["stdout"]);
        $this->assertSame("existing", file_get_contents($output));
        $this->assertCount(3, LevelDat::readDimensions(file_get_contents($output . "1")));
    }

    /**
     * @throws Exception
     */
    public function testRepairWritesRealLevelDatOfNewestRepairableVersion(): void
    {
        $versions = RealLevelDat::repairableVersions();
        $version = end($versions);
        $original = RealLevelDat::content($version);
        $missingDimensions = [DimensionName::NETHER->value, DimensionName::END->value];
        $input = $this->directory . "/level.dat";
        $output = $this->directory . "/repaired.dat";
        file_put_contents($input, RealLevelDat::withoutDimensions($original, $missingDimensions));

        $result = $this->runRepair([$input, $output]);

        $this->assertSame(0, $result["exitCode"], $result["stderr"]);
        $this->assertSame(
            RealLevelDat::typedValues(LevelDat::readDimensions($original)),
            RealLevelDat::typedValues(LevelDat::readDimensions(file_get_contents($output)))
        );
    }
}
