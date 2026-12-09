<?php

require_once __DIR__ . "/vendor/autoload.php";

use Aternos\Creabit\Creabit;
use Aternos\Creabit\Exception\CreabitException;
use Aternos\Nbt\Exception\NbtException;

const USAGE = "choose:\n1 argument:\n\t1: path of input file -> output is new_<input file name> in current dir\n2 arguments:\n\t1: path of input file\n\t2: path of output file\n";

if (!isset($argc)) {
    echo "argc and argv disabled. check php.ini\n";
    exit(1);
}

/**
 * Writes the message to STDERR and stops with exit code 1
 *
 * @param string $message
 * @return never
 */
function fail(string $message): never
{
    fwrite(STDERR, $message . "\n");
    exit(1);
}

/**
 * Asks a question on the command line, with ext-readline if it is installed
 *
 * @param string $question
 * @return string the answer without the line break
 */
function ask(string $question): string
{
    if (function_exists("readline")) {
        return (string)readline($question);
    }
    echo $question;
    return rtrim((string)fgets(STDIN), "\r\n");
}

$no = ["N", "n"];

/**
 * @param string $filename
 * @return Creabit
 * @throws CreabitException
 */
function setup(string $filename): Creabit {
    if (!file_exists($filename)) {
        fail("input file " . $filename . " does not exist");
    }
    $fileContent = file_get_contents($filename);
    if ($fileContent === false) {
        fail("input file " . $filename . " cannot be read");
    }
    return new Creabit($fileContent);
}

try {
    switch ($argc) {
        case 1:
            fail("too few params given. " . USAGE);

        case 2:
            $levelRepairer = setup($argv[1]);
            $writtenBytes = file_put_contents("new_" . basename($argv[1]), $levelRepairer->repair());
            break;
        case 3:
            $levelRepairer = setup($argv[1]);
            $repairedContent = $levelRepairer->repair();
            $fileName = $argv[2];
            if (!file_exists(dirname($argv[2]))) mkdir(dirname($argv[2]), recursive: true);
            if (file_exists($argv[2]) === true) {
                $answer = ask("output file does already exist.\ndo you want to overwrite it?(Y/n)\n");
                if (in_array($answer, $no)) {
                    while (file_exists($fileName)) {
                        $numeric = substr($fileName, strlen($argv[2]));
                        if (!empty($numeric)) $fileName = $argv[2] . strval(intval($numeric) + 1);
                        else $fileName = $fileName . "1";
                    }
                }
            }
            $writtenBytes = file_put_contents($fileName, $repairedContent);
            break;
        default:
            fail("too many params given. " . USAGE);
    }
} catch (CreabitException|NbtException $exception) {
    fail("cannot repair " . $argv[1] . ": " . $exception->getMessage());
}

if ($writtenBytes === false) {
    fail("the repaired file cannot be written");
}
