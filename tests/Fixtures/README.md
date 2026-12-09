# Fixtures

Each folder holds the `level.dat` of a world that a vanilla Minecraft server of that version created.
From 26.1 on, the folder also holds the `world_gen_settings.dat` of the same world.
The folder name is the version.
`tests/Support/Fixtures.php` lists every version in the group of what it writes, see below, and `tests/RealWorld/RealLevelDatTest.php` runs its tests for every listed version.
A new version needs a new folder and an entry in that list, a test fails for a folder that is not listed.

## How they were made

1. Install the vanilla server of the version on a fresh server, without any files of an earlier world.
2. Start the server with the default `server.properties`, so it creates a new default world.
3. Run `save-all` and stop the server, no player joins.
4. Copy `world/level.dat`, from 26.1 on also `world/data/minecraft/world_gen_settings.dat`.

The files are not changed afterwards, tests that need a broken file remove dimensions in memory.

## What differs between the versions

The worlds contain the overworld, the nether and the end as Minecraft writes them, which differs between versions:

- Before 1.16, the `level.dat` has no `WorldGenSettings` and no dimensions, creabit cannot repair these worlds.
- Before 1.9, the `level.dat` has no `Version` and no `DataVersion`.
- 1.16 to 1.17.1 write a `seed` in the generator and in the `biome_source` of all dimensions.
- 1.18 to 1.18.2 write a `seed` in the generator and in the `biome_source` of the end, but not in the `biome_source` of the nether.
- 1.19 and newer write no `seed` in the dimensions, only in `WorldGenSettings`.
- From 26.1 on, the dimensions are no longer stored in the `level.dat` but in `data/minecraft/world_gen_settings.dat`.
  Its root tag has `data`, which holds the `seed` and the `dimensions` like `WorldGenSettings` before, and `DataVersion` next to it.
  The dimensions have no `seed`, as in 1.19 and newer.
