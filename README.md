# creabit

A small PHP tool that adds missing nether and end dimensions to a Minecraft Java Edition world.
Without them, the portals do not work.

The file to repair depends on the Minecraft version of the world:

- Up to 1.21.11, the dimensions are stored in `level.dat` in the world folder.
- From 26.1 on, they are stored in `data/minecraft/world_gen_settings.dat` in the world folder.

The world folder is `world`, unless `level-name` in the `server.properties` names another one.
creabit recognizes the file by its content and writes the dimensions as the Minecraft version of the world does.

## Before you repair

Stop the Minecraft server first.
A running server writes its own copy of the file when it saves the world, which undoes the repair.

## What creabit changes

creabit only adds the missing dimensions, with the seed of the world and in the format of its Minecraft version.
Everything else in the file stays as it is.

## Supported versions

creabit supports these releases of Minecraft Java Edition, each of them is tested with the files of a real server:

- 1.16, 1.16.1, 1.16.2, 1.16.3, 1.16.4, 1.16.5
- 1.17, 1.17.1
- 1.18, 1.18.1, 1.18.2
- 1.19, 1.19.1, 1.19.2, 1.19.3, 1.19.4
- 1.20, 1.20.1, 1.20.2, 1.20.3, 1.20.4, 1.20.5, 1.20.6
- 1.21, 1.21.1, 1.21.2, 1.21.3, 1.21.4, 1.21.5, 1.21.6, 1.21.7, 1.21.8, 1.21.9, 1.21.10, 1.21.11
- 26.1, 26.1.1, 26.1.2, 26.2, 26.3, 26.4

Not supported:

- Versions older than 1.16 do not store the dimensions in the level.dat, so there is nothing to repair.
- Bedrock Edition has a different world format.

Snapshots and modded servers are not tested.

## Installation

Requires PHP 8.4 or newer.

```bash
composer install
```

The PHP extension `readline` is optional.
It only adds line editing to the question whether to overwrite an existing output file.

## Command line

```bash
php repair.php input_file [output_file]
```

The input file is a `level.dat` or a `world_gen_settings.dat`, from 26.1 on always the `world_gen_settings.dat`.
Without an output file, the result is written to the current directory as `new_` and the name of the input file, e.g. `new_level.dat`.
If the output file exists, creabit asks whether to overwrite it.
With `n`, it writes to a numbered name like `level.dat1` instead.
On errors, including a file with nothing to repair, the exit code is `1`.

## PHP library

```php
use Aternos\Creabit\Creabit;
use Aternos\Creabit\Exception\InvalidLevelDatException;
use Aternos\Creabit\Exception\NothingToRepairException;
use Aternos\Nbt\Exception\NbtException;

// up to 1.21.11 "world/level.dat", from 26.1 on "world/data/minecraft/world_gen_settings.dat"
$path = "world/level.dat";

try {
    $creabit = new Creabit(file_get_contents($path));
    $repairedContent = $creabit->repair();
    copy($path, $path . ".backup");
    file_put_contents($path, $repairedContent);
} catch (NothingToRepairException $exception) {
    // the file already contains the nether and the end
} catch (InvalidLevelDatException $exception) {
    // the file is no level.dat or world_gen_settings.dat, or from an unsupported Minecraft version
} catch (NbtException $exception) {
    // the repaired file cannot be written as NBT data
}
```

All exceptions of creabit extend `Aternos\Creabit\Exception\CreabitException`.

To check a file without repairing it, use `hasDimension()` or `getDimensions()`:

```php
use Aternos\Creabit\Enums\DimensionName;

$hasNether = $creabit->hasDimension(DimensionName::NETHER);
```

`getFile()` tells whether creabit read a `level.dat` or a `world_gen_settings.dat`.

## Tests

```bash
composer test
```

The tests use `level.dat` and `world_gen_settings.dat` files of real Minecraft servers in `tests/Fixtures`.
[tests/Fixtures/README.md](tests/Fixtures/README.md) explains how these files are made and how to add a new Minecraft version.
