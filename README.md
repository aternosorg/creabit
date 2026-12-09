# creabit

A small PHP tool that adds missing nether and end dimensions to the level.dat of a Minecraft Java Edition world.
Without them, the portals do not work.

creabit writes the dimensions as the Minecraft version of the world does.

## Supported versions

creabit supports these releases of Minecraft Java Edition, each of them is tested with a level.dat of a real server:

- 1.16, 1.16.1, 1.16.2, 1.16.3, 1.16.4, 1.16.5
- 1.17, 1.17.1
- 1.18, 1.18.1, 1.18.2
- 1.19, 1.19.1, 1.19.2, 1.19.3, 1.19.4
- 1.20, 1.20.1, 1.20.2, 1.20.3, 1.20.4, 1.20.5, 1.20.6
- 1.21, 1.21.1, 1.21.2, 1.21.3, 1.21.4, 1.21.5, 1.21.6, 1.21.7, 1.21.8, 1.21.9, 1.21.10, 1.21.11

Not supported:

- Versions older than 1.16 do not store the dimensions in the level.dat, so there is nothing to repair.
- Versions from 26.1 on store the dimensions in `data/minecraft/world_gen_settings.dat`, which creabit cannot repair yet.
- Bedrock Edition has a different world format.

Snapshots and modded servers are not tested.

## Installation

Requires PHP 8.4 or newer.

```bash
composer install
```

## Usage CLI

```bash
php repair.php input_file [output_file]
```

Without an output file, the result is written to `new_level.dat`.
On errors, the exit code is `1`.

## Usage PHP code

```php
use Aternos\Creabit\Creabit;
use Aternos\Creabit\Exception\InvalidLevelDatException;
use Aternos\Creabit\Exception\NothingToRepairException;

try {
    $creabit = new Creabit(file_get_contents("level.dat"));
    file_put_contents("level.dat", $creabit->repair());
} catch (NothingToRepairException $exception) {
    // the level.dat already contains the nether and the end
} catch (InvalidLevelDatException $exception) {
    // the file is no level.dat or from an unsupported Minecraft version
}
```

## Tests

```bash
composer test
```

The tests use level.dat files of real Minecraft servers in `tests/Fixtures`.
